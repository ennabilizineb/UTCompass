<?php
declare(strict_types=1);

/**
 * GPS Validation, Distance, Outlier Detection & Exponential Smoothing Helpers
 * Used by api/tracking/telemetry.php
 */

function parse_utc(string $iso): DateTimeImmutable
{
    $dt = new DateTimeImmutable($iso, new DateTimeZone('UTC'));
    return $dt->setTimezone(new DateTimeZone('UTC'));
}

function haversine_m(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371000.0; // Earth radius in metres
    $phi1 = deg2rad($lat1);
    $phi2 = deg2rad($lat2);
    $dPhi = deg2rad($lat2 - $lat1);
    $dLam = deg2rad($lng2 - $lng1);

    $a = sin($dPhi / 2) ** 2 + cos($phi1) * cos($phi2) * sin($dLam / 2) ** 2;
    return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function validate_payload(array $data, array $cfg): array
{
    $errors = [];

    // 1. Latitude & Longitude presence and numeric bounds
    if (!isset($data['lat']) || !is_numeric($data['lat'])) {
        $errors[] = 'lat is required and must be numeric';
    } else {
        $lat = (float)$data['lat'];
        $minLat = $cfg['bounds']['min_lat'] ?? 1.5300; // UTM JB south bound
        $maxLat = $cfg['bounds']['max_lat'] ?? 1.5850; // UTM JB north bound
        if ($lat < $minLat || $lat > $maxLat) {
            $errors[] = "lat ($lat) is outside campus geofence";
        }
    }

    if (!isset($data['lng']) || !is_numeric($data['lng'])) {
        $errors[] = 'lng is required and must be numeric';
    } else {
        $lng = (float)$data['lng'];
        $minLng = $cfg['bounds']['min_lng'] ?? 103.6150; // UTM JB west bound
        $maxLng = $cfg['bounds']['max_lng'] ?? 103.6650; // UTM JB east bound
        if ($lng < $minLng || $lng > $maxLng) {
            $errors[] = "lng ($lng) is outside campus geofence";
        }
    }

    // 2. Accuracy check
    if (isset($data['accuracy_m']) && $data['accuracy_m'] !== null) {
        if (!is_numeric($data['accuracy_m']) || (float)$data['accuracy_m'] < 0) {
            $errors[] = 'accuracy_m must be a non-negative number';
        } else {
            $maxAcc = $cfg['max_accuracy_m'] ?? 100.0;
            if ((float)$data['accuracy_m'] > $maxAcc) {
                $errors[] = "accuracy_m ({$data['accuracy_m']}m) exceeds maximum allowed ({$maxAcc}m)";
            }
        }
    }

    // 3. Speed check
    if (isset($data['speed_kmh']) && $data['speed_kmh'] !== null) {
        if (!is_numeric($data['speed_kmh']) || (float)$data['speed_kmh'] < 0) {
            $errors[] = 'speed_kmh must be a non-negative number';
        }
    }

    // 4. Timestamp validation (ISO-8601 UTC, not too old, not in the future)
    if (empty($data['recorded_at']) || !is_string($data['recorded_at'])) {
        $errors[] = 'recorded_at is required';
    } else {
        try {
            $t = parse_utc($data['recorded_at']);
            $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            $diff = $now->getTimestamp() - $t->getTimestamp();

            $maxAge = $cfg['max_age_s'] ?? 300;       // 5 min stale limit
            $maxFuture = $cfg['max_future_s'] ?? 30; // 30 s clock skew allowance

            if ($diff > $maxAge) {
                $errors[] = "recorded_at is too old ({$diff}s ago)";
            } elseif ($diff < -$maxFuture) {
                $errors[] = 'recorded_at cannot be in the future';
            }
        } catch (Throwable $e) {
            $errors[] = 'recorded_at must be a valid ISO-8601 timestamp';
        }
    }

    return $errors;
}

function is_speed_outlier(array $prev, float $lat, float $lng, DateTimeImmutable $t, array $cfg): array
{
    $dt = $t->getTimestamp() - $prev['recorded_at']->getTimestamp();
    if ($dt <= 0) {
        return [true, 0.0];
    }

    $distM = haversine_m($prev['lat'], $prev['lng'], $lat, $lng);
    $impliedKmh = ($distM / $dt) * 3.6;
    $maxSpeedKmh = $cfg['max_speed_kmh'] ?? 110.0;

    return [$impliedKmh > $maxSpeedKmh, round($impliedKmh, 1)];
}

function smooth_point(?array $prev, float $lat, float $lng, int $gapSec, array $cfg): array
{
    $resetAfter = $cfg['smoothing_reset_s'] ?? 30;

    // First point or long gap: trust raw coordinate directly
    if ($prev === null || $gapSec > $resetAfter) {
        return [
            'lat'     => $lat,
            'lng'     => $lng,
            'heading' => $prev['heading'] ?? null,
        ];
    }

    // Exponential Moving Average (EMA) smoothing
    $alpha = (float)($cfg['smoothing_alpha'] ?? 0.55);
    $sLat = $alpha * $lat + (1.0 - $alpha) * $prev['lat'];
    $sLng = $alpha * $lng + (1.0 - $alpha) * $prev['lng'];

    // Calculate bearing/heading in degrees (0-360) if the bus moved at least 1m
    $heading = $prev['heading'] ?? null;
    if (haversine_m($prev['lat'], $prev['lng'], $sLat, $sLng) >= 1.0) {
        $phi1 = deg2rad($prev['lat']);
        $phi2 = deg2rad($sLat);
        $dLam = deg2rad($sLng - $prev['lng']);
        $y = sin($dLam) * cos($phi2);
        $x = cos($phi1) * sin($phi2) - sin($phi1) * cos($phi2) * cos($dLam);
        $heading = fmod(rad2deg(atan2($y, $x)) + 360.0, 360.0);
    }

    return [
        'lat'     => $sLat,
        'lng'     => $sLng,
        'heading' => $heading,
    ];
}