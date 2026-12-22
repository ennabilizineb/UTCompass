<?php
/**
 * POST api/reservations/alert_create.php   fields: csrf, alert_type, severity, title, message, shuttle_id (empty = all shuttles), delay_minutes (required for delay)
 * Creates an active alert. Bad input returns HTTP 422 with an "errors" object (field => message). Get csrf from api/reservations/csrf.php.
 * No admin login yet (added at Sprint 4 integration).
 */
require_once __DIR__ . '/../../config/db_s3.php';
require_once __DIR__ . '/../../includes/service_alerts.php';
try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        pv_respond(['success' => false, 'message' => 'Method not allowed.'], 405);
    }
    if (!pv_csrf_ok($_POST['csrf'] ?? '')) {
        pv_respond(['success' => false, 'message' => 'Invalid session. Refresh the page.'], 403);
    }
    $pdo = getS3Db();
    $v = sa_validate($pdo, $_POST);
    if ($v['errors']) {
        pv_respond(['success' => false, 'message' => 'Please fix the highlighted fields.', 'errors' => $v['errors']], 422);
    }
    $id = sa_create($pdo, $v['clean']);
    pv_respond(['success' => true, 'message' => 'Alert posted.', 'alert_id' => $id], 201);
} catch (Throwable $ex) {
    error_log('UTCompass S3 alert_create: ' . $ex->getMessage());
    pv_respond(['success' => false, 'message' => 'Server error. Please try again later.'], 500);
}
