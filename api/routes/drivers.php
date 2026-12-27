<?php
require_once __DIR__ . '/module2_common.php';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        module2_json(['drivers' => module2_db()->query('SELECT id, staff_id, driver_name, status FROM drivers ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        module2_json(['error' => 'Unable to load drivers.'], 500);
    }
}
module2_post('drivers', function(PDO $db): void {
    $action = (string)($_POST['action'] ?? '');
    $id = module2_id($_POST['id'] ?? null);
    if ($action === 'delete') {
        if (!$id) throw new InvalidArgumentException('Invalid driver ID.');
        $stmt = $db->prepare('DELETE FROM drivers WHERE id = ?');
        $stmt->execute([$id]);
        return;
    }
    if (!in_array($action, ['create', 'update'], true)) throw new InvalidArgumentException('Invalid action.');
    $staff = trim((string)($_POST['staff_id'] ?? ''));
    $name = trim((string)($_POST['driver_name'] ?? ''));
    $status = (string)($_POST['status'] ?? '');
    if ($staff === '' || strlen($staff)>30 || $name === '' || mb_strlen($name)>100 || !in_array($status, ['available','unavailable'], true)) {
        throw new InvalidArgumentException('Enter a staff ID, driver name and valid status.');
    }
    if ($action === 'create') {
        $stmt = $db->prepare('INSERT INTO drivers (staff_id, driver_name, status) VALUES (?, ?, ?)');
        $stmt->execute([$staff,$name,$status]);
    } else {
        if (!$id) throw new InvalidArgumentException('Invalid driver ID.');
        $stmt = $db->prepare('UPDATE drivers SET staff_id=?, driver_name=?, status=? WHERE id=?');
        $stmt->execute([$staff,$name,$status,$id]);
    }
});
