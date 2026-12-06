<?php
require_once __DIR__ . '/../../config/db.php';
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

function respond(array $payload, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}
function positiveId($value): int {
    $id = filter_var($value, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) { throw new InvalidArgumentException('Invalid ID.'); }
    return $id;
}
function gotoPage(string $status, int $routeId = 0): void {
    header('Location: ../../assets/index/stops.php?status=' . urlencode($status) . ($routeId > 0 ? '&route_id=' . $routeId : ''), true, 303);
    exit;
}
function assertExists(PDO $db, string $table, int $id): void {
    if (!in_array($table, ['routes', 'bus_stops'], true)) { throw new LogicException('Invalid table.'); }
    $q = $db->prepare("SELECT id FROM {$table} WHERE id = ?");
    $q->execute([$id]);
    if (!$q->fetch()) { throw new InvalidArgumentException('Record not found.'); }
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$routeContext = 0;
try {
    $db = getDb();
    if ($method === 'GET') {
        $routeId = isset($_GET['route_id']) ? positiveId($_GET['route_id']) : 0;
        if ($routeId) {
            assertExists($db, 'routes', $routeId);
            $q = $db->prepare('SELECT bs.id, bs.stop_name, rs.stop_order FROM route_stops rs JOIN bus_stops bs ON bs.id=rs.stop_id WHERE rs.route_id=? ORDER BY rs.stop_order');
            $q->execute([$routeId]);
            respond(['route_id' => $routeId, 'stops' => $q->fetchAll()]);
        }
        respond(['stops' => $db->query('SELECT id, stop_name FROM bus_stops ORDER BY stop_name')->fetchAll()]);
    }
    if ($method !== 'POST') { respond(['error' => 'Method not allowed.'], 405); }
    if (empty($_SESSION['csrf_stops']) || !hash_equals($_SESSION['csrf_stops'], (string)($_POST['csrf'] ?? ''))) {
        respond(['error' => 'Invalid session. Refresh the page.'], 403);
    }
    $action = (string)($_POST['action'] ?? '');
    $routeContext = isset($_POST['route_id']) && $_POST['route_id'] !== '' && $_POST['route_id']!== '0' ? positiveId($_POST['route_id']) : 0;
    if ($action === 'create_stop' || $action === 'rename_stop') {
        $name = trim((string)($_POST['stop_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) { throw new InvalidArgumentException('Stop name must be 1–100 characters.'); }
        if ($action === 'create_stop') {
            $q = $db->prepare('INSERT INTO bus_stops (stop_name) VALUES (?)');
            $q->execute([$name]);
        } else {
            $id = positiveId($_POST['stop_id'] ?? null);
            assertExists($db, 'bus_stops', $id);
            $q = $db->prepare('UPDATE bus_stops SET stop_name=? WHERE id=?');
            $q->execute([$name, $id]);
        }
        gotoPage('saved', $routeContext);
    }
    if ($action === 'delete_stop') {
        $id = positiveId($_POST['stop_id'] ?? null);
        $q = $db->prepare('SELECT COUNT(*) FROM route_stops WHERE stop_id=?');
        $q->execute([$id]);
        if ((int)$q->fetchColumn() > 0) { gotoPage('in_use', $routeContext); }
        $db->prepare('DELETE FROM bus_stops WHERE id=?')->execute([$id]);
        gotoPage('deleted', $routeContext);
    }
    if (!in_array($action, ['assign_stop', 'remove_stop', 'move_up', 'move_down'], true)) {
        throw new InvalidArgumentException('Invalid action.');
    }
    $routeId = positiveId($_POST['route_id'] ?? null);
    $routeContext = $routeId;
    $stopId = positiveId($_POST['stop_id'] ?? null);
    $db->beginTransaction();
    assertExists($db, 'routes', $routeId);
    assertExists($db, 'bus_stops', $stopId);
    $q = $db->prepare('SELECT id FROM routes WHERE id=? FOR UPDATE');
    $q->execute([$routeId]);
    if ($action === 'assign_stop') {
        $q = $db->prepare('SELECT 1 FROM route_stops WHERE route_id=? AND stop_id=?');
        $q->execute([$routeId, $stopId]);
        if ($q->fetchColumn()) { throw new InvalidArgumentException('Stop already assigned.'); }
        $q = $db->prepare('SELECT COALESCE(MAX(stop_order),0)+1 FROM route_stops WHERE route_id=?');
        $q->execute([$routeId]);
        $position = (int)$q->fetchColumn();
        $db->prepare('INSERT INTO route_stops (route_id,stop_id,stop_order) VALUES (?,?,?)')->execute([$routeId,$stopId,$position]);
    } else {
        $q = $db->prepare('SELECT stop_id FROM route_stops WHERE route_id=? ORDER BY stop_order FOR UPDATE');
        $q->execute([$routeId]);
        $ids = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
        $pos = array_search($stopId, $ids, true);
        if ($pos === false) { throw new InvalidArgumentException('Stop not assigned to route.'); }
        if ($action === 'remove_stop') { array_splice($ids, $pos, 1); }
        elseif ($action === 'move_up' && $pos > 0) { [$ids[$pos-1], $ids[$pos]] = [$ids[$pos], $ids[$pos-1]]; }
        elseif ($action === 'move_down' && $pos < count($ids)-1) { [$ids[$pos+1], $ids[$pos]] = [$ids[$pos], $ids[$pos+1]]; }
        $db->prepare('DELETE FROM route_stops WHERE route_id=?')->execute([$routeId]);
        $insert = $db->prepare('INSERT INTO route_stops (route_id,stop_id,stop_order) VALUES (?,?,?)');
        foreach ($ids as $i => $id) { $insert->execute([$routeId, $id, $i + 1]); }
    }
    $db->commit();
    gotoPage('saved', $routeId);
} catch (InvalidArgumentException $e) {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    error_log('UTCompass stop request: '.$e->getMessage());
    if ($method === 'POST') { gotoPage('invalid', $routeContext); }
    respond(['error' => $e->getMessage()], 400);
} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
    error_log('UTCompass stop DB: '.$e->getMessage());
    if ($method === 'POST') { gotoPage($e->getCode() === '23000' ? 'duplicate' : 'error', $routeContext); }
    respond(['error' => 'Unable to load stops.'], 500);
}
