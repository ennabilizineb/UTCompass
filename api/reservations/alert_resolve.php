<?php
/**
 * POST api/reservations/alert_resolve.php   fields: csrf, id
 * Marks an active alert as resolved. Unknown id = 404, already resolved = 409.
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
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        pv_respond(['success' => false, 'message' => 'Alert id is required.'], 400);
    }
    $r = sa_resolve(getS3Db(), $id);
    if ($r === 'not_found')        { pv_respond(['success' => false, 'message' => 'Alert not found.'], 404); }
    if ($r === 'already_resolved') { pv_respond(['success' => false, 'message' => 'Alert is already resolved.'], 409); }
    pv_respond(['success' => true, 'message' => 'Alert resolved.']);
} catch (Throwable $ex) {
    error_log('UTCompass S3 alert_resolve: ' . $ex->getMessage());
    pv_respond(['success' => false, 'message' => 'Server error. Please try again later.'], 500);
}
