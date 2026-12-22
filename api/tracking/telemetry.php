<?php
declare(strict_types=1);
/**
 * Telemetry Controller (Subsystem 2, Module 2.1)
 *
 *  POST /api/tracking/telemetry.php           Ingest one GPS point
 *       Header: X-API-KEY: <bus key>
 *       Body:   {"lat":1.5596,"lng":103.6381,"speed_kmh":24.5,"accuracy_m":8,"recorded_at":"2026-12-02T08:30:00Z"}
 *       Reply:  201 accepted | 200 accepted:false (rejected) | 401 | 422
 *
 *  GET  /api/tracking/telemetry.php[?vehicle_id=1]   Latest smoothed positions
 *       (hand-off contract for Module 2.2 Live Streaming and Module 2.3 ETA)
 */
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/http.php';
require_once __DIR__ . '/../../includes/smoothing.php';

switch ($_SERVER['REQUEST_METHOD']) {
    case 'POST': handle_ingest(); break;
    case 'GET':  handle_latest(); break;
    default:     respond(405, ['error' => 'Use POST (ingest) or GET (latest)']);
}

function handle_ingest(): never {
    $cfg = app_config();
    $pdo = db();

    // 1. Authenticate the bus by API key (vehicle id comes from the key, never from the body).
    $key = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if ($key === '') respond(401, ['error' => 'Missing X-API-KEY header']);
    $st = $pdo->prepare('SELECT vehicle_id FROM vehicles WHERE api_key_hash = ? AND is_active = 1');
    $st->execute([hash('sha256', $key)]);
    $vehicleId = $st->fetchColumn();
    if ($vehicleId === false) respond(401, ['error' => 'Invalid API key']);
    $vehicleId = (int)$vehicleId;

    // 2. Parse + validate.
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($data)) respond(422, ['error' => 'Body must be valid JSON']);
    $errors = validate_payload($data, $cfg);
    if ($errors) respond(422, ['error' => 'Validation failed', 'details' => $errors]);

    $lat = (float)$data['lat'];
    $lng = (float)$data['lng'];
    $speed = isset($data['speed_kmh']) ? (float)$data['speed_kmh'] : null;
    $acc = isset($data['accuracy_m']) ? (float)$data['accuracy_m'] : null;
    $t = parse_utc($data['recorded_at']);
    $tStr = $t->format('Y-m-d H:i:s.v');

    // 3. Compare with the last known position.
    $st = $pdo->prepare('SELECT lat, lng, heading_deg, recorded_at FROM bus_live_position WHERE vehicle_id = ?');
    $st->execute([$vehicleId]);
    $row = $st->fetch();
    $prev = $row ? [
        'lat' => (float)$row['lat'], 'lng' => (float)$row['lng'],
        'heading' => $row['heading_deg'] !== null ? (float)$row['heading_deg'] : null,
        'recorded_at' => new DateTimeImmutable($row['recorded_at'], new DateTimeZone('UTC')),
    ] : null;

    $rejectReason = null;
    if ($prev !== null) {
        if ($t <= $prev['recorded_at']) {
            $rejectReason = 'stale_or_duplicate';
        } else {
            [$isOutlier] = is_speed_outlier($prev, $lat, $lng, $t, $cfg);
            if ($isOutlier) $rejectReason = 'speed_outlier';
        }
    }

    $insRaw = $pdo->prepare(
        'INSERT INTO gps_raw (vehicle_id, lat, lng, speed_kmh, accuracy_m, recorded_at, status, reject_reason)
         VALUES (?,?,?,?,?,?,?,?)'
    );

    // 4a. Rejected: keep for audit, do not touch live position.
    if ($rejectReason !== null) {
        $insRaw->execute([$vehicleId, $lat, $lng, $speed, $acc, $tStr, 'rejected', $rejectReason]);
        respond(200, ['accepted' => false, 'reason' => $rejectReason]);
    }

    // 4b. Accepted: smooth and store.
    $gap = $prev ? $t->getTimestamp() - $prev['recorded_at']->getTimestamp() : PHP_INT_MAX;
    $s = smooth_point($prev, $lat, $lng, (int)min($gap, PHP_INT_MAX), $cfg);

    if ($speed === null && $prev !== null && $gap > 0) {
        $speed = round(haversine_m($prev['lat'], $prev['lng'], $s['lat'], $s['lng']) / $gap * 3.6, 1);
    }

    try {
        $pdo->beginTransaction();
        $insRaw->execute([$vehicleId, $lat, $lng, $speed, $acc, $tStr, 'accepted', null]);
        $rawId = (int)$pdo->lastInsertId();

        $pdo->prepare(
            'INSERT INTO gps_smoothed (raw_id, vehicle_id, lat, lng, speed_kmh, heading_deg, recorded_at)
             VALUES (?,?,?,?,?,?,?)'
        )->execute([$rawId, $vehicleId, $s['lat'], $s['lng'], $speed, $s['heading'], $tStr]);

        $pdo->prepare(
            'INSERT INTO bus_live_position (vehicle_id, lat, lng, speed_kmh, heading_deg, recorded_at)
             VALUES (?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE lat=VALUES(lat), lng=VALUES(lng), speed_kmh=VALUES(speed_kmh),
                                     heading_deg=VALUES(heading_deg), recorded_at=VALUES(recorded_at)'
        )->execute([$vehicleId, $s['lat'], $s['lng'], $speed, $s['heading'], $tStr]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        respond(500, ['error' => 'Could not store position']);
    }

    respond(201, [
        'accepted' => true,
        'raw_id'   => $rawId,
        'smoothed' => [
            'lat' => round($s['lat'], 6), 'lng' => round($s['lng'], 6),
            'heading_deg' => $s['heading'] !== null ? round($s['heading'], 1) : null,
            'speed_kmh' => $speed,
        ],
    ]);
}

function handle_latest(): never {
    $cfg = app_config();
    $pdo = db();

    // Handle ?view=recent for Telemetry Monitor
    if (($_GET['view'] ?? '') === 'recent') {
        $limit = isset($_GET['limit']) ? max(1, min(500, (int)$_GET['limit'])) : 50;
        $sql = 'SELECT r.raw_id, r.vehicle_id, v.plate_no, v.name,
                       r.lat, r.lng, s.lat AS smoothed_lat, s.lng AS smoothed_lng,
                       r.speed_kmh, r.status, r.reject_reason, r.recorded_at
                FROM gps_raw r
                JOIN vehicles v ON v.vehicle_id = r.vehicle_id
                LEFT JOIN gps_smoothed s ON s.raw_id = r.raw_id
                WHERE 1=1';
        $args = [];
        if (isset($_GET['vehicle_id'])) {
            $sql .= ' AND r.vehicle_id = ?';
            $args[] = (int)$_GET['vehicle_id'];
        }
        $sql .= ' ORDER BY r.raw_id DESC LIMIT ' . $limit;

        $st = $pdo->prepare($sql);
        $st->execute($args);

        $records = [];
        foreach ($st->fetchAll() as $r) {
            $ts = new DateTimeImmutable($r['recorded_at'], new DateTimeZone('UTC'));
            $records[] = [
                'raw_id'        => (int)$r['raw_id'],
                'vehicle_id'    => (int)$r['vehicle_id'],
                'plate_no'      => $r['plate_no'],
                'name'          => $r['name'],
                'lat'           => (float)$r['lat'],
                'lng'           => (float)$r['lng'],
                'smoothed_lat'  => $r['smoothed_lat'] !== null ? (float)$r['smoothed_lat'] : null,
                'smoothed_lng'  => $r['smoothed_lng'] !== null ? (float)$r['smoothed_lng'] : null,
                'speed_kmh'     => $r['speed_kmh'] !== null ? (float)$r['speed_kmh'] : null,
                'status'        => $r['status'],
                'reject_reason' => $r['reject_reason'],
                'recorded_at'   => $ts->format('Y-m-d\TH:i:s.v\Z'),
            ];
        }
        respond(200, ['count' => count($records), 'records' => $records]);
    }

    // Default: latest smoothed position per active bus
    $sql = 'SELECT p.vehicle_id, v.plate_no, v.name, p.lat, p.lng, p.speed_kmh, p.heading_deg, p.recorded_at
            FROM bus_live_position p JOIN vehicles v ON v.vehicle_id = p.vehicle_id
            WHERE v.is_active = 1';
    $args = [];
    if (isset($_GET['vehicle_id'])) {
        $sql .= ' AND p.vehicle_id = ?';
        $args[] = (int)$_GET['vehicle_id'];
    }
    $st = $pdo->prepare($sql);
    $st->execute($args);

    $now = time();
    $buses = [];
    foreach ($st->fetchAll() as $r) {
        $ts = new DateTimeImmutable($r['recorded_at'], new DateTimeZone('UTC'));
        $age = $now - $ts->getTimestamp();
        $buses[] = [
            'vehicle_id'  => (int)$r['vehicle_id'],
            'plate_no'    => $r['plate_no'],
            'name'        => $r['name'],
            'lat'         => (float)$r['lat'],
            'lng'         => (float)$r['lng'],
            'speed_kmh'   => $r['speed_kmh'] !== null ? (float)$r['speed_kmh'] : null,
            'heading_deg' => $r['heading_deg'] !== null ? (float)$r['heading_deg'] : null,
            'recorded_at' => $ts->format('Y-m-d\TH:i:s.v\Z'),
            'age_seconds' => $age,
            'stale'       => $age > ($cfg['stale_after_s'] ?? 30),
        ];
    }
    respond(200, ['count' => count($buses), 'buses' => $buses]);
}