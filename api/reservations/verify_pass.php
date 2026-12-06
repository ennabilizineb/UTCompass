<?php
/**
 * GET api/reservations/verify_pass.php?pass_code=UTC-1001
 * Checks a pass without recording a check-in.
 */
require_once __DIR__ . '/../../config/db_s3.php';
require_once __DIR__ . '/../../includes/pass_verification.php';
try {
    $code = pv_normalise_code((string)($_GET['pass_code'] ?? ''));
    if ($code === null) {
        pv_respond(['success' => false, 'reason_code' => 'invalid_format', 'message' => 'Enter a valid pass code (letters, numbers and dashes).'], 400);
    }
    $v = pv_verify(getS3Db(), $code);
    pv_respond(['success' => $v['ok'], 'reason_code' => $v['reason_code'], 'message' => $v['reason'],
                'passenger' => pv_public_passenger($v['pass'])]);
} catch (Throwable $ex) {
    error_log('UTCompass S3 verify: ' . $ex->getMessage());
    pv_respond(['success' => false, 'message' => 'Server error. Please try again later.'], 500);
}
