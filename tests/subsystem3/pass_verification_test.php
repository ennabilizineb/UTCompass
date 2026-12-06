<?php
/**
 * Run from the subsystem3 folder:  php tests/pass_verification_test.php
 * Tests the rules in helpers/pass_verification.php on an in-memory SQLite copy of the tables (no MySQL needed).
 */
require __DIR__ . '/../../includes/pass_verification.php';
require __DIR__ . '/support/sqlite_schema.php';

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
s3_test_schema($pdo);

$pass = 0; $fail = 0;
function check(string $name, $actual, $expected): void {
    global $pass, $fail;
    if ($actual === $expected) { $pass++; echo "PASS  $name\n"; }
    else { $fail++; echo "FAIL  $name  (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\n"; }
}
$now = '2026-12-04 10:00:00';

// code format
check('normalise lowercase + spaces', pv_normalise_code('  utc-1001 '), 'UTC-1001');
check('rejects symbols (SQL-looking)', pv_normalise_code("UTC';--"), null);
check('rejects empty', pv_normalise_code(''), null);
check('rejects too short', pv_normalise_code('AB'), null);
check('rejects too long', pv_normalise_code(str_repeat('A', 31)), null);

// verification
check('valid pass', pv_verify($pdo, 'UTC-1001', $now)['ok'], true);
check('unknown pass', pv_verify($pdo, 'UTC-9999', $now)['reason_code'], 'not_found');
check('expired pass', pv_verify($pdo, 'UTC-1002', $now)['reason_code'], 'expired');
check('suspended pass', pv_verify($pdo, 'UTC-1003', $now)['reason_code'], 'suspended');
check('cancelled pass', pv_verify($pdo, 'UTC-1006', $now)['reason_code'], 'cancelled');
check('not yet valid', pv_verify($pdo, 'UTC-1005', $now)['reason_code'], 'not_yet_valid');
check('boundary: exactly valid_to', pv_verify($pdo, 'UTC-1002', '2026-09-30 23:59:59')['ok'], true);
check('boundary: exactly valid_from', pv_verify($pdo, 'UTC-1001', '2026-09-01 00:00:00')['ok'], true);
check('verify writes nothing', (int)$pdo->query('SELECT COUNT(*) FROM checkins')->fetchColumn(), 0);

// check-in flow
check('check-in success', pv_checkin($pdo, 'UTC-1001', 1, $now)['ok'], true);
check('duplicate within 5 min', pv_checkin($pdo, 'UTC-1001', 1, '2026-12-04 10:02:00')['reason_code'], 'duplicate');
check('same pass, other shuttle ok', pv_checkin($pdo, 'UTC-1001', 2, '2026-12-04 10:02:00')['ok'], true);
check('same shuttle after window ok', pv_checkin($pdo, 'UTC-1001', 1, '2026-12-04 10:06:00')['ok'], true);
check('single pass first use', pv_checkin($pdo, 'UTC-1004', 1, $now)['ok'], true);
check('single pass second use', pv_checkin($pdo, 'UTC-1004', 2, '2026-12-04 12:00:00')['reason_code'], 'single_used');
$r = pv_checkin($pdo, 'UTC-1003', 1, $now);
check('suspended rejected', [$r['ok'], $r['reason_code']], [false, 'suspended']);
check('unknown rejected', pv_checkin($pdo, 'UTC-9999', 1, $now)['reason_code'], 'not_found');
$row = $pdo->query("SELECT pass_id, result FROM checkins WHERE reason_code = 'not_found'")->fetch();
check('unknown pass logged with null pass_id', [$row['pass_id'], $row['result']], [null, 'rejected']);
check('success count', (int)$pdo->query("SELECT COUNT(*) FROM checkins WHERE result = 'success'")->fetchColumn(), 4);
check('shuttle exists', pv_shuttle_exists($pdo, 1), true);
check('shuttle missing', pv_shuttle_exists($pdo, 99), false);
check('public view hides internal ids', array_keys(pv_public_passenger(pv_find_pass($pdo, 'UTC-1001'))), ['name', 'matric_no', 'pass_type', 'valid_to']);

// history
$h = pv_history($pdo, []);
check('history summary', $h['summary'], ['total' => 8, 'success' => 4, 'rejected' => 4]);
check('history newest first', $h['rows'][0]['checkin_time'] >= $h['rows'][1]['checkin_time'], true);
$h = pv_history($pdo, ['result' => 'rejected']);
check('history filter rejected (summary keeps both counts)', [count($h['rows']), $h['summary']['total']], [4, 8]);
check('history filter shuttle 2', count(pv_history($pdo, ['shuttle_id' => '2'])['rows']), 2);
check('history filter date', count(pv_history($pdo, ['date' => '2026-12-04'])['rows']), 8);
check('history filter other date', count(pv_history($pdo, ['date' => '2026-12-05'])['rows']), 0);
check('history limit', count(pv_history($pdo, ['limit' => '3'])['rows']), 3);
check('history bad limit falls back', count(pv_history($pdo, ['limit' => '9999'])['rows']), 8);
try { pv_history($pdo, ['date' => 'abc']); check('history bad date throws', false, true); }
catch (InvalidArgumentException $e) { check('history bad date throws', true, true); }

echo "\n$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
