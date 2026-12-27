<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/../../config/db.php';
try {
    $db = getDb();
    if (isset($_GET['id'])) {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1) {
            http_response_code(400);
            echo json_encode(['error' => 'A valid positive route ID is required.']);
            exit;
        }
        $stmt = $db->prepare('SELECT id, route_name, description FROM routes WHERE id = ?');
        $stmt->execute([$id]);
        $route = $stmt->fetch();
        if (!$route) {
            http_response_code(404);
            echo json_encode(['error' => 'Route not found.']);
            exit;
        }
        $stmt = $db->prepare('SELECT bs.id, bs.stop_name, rs.stop_order FROM route_stops rs JOIN bus_stops bs ON bs.id = rs.stop_id WHERE rs.route_id = ? ORDER BY rs.stop_order');
        $stmt->execute([$id]);
        $route['stops'] = $stmt->fetchAll();
        echo json_encode(['route' => $route], JSON_UNESCAPED_UNICODE);
    } else {
        $rows = $db->query('SELECT id, route_name, description FROM routes ORDER BY id')->fetchAll();
        echo json_encode(['routes' => $rows], JSON_UNESCAPED_UNICODE);
    }
} catch (PDOException $e) {
    error_log('UTCompass route API database error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load route information.']);
}
