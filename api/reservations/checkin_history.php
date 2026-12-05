<?php
/**
 * GET api/reservations/checkin_history.php   optional: result=success|rejected, shuttle_id, date=YYYY-MM-DD, limit=1..100
 * Newest first, plus summary counts. No login yet (added at Sprint 4 integration).
 */
require_once __DIR__ . '/../../config/db_s3.php';
require_once __DIR__ . '/../../includes/pass_verification.php';
try {
    pv_respond(['success' => true] + pv_history(getS3Db(), $_GET));
} catch (InvalidArgumentException $ex) {
    pv_respond(['success' => false, 'message' => $ex->getMessage()], 400);
} catch (Throwable $ex) {
    error_log('UTCompass S3 history: ' . $ex->getMessage());
    pv_respond(['success' => false, 'message' => 'Server error. Please try again later.'], 500);
}
