<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../assets/index/dashboard.php');
    exit;
}

$submittedToken = $_POST['csrf_token'] ?? '';
if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
    http_response_code(403);
    exit('Invalid form token. Return to the dashboard and try again.');
}

$spaceId = filter_input(INPUT_POST, 'space_id', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';
$allowedStatuses = ['Available', 'Occupied', 'Reserved'];

if (!$spaceId || !in_array($status, $allowedStatuses, true)) {
    $_SESSION['flash_message'] = 'Please select a valid parking space and status.';
    $_SESSION['flash_type'] = 'warning';
    header('Location: ../../assets/index/dashboard.php');
    exit;
}

require_once __DIR__ . '/allocation.php';
try {
    $pdo->beginTransaction();
    $lock = $pdo->prepare('SELECT space_id FROM parking_spaces WHERE space_id=? FOR UPDATE');
    $lock->execute([$spaceId]);
    $lock->fetchColumn();
    if ($status !== 'Available' && parkingHasBookingsTable($pdo)) {
        $busy = $pdo->prepare("SELECT reservation_id FROM parking_reservations WHERE space_id=?
            AND reservation_status='Confirmed' AND end_time > ? LIMIT 1 FOR UPDATE");
        $busy->execute([$spaceId, date('Y-m-d H:i:s')]);
        if ($busy->fetchColumn()) {
            $pdo->rollBack();
            $_SESSION['flash_message'] = 'This space has an active or upcoming booking. Cancel it before blocking the space.';
            $_SESSION['flash_type'] = 'warning';
            header('Location: ../../assets/index/dashboard.php');
            exit;
        }
    }

    $statement = $pdo->prepare('UPDATE parking_spaces SET status = :status WHERE space_id = :space_id');
    $statement->execute(['status' => $status, 'space_id' => $spaceId]);

    // rowCount() can be zero when the requested status is already stored.
    // Check whether the space exists before reporting a successful update.
    $checkSpace = $pdo->prepare('SELECT 1 FROM parking_spaces WHERE space_id = :space_id LIMIT 1');
    $checkSpace->execute(['space_id' => $spaceId]);

    if (!$checkSpace->fetchColumn()) {
        $_SESSION['flash_message'] = 'Parking space not found.';
        $_SESSION['flash_type'] = 'danger';
    } else {
        $_SESSION['flash_message'] = 'Manual status saved. Active bookings still apply.';
        $_SESSION['flash_type'] = 'success';
    }
    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['flash_message'] = 'The parking-space status could not be updated.';
    $_SESSION['flash_type'] = 'danger';
}

header('Location: ../../assets/index/dashboard.php');
exit;
