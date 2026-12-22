<?php
require_once __DIR__ . '/module2_common.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $query = 'SELECT a.id, a.route_id, r.route_name, a.vehicle_id, v.plate_number, a.driver_id, d.driver_name, a.assigned_at FROM route_assignments a JOIN routes r ON r.id=a.route_id JOIN vehicles v ON v.id=a.vehicle_id JOIN drivers d ON d.id=a.driver_id ORDER BY a.id DESC';
        module2_json(['assignments' => module2_db()->query($query)->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        module2_json(['error' => 'Unable to load assignments.'], 500);
    }
}
module2_post('assignments', function(PDO $db): void {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'remove') {
        $id = module2_id($_POST['id'] ?? null);
        if (!$id) throw new InvalidArgumentException('Invalid assignment ID.');
        $stmt=$db->prepare('DELETE FROM route_assignments WHERE id = ?');
        $stmt->execute([$id]);
        return;
    }
    if ($action !== 'assign') throw new InvalidArgumentException('Invalid action.');
    $route = module2_id($_POST['route_id'] ?? null);
    $vehicle = module2_id($_POST['vehicle_id'] ?? null);
    $driver = module2_id($_POST['driver_id'] ?? null);
    if (!$route || !$vehicle || !$driver) throw new InvalidArgumentException('Select a route, vehicle and driver.');
    $q=$db->prepare('SELECT id FROM routes WHERE id=?');
    $q->execute([$route]);
    if (!$q->fetchColumn()) throw new InvalidArgumentException('Route not found.');
    $q=$db->prepare("SELECT id FROM vehicles WHERE id=? AND status='available'");
    $q->execute([$vehicle]);
    if (!$q->fetchColumn()) throw new InvalidArgumentException('Vehicle is unavailable.');
    $q=$db->prepare("SELECT id FROM drivers WHERE id=? AND status='available'");
    $q->execute([$driver]);
    if (!$q->fetchColumn()) throw new InvalidArgumentException('Driver is unavailable.');
    $q=$db->prepare('INSERT INTO route_assignments (route_id, vehicle_id, driver_id) VALUES (?, ?, ?)');
    $q->execute([$route,$vehicle,$driver]);
});
