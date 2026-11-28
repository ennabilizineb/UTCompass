<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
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
    header('Location: dashboard.php');
    exit;
}

try {
    $statement = $pdo->prepare('UPDATE parking_spaces SET status = :status WHERE space_id = :space_id');
    $statement->execute(['status' => $status, 'space_id' => $spaceId]);
    $_SESSION['flash_message'] = $statement->rowCount() >= 0 ? 'Parking-space status saved.' : 'No parking-space record was changed.';
    $_SESSION['flash_type'] = 'success';
} catch (PDOException $exception) {
    $_SESSION['flash_message'] = 'The parking-space status could not be updated.';
    $_SESSION['flash_type'] = 'danger';
}

header('Location: dashboard.php');
exit;
