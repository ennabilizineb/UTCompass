<?php
declare(strict_types=1);

// UTCompass | Subsystem 2, Module 2.2: Server-Sent Events (SSE) Live Position Stream
// Endpoint: GET /api/tracking/stream.php[?vehicle_id=1]

$config = require __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';

// SSE headers & buffering disable
header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // Disable proxy buffering if behind Nginx

while (ob_get_level() > 0) {
    ob_end_flush();
}
@ini_set('output_buffering', 'off');
@ini_set('zlib.output_compression', '0');
set_time_limit(0);
ignore_user_abort(false);

$pdo          = db_connect($config);
$staleAfterS  = (int)($config['stale_after_s'] ?? 30);
$intervalS    = (int)($config['stream_interval_s'] ?? 2);
$vehicleId    = isset($_GET['vehicle_id']) && ctype_digit((string)$_GET['vehicle_id'])
                    ? (int)$_GET['vehicle_id']
                    : null;

// Tell EventSource to reconnect after 3 seconds if dropped
echo "retry: 3000\n\n";
flush();

function fetch_live_positions(PDO $pdo, int $staleAfterS, ?int $vehicleId): array
{
    $sql = "
        SELECT
            v.vehicle_id,
            v.plate_no,
            v.name,
            p.lat,
            p.lng,
            p.speed_kmh,
            p.heading_deg,
            p.recorded_at,
            TIMESTAMPDIFF(SECOND, p.recorded_at, UTC_TIMESTAMP()) AS age_seconds
        FROM bus_live_position p
        INNER JOIN vehicles v ON v.vehicle_id = p.vehicle_id
        WHERE v.is_active = 1
    ";
    $params = [];
    if ($vehicleId !== null) {
        $sql .= " AND v.vehicle_id = :vid";
        $params[':vid'] = $vehicleId;
    }
    $sql .= " ORDER BY v.vehicle_id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $buses = [];
    foreach ($rows as $row) {
        $age = max(0, (int)$row['age_seconds']);
        $buses[] = [
            'vehicle_id'  => (int)$row['vehicle_id'],
            'plate_no'    => $row['plate_no'],
            'name'        => $row['name'],
            'lat'         => (float)$row['lat'],
            'lng'         => (float)$row['lng'],
            'speed_kmh'   => $row['speed_kmh'] !== null ? (float)$row['speed_kmh'] : 0.0,
            'heading_deg' => $row['heading_deg'] !== null ? (float)$row['heading_deg'] : null,
            'recorded_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime($row['recorded_at'] . ' UTC')),
            'age_seconds' => $age,
            'stale'       => $age >= $staleAfterS,
        ];
    }

    return [
        'generated_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'count'        => count($buses),
        'buses'        => $buses,
    ];
}

// Keep stream open in a clean loop (max ~5 min per PHP worker on XAMPP, then EventSource auto-reconnects)
$maxTicks = (int)ceil(300 / max(1, $intervalS));
for ($tick = 0; $tick < $maxTicks; $tick++) {
    if (connection_aborted()) {
        break;
    }

    try {
        $payload = fetch_live_positions($pdo, $staleAfterS, $vehicleId);
        $json    = json_encode($payload, JSON_UNESCAPED_SLASHES);
        echo "event: positions\n";
        echo "data: {$json}\n\n";
    } catch (Throwable $e) {
        $err = json_encode(['error' => 'Stream query failed']);
        echo "event: error\n";
        echo "data: {$err}\n\n";
    }

    flush();
    sleep(max(1, $intervalS));
}