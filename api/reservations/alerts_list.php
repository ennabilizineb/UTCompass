<?php
/**
 * GET api/reservations/alerts_list.php  
 * Active alerts first (critical, warning, info), newest first, plus summary counts of active alerts.
 * A shuttle_id filter also returns alerts that apply to all shuttles.
 */
require_once __DIR__ . '/../../config/db_s3.php';
require_once __DIR__ . '/../../includes/service_alerts.php';
try {
    pv_respond(['success' => true] + sa_list(getS3Db(), $_GET));
} catch (InvalidArgumentException $ex) {
    pv_respond(['success' => false, 'message' => $ex->getMessage()], 400);
} catch (Throwable $ex) {
    error_log('UTCompass S3 alerts_list: ' . $ex->getMessage());
    pv_respond(['success' => false, 'message' => 'Server error. Please try again later.'], 500);
}
