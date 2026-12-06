<?php
declare(strict_types=1);
/**
 * Fake bus that drives a loop around UTM JB and POSTs noisy GPS points.
 * Usage:
 *   php simulator/gps_simulator.php --url=http://localhost/utcompass/api/tracking/telemetry.php \
 *        --key=demo-key-bus01 --interval=3 --count=60 --outliers=0.05
 * Waypoints are approximate: replace them with real stop coordinates later.
 */
$o = getopt('', ['url::', 'key::', 'interval::', 'count::', 'outliers::']);
$url      = $o['url']      ?? 'http://localhost/utcompass/api/tracking/telemetry.php';
$key      = $o['key']      ?? 'demo-key-bus01';
$interval = (float)($o['interval'] ?? 3);
$count    = (int)($o['count'] ?? 60);
$pOutlier = (float)($o['outliers'] ?? 0.05);

$way = [[1.5585, 103.6350], [1.5610, 103.6380], [1.5600, 103.6420], [1.5570, 103.6400]];
$speedMps = 8.0;
[$lat, $lng] = $way[0];
$target = 1;

function move_m(float &$lat, float &$lng, float $dNorth, float $dEast): void {
    $lat += $dNorth / 111320.0;
    $lng += $dEast / (111320.0 * cos(deg2rad($lat)));
}

for ($i = 1; $i <= $count; $i++) {
    // advance toward next waypoint
    [$tLat, $tLng] = $way[$target];
    $n = ($tLat - $lat) * 111320.0;
    $e = ($tLng - $lng) * 111320.0 * cos(deg2rad($lat));
    $dist = hypot($n, $e);
    $step = $speedMps * $interval;
    if ($dist <= $step) { $lat = $tLat; $lng = $tLng; $target = ($target + 1) % count($way); }
    else { move_m($lat, $lng, $n / $dist * $step, $e / $dist * $step); }

    // add GPS noise (+/- 5 m) and the occasional wild jump
    $sendLat = $lat; $sendLng = $lng;
    move_m($sendLat, $sendLng, mt_rand(-50, 50) / 10, mt_rand(-50, 50) / 10);
    $tag = 'ok';
    if (mt_rand() / mt_getrandmax() < $pOutlier) {
        move_m($sendLat, $sendLng, mt_rand(400, 900), mt_rand(400, 900));
        $tag = 'JUMP';
    }

    $payload = json_encode([
        'lat' => round($sendLat, 6), 'lng' => round($sendLng, 6),
        'speed_kmh' => round($speedMps * 3.6, 1), 'accuracy_m' => 8,
        'recorded_at' => gmdate('Y-m-d\TH:i:s\Z'),
    ]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', "X-API-KEY: $key"],
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    printf("#%03d [%s] HTTP %d %s\n", $i, $tag, $code, $res);
    usleep((int)($interval * 1_000_000));
}