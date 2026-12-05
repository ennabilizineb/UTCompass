<?php
/**
 * POST api/reservations/checkin.php   fields: csrf, pass_code, shuttle_id
 * Verifies the pass and records the check-in.
 * Business rejections (expired, duplicate...) return HTTP 200 with success=false and a reason_code.
 * Bad requests return 4xx. Get the csrf value from api/reservations/csrf.php.
 */
require_once __DIR__ . '/../../config/db_s3.php';
require_once __DIR__ . '/../../includes/pass_verification.php';
try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        pv_respond(['success' => false, 'message' => 'Method not allowed.'], 405);
    }
    if (!pv_csrf_ok($_POST['csrf'] ?? '')) {
        pv_respond(['success' => false, 'message' => 'Invalid session. Refresh the page.'], 403);
    }
    $code = pv_normalise_code((string)($_POST['pass_code'] ?? ''));
    $shuttleId = filter_var($_POST['shuttle_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($code === null) {
        pv_respond(['success' => false, 'reason_code' => 'invalid_format', 'message' => 'Enter a valid pass code (letters, numbers and dashes).'], 400);
    }
    if ($shuttleId === false) {
        pv_respond(['success' => false, 'reason_code' => 'invalid_shuttle', 'message' => 'Select a shuttle.'], 400);
    }
    $pdo = getS3Db();
    if (!pv_shuttle_exists($pdo, $shuttleId)) {
        pv_respond(['success' => false, 'reason_code' => 'invalid_shuttle', 'message' => 'Unknown shuttle.'], 404);
    }
    $r = pv_checkin($pdo, $code, $shuttleId);
    pv_respond([
        'success' => $r['ok'], 'reason_code' => $r['reason_code'],
        'message' => $r['ok'] ? 'Check-in successful. Have a safe trip!' : $r['reason'],
        'checkin_id' => $r['checkin_id'], 'time' => $r['time'],
        'passenger' => pv_public_passenger($r['pass']),
    ]);
} catch (Throwable $ex) {
    error_log('UTCompass S3 checkin: ' . $ex->getMessage());
    pv_respond(['success' => false, 'message' => 'Server error. Please try again later.'], 500);
}
