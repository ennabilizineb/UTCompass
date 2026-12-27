<?php
declare(strict_types=1);
// Run: php tests/telemetry_test.php   (no database needed)
require_once __DIR__ . '/../includes/smoothing.php';
$cfg = require __DIR__ . '/../config/config.sample.php';

$pass = 0; $fail = 0;
function check(string $name, bool $ok): void {
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $name . PHP_EOL;
}
$utc = new DateTimeZone('UTC');
$now = new DateTimeImmutable('2026-12-02T08:30:00Z');

// --- distance / bearing
$d = haversine_m(1.5596, 103.6381, 1.5606, 103.6381);
check('0.001 deg latitude is about 111 m', abs($d - 111.2) < 1.0);
check('moving north gives heading ~0', bearing_deg(1.5596, 103.6381, 1.5606, 103.6381) < 1.0);

// --- validation
$ok = ['lat' => 1.5596, 'lng' => 103.6381, 'recorded_at' => '2026-12-02T08:30:00Z'];
check('valid payload passes', validate_payload($ok, $cfg, $now) === []);
check('missing lat rejected', validate_payload(['lng' => 103.63, 'recorded_at' => '2026-12-02T08:30:00Z'], $cfg, $now) !== []);
check('outside campus rejected', validate_payload(['lat' => 3.139, 'lng' => 101.686] + $ok, $cfg, $now) !== []);
check('poor accuracy rejected', validate_payload($ok + ['accuracy_m' => 500], $cfg, $now) !== []);
check('future timestamp rejected', validate_payload(['recorded_at' => '2026-12-02T09:30:00Z'] + $ok, $cfg, $now) !== []);
check('bad timestamp rejected', validate_payload(['recorded_at' => 'yesterday-ish'] + $ok, $cfg, $now) !== []);

// --- outlier detection
$prev = ['lat' => 1.5596, 'lng' => 103.6381, 'recorded_at' => new DateTimeImmutable('2026-12-02T08:29:57Z')];
[$jump] = is_speed_outlier($prev, 1.5650, 103.6381, $now, $cfg);   // ~600 m in 3 s
[$norm] = is_speed_outlier($prev, 1.5598, 103.6381, $now, $cfg);   // ~22 m in 3 s
check('600 m jump in 3 s is an outlier', $jump === true);
check('22 m in 3 s (7 m/s) is normal', $norm === false);

// --- smoothing
check('first point is passed through', smooth_point(null, 1.5, 103.6, 0, $cfg)['lat'] === 1.5);
$p = ['lat' => 1.5596, 'lng' => 103.6381, 'heading' => 90.0];
$hold = smooth_point($p, 1.55961, 103.63811, 3, $cfg);   // ~1 m wobble
check('tiny jitter is held in place', $hold['lat'] === $p['lat'] && $hold['lng'] === $p['lng']);
$moved = smooth_point($p, 1.5606, 103.6381, 3, $cfg);    // 111 m north
check('real movement is followed but damped', $moved['lat'] > $p['lat'] && $moved['lat'] < 1.5606);
check('heading points roughly north', $moved['heading'] < 5.0 || $moved['heading'] > 355.0);
$reset = smooth_point($p, 1.5606, 103.6381, 600, $cfg);
check('long gap resets smoothing', abs($reset['lat'] - 1.5606) < 1e-9);

echo PHP_EOL . "$pass passed, $fail failed" . PHP_EOL;
exit($fail === 0 ? 0 : 1);