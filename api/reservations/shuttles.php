<?php
/** GET api/reservations/shuttles.php -> list of shuttles */
require_once __DIR__ . '/../../config/db_s3.php';
require_once __DIR__ . '/../../includes/pass_verification.php';
try {
    $rows = getS3Db()->query('SELECT id, plate_no, route_name FROM shuttles ORDER BY id')->fetchAll();
    foreach ($rows as &$r) { $r['id'] = (int)$r['id']; }
    unset($r);
    pv_respond(['success' => true, 'shuttles' => $rows]);
} catch (Throwable $ex) {
    error_log('UTCompass S3 shuttles: ' . $ex->getMessage());
    pv_respond(['success' => false, 'message' => 'Unable to load shuttles.'], 500);
}
