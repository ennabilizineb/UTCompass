<?php
declare(strict_types=1);

/**
 * GPS validation, distance, outlier detection and exponential smoothing helpers.
 * Used by api/tracking/telemetry.php. Reads the keys defined in config/config.php.
 */

function parse_utc(string $iso): DateTimeImmutable
{
    $iso = trim($iso);
    // Require an ISO-8601 style timestamp (rejects relative strings such as "yesterday").
    if (!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:?\d{2})?$/i', $iso)) {
        throw new InvalidArgumentException('Invalid ISO-8601 timestamp');
    }
    $dt = new DateTimeImmutable($iso, new DateTimeZone('UTC'));
    return $dt->setTimezone(new DateTimeZone('UTC'));
}

function haversine_m(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371000.0;
    $phi1 = deg2rad($lat1);
    $phi2 = deg2rad($lat2);
    $dPhi = deg2rad($lat2 - $lat1);
    $dLam = deg2rad($lng2 - $lng1);
    $a = sin($dPhi / 2) ** 2 + cos($phi1) * cos($phi2) * sin($dLam / 2) ** 2;
    return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function bearing_deg(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $phi1 = deg2rad($lat1);
    $phi2 = deg2rad($lat2);
    $dLam = deg2rad($lng2 - $lng1);
    $y = sin($dLam) * cos($phi2);
    $x = cos($phi1) * sin($phi2) - sin($phi1) * cos($phi2) * cos($dLam);
    return fmod(rad2deg(atan2($y, $x)) + 360.0, 360.0);
}

function validate_payload(array $data, array $cfg, ?DateTimeImmutable $now = null): array
{
    $errors = [];
    $b = $cfg['campus_bounds'] ?? ['lat_min' => 1.5400, 'lat_max' => 1.5800, 'lng_min' => 103.6100, 'lng_max' => 103.6700];

    if (!isset($data['lat']) || !is_numeric($data['lat'])) {
        $errors[] = 'lat is required and must be numeric';
    } else {
        $lat = (float)$data['lat'];
        if ($lat < $b['lat_min'] || $lat > $b['lat_max']) {
            $errors[] = "lat ($lat) is outside the campus area";
        }
    }

    if (!isset($data['lng']) || !is_numeric($data['lng'])) {
        $errors[] = 'lng is required and must be numeric';
    } else {
        $lng = (float)$data['lng'];
        if ($lng < $b['lng_min'] || $lng > $b['lng_max']) {
            $errors[] = "lng ($lng) is outside the campus area";
        }
    }

    if (isset($data['accuracy_m'])) {
        if (!is_numeric($data['accuracy_m']) || (float)$data['accuracy_m'] < 0) {
            $errors[] = 'accuracy_m must be a non-negative number';
        } elseif ((float)$data['accuracy_m'] > ($cfg['max_accuracy_m'] ?? 50.0)) {
            $errors[] = "accuracy_m ({$data['accuracy_m']}) is worse than the allowed " . ($cfg['max_accuracy_m'] ?? 50.0) . ' m';
        }
    }

    if (isset($data['speed_kmh']) && (!is_numeric($data['speed_kmh']) || (float)$data['speed_kmh'] < 0)) {
        $errors[] = 'speed_kmh must be a non-negative number';
    }

    if (empty($data['recorded_at']) || !is_string($data['recorded_at'])) {
        $errors[] = 'recorded_at is required';
    } else {
        try {
            $t = parse_utc($data['recorded_at']);
            $now ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
            $ahead = $t->getTimestamp() - $now->getTimestamp();
            if (-$ahead > ($cfg['max_age_s'] ?? 300)) {
                $errors[] = 'recorded_at is too old';
            }
            if ($ahead > ($cfg['max_future_skew_s'] ?? 60)) {
                $errors[] = 'recorded_at is in the future';
            }
        } catch (Throwable $e) {
            $errors[] = 'recorded_at must be a valid ISO-8601 timestamp';
        }
    }

    return $errors;
}

/** @return array{0: bool, 1: float} [is outlier, implied speed in km/h] */
function is_speed_outlier(array $prev, float $lat, float $lng, DateTimeImmutable $t, array $cfg): array
{
    $dt = $t->getTimestamp() - $prev['recorded_at']->getTimestamp();
    if ($dt <= 0) {
        return [true, 0.0];
    }
    $mps = haversine_m($prev['lat'], $prev['lng'], $lat, $lng) / $dt;
    return [$mps > ($cfg['max_speed_mps'] ?? 22.0), round($mps * 3.6, 1)];
}

function smooth_point(?array $prev, float $lat, float $lng, int $gapSec, array $cfg): array
{
    if ($prev === null || $gapSec > ($cfg['reset_gap_s'] ?? 120)) {
        return ['lat' => $lat, 'lng' => $lng, 'heading' => $prev['heading'] ?? null];
    }

    // Ignore GPS jitter: movement below the hold distance keeps the previous position.
    if (haversine_m($prev['lat'], $prev['lng'], $lat, $lng) < ($cfg['stationary_hold_m'] ?? 3.0)) {
        return ['lat' => $prev['lat'], 'lng' => $prev['lng'], 'heading' => $prev['heading'] ?? null];
    }

    $a = (float)($cfg['ema_alpha'] ?? 0.4);
    $sLat = $a * $lat + (1.0 - $a) * $prev['lat'];
    $sLng = $a * $lng + (1.0 - $a) * $prev['lng'];

    $heading = $prev['heading'] ?? null;
    if (haversine_m($prev['lat'], $prev['lng'], $sLat, $sLng) >= 1.0) {
        $heading = bearing_deg($prev['lat'], $prev['lng'], $sLat, $sLng);
    }
    return ['lat' => $sLat, 'lng' => $sLng, 'heading' => $heading];
}
