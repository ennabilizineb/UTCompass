<?php
require_once __DIR__ . '/module2_common.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        module2_json(['vehicles' => module2_db()->query('SELECT id, plate_number, capacity, status FROM vehicles ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        module2_json(['error' => 'Unable to load vehicles.'], 500);
    }
}
module2_post('vehicles', function(PDO $db): void {
    $action = (string)($_POST['action'] ?? '');
    $id = module2_id($_POST['id'] ?? null);
    if ($action === 'delete') {
        if (!$id) throw new InvalidArgumentException('Invalid vehicle ID.');
        $stmt = $db->prepare('DELETE FROM vehicles WHERE id = ?');
        $stmt->execute([$id]);
        return;
    }
    if (!in_array($action, ['create', 'update'], true)) throw new InvalidArgumentException('Invalid action.');
    $plate = strtoupper(trim((string)($_POST['plate_number'] ?? '')));
    $capacity = module2_id($_POST['capacity'] ?? null);
    $status = (string)($_POST['status'] ?? '');
    if ($plate === '' || strlen($plate) > 30 || !$capacity || $capacity > 100 || !in_array($status, ['available','unavailable'], true)) {
        throw new InvalidArgumentException('Enter a plate number, capacity (1-100) and valid status.');
    }
    if ($action === 'create') {
        $stmt = $db->prepare('INSERT INTO vehicles (plate_number, capacity, status) VALUES (?, ?, ?)');
        $stmt->execute([$plate,$capacity,$status]);
    } else {
        if (!$id) throw new InvalidArgumentException('Invalid vehicle ID.');
        $stmt = $db->prepare('UPDATE vehicles SET plate_number=?, capacity=?, status=? WHERE id=?');
        $stmt->execute([$plate,$capacity,$status,$id]);
    }
});
