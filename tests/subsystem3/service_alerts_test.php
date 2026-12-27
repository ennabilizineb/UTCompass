<?php
/**
 * Run from the repo root:  php tests/subsystem3/service_alerts_test.php
 * Tests the rules in includes/service_alerts.php on an in-memory SQLite copy of the tables (no MySQL needed).
 */
require __DIR__ . '/../../includes/service_alerts.php';
require __DIR__ . '/support/sqlite_schema.php';

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
s3_test_schema($pdo);
s3_test_alerts_schema($pdo);

$pass = 0; $fail = 0;
function check(string $name, $actual, $expected): void {
    global $pass, $fail;
    if ($actual === $expected) { $pass++; echo "PASS  $name\n"; }
    else { $fail++; echo "FAIL  $name  (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\n"; }
}
$good = ['alert_type' => 'delay', 'severity' => 'warning', 'title' => 'Route A running late', 'message' => 'Heavy traffic near the main gate.', 'shuttle_id' => '1', 'delay_minutes' => '15'];
$now = '2026-12-22 10:00:00';

// validation
$v = sa_validate($pdo, $good);
check('valid delay alert has no errors', $v['errors'], []);
check('clean values are typed', [$v['clean']['shuttle_id'], $v['clean']['delay_minutes']], [1, 15]);
check('empty shuttle means all shuttles', sa_validate($pdo, ['shuttle_id' => ''] + $good)['clean']['shuttle_id'], null);
check('unknown type rejected', array_keys(sa_validate($pdo, ['alert_type' => 'fire'] + $good)['errors']), ['alert_type']);
check('missing severity rejected', array_keys(sa_validate($pdo, ['severity' => ''] + $good)['errors']), ['severity']);
check('short title rejected', array_keys(sa_validate($pdo, ['title' => 'ab'] + $good)['errors']), ['title']);
check('title of 121 chars rejected', array_keys(sa_validate($pdo, ['title' => str_repeat('a', 121)] + $good)['errors']), ['title']);
check('title of 120 chars accepted', sa_validate($pdo, ['title' => str_repeat('a', 120)] + $good)['errors'], []);
check('short message rejected', array_keys(sa_validate($pdo, ['message' => 'hi'] + $good)['errors']), ['message']);
check('message of 501 chars rejected', array_keys(sa_validate($pdo, ['message' => str_repeat('a', 501)] + $good)['errors']), ['message']);
check('spaces are trimmed', sa_validate($pdo, ['title' => '   Road works   '] + $good)['clean']['title'], 'Road works');
check('unknown shuttle rejected', array_keys(sa_validate($pdo, ['shuttle_id' => '99'] + $good)['errors']), ['shuttle_id']);
check('non-numeric shuttle rejected', array_keys(sa_validate($pdo, ['shuttle_id' => 'abc'] + $good)['errors']), ['shuttle_id']);
check('delay needs minutes', array_keys(sa_validate($pdo, ['delay_minutes' => ''] + $good)['errors']), ['delay_minutes']);
check('delay of 0 rejected', array_keys(sa_validate($pdo, ['delay_minutes' => '0'] + $good)['errors']), ['delay_minutes']);
check('delay of 181 rejected', array_keys(sa_validate($pdo, ['delay_minutes' => '181'] + $good)['errors']), ['delay_minutes']);
check('delay of 180 accepted', sa_validate($pdo, ['delay_minutes' => '180'] + $good)['errors'], []);
$d = sa_validate($pdo, ['alert_type' => 'disruption', 'delay_minutes' => '999'] + $good);
check('non-delay alert ignores delay minutes', [$d['errors'], $d['clean']['delay_minutes']], [[], null]);
check('several errors reported together', array_keys(sa_validate($pdo, [])['errors']), ['alert_type', 'severity', 'title', 'message']);

// create + list
$id1 = sa_create($pdo, sa_validate($pdo, $good)['clean'], '2026-12-22 09:00:00');
$id2 = sa_create($pdo, sa_validate($pdo, ['alert_type' => 'disruption', 'severity' => 'critical', 'title' => 'Shuttle breakdown', 'message' => 'JQB 5678 is out of service.', 'shuttle_id' => '2'])['clean'], '2026-12-22 09:30:00');
$id3 = sa_create($pdo, sa_validate($pdo, ['alert_type' => 'route_change', 'severity' => 'info', 'title' => 'Library stop closed', 'message' => 'All shuttles skip the Library stop.', 'shuttle_id' => ''])['clean'], '2026-12-22 08:00:00');
check('created ids count up', [$id1, $id2, $id3], [1, 2, 3]);
$row = $pdo->query('SELECT status, resolved_at FROM service_alerts WHERE id = 1')->fetch();
check('new alert is active', [$row['status'], $row['resolved_at']], ['active', null]);

$l = sa_list($pdo, []);
check('default list shows active only', count($l['rows']), 3);
check('summary counts', $l['summary'], ['active' => 3, 'critical' => 1, 'warning' => 1, 'info' => 1]);
check('critical first, then warning, then info', array_column($l['rows'], 'severity'), ['critical', 'warning', 'info']);
check('shuttle label joined', $l['rows'][0]['plate_no'], 'JQB 5678');
check('all-shuttle alert has null shuttle', $l['rows'][2]['shuttle_id'], null);
check('delay minutes is an int', $l['rows'][1]['delay_minutes'], 15);

$l = sa_list($pdo, ['shuttle_id' => '1']);
check('shuttle filter includes all-shuttle alerts', array_column($l['rows'], 'id'), [1, 3]);
check('shuttle filter summary follows the shuttle', $l['summary']['active'], 2);
check('type filter', array_column(sa_list($pdo, ['alert_type' => 'disruption'])['rows'], 'id'), [2]);
check('limit', count(sa_list($pdo, ['limit' => '2'])['rows']), 2);
check('bad limit falls back to 50', count(sa_list($pdo, ['limit' => '9999'])['rows']), 3);
foreach ([['status' => 'deleted'], ['alert_type' => 'fire'], ['shuttle_id' => 'abc']] as $bad) {
    try { sa_list($pdo, $bad); check('bad filter throws ' . key($bad), false, true); }
    catch (InvalidArgumentException $e) { check('bad filter throws ' . key($bad), true, true); }
}

// resolve
check('resolve an active alert', sa_resolve($pdo, 2, '2026-12-22 11:00:00'), 'resolved');
$row = $pdo->query('SELECT status, resolved_at FROM service_alerts WHERE id = 2')->fetch();
check('resolved row has a time', [$row['status'], $row['resolved_at']], ['resolved', '2026-12-22 11:00:00']);
check('resolve twice', sa_resolve($pdo, 2), 'already_resolved');
check('resolve unknown id', sa_resolve($pdo, 99), 'not_found');
$l = sa_list($pdo, []);
check('resolved alert leaves the active list', array_column($l['rows'], 'id'), [1, 3]);
check('summary drops the resolved alert', $l['summary'], ['active' => 2, 'critical' => 0, 'warning' => 1, 'info' => 1]);
check('status=resolved lists only resolved', array_column(sa_list($pdo, ['status' => 'resolved'])['rows'], 'id'), [2]);
$l = sa_list($pdo, ['status' => 'all']);
check('status=all lists everything, active first', array_column($l['rows'], 'id'), [1, 3, 2]);

// display helpers
check('target label for a shuttle', sa_target_label(['shuttle_id' => 1, 'plate_no' => 'JQA 1234', 'route_name' => 'Campus Route A']), 'JQA 1234 (Campus Route A)');
check('target label for all shuttles', sa_target_label(['shuttle_id' => null]), 'All shuttles');
check('type labels', [sa_type_label('delay'), sa_type_label('route_change')], ['Delay', 'Route change']);
check('html in text is escaped on output', pv_e('<script>alert(1)</script>'), '&lt;script&gt;alert(1)&lt;/script&gt;');

echo "\n$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
