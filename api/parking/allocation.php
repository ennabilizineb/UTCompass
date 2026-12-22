<?php
// Shared by the parking dashboard, JSON endpoint and booking page.
date_default_timezone_set('Asia/Kuala_Lumpur');

function parkingDate(string $value): string {
    $format = 'Y-m-d\TH:i';
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
    if (!$date || $date->format($format) !== $value) {
        throw new DomainException('Enter a valid date and time.');
    }
    return $date->format('Y-m-d H:i:s');
}

function parkingPeriod(string $from, string $to): array {
    $start = parkingDate($from);
    $end = parkingDate($to);
    if ($start < date('Y-m-d H:i:00')) {
        throw new DomainException('Choose the current minute or a future start time.');
    }
    if ($end <= $start) {
        throw new DomainException('End time must be later than start time.');
    }
    return [$start, $end];
}

// A manual dashboard hold stays in place until explicitly released.
// Timed holds are derived from the booking interval and expire on the next read.
function parkingInventory(PDO $pdo, string $start, string $end): array {
    $sql = "SELECT s.space_id, s.space_code, s.lot_id, l.lot_name,
        CASE WHEN s.status <> 'Available' THEN s.status
             WHEN EXISTS (SELECT 1 FROM parking_reservations r
                  WHERE r.space_id=s.space_id AND r.reservation_status='Confirmed'
                  AND r.start_time < ? AND r.end_time > ?) THEN 'Reserved'
             ELSE 'Available' END AS status
        FROM parking_spaces s JOIN parking_lots l ON l.lot_id=s.lot_id
        ORDER BY l.lot_name, s.space_code";
    $query = $pdo->prepare($sql);
    $query->execute([$end, $start]);
    return $query->fetchAll();
}

function parkingHasBookingsTable(PDO $pdo): bool {
    return (bool)$pdo->query("SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='parking_reservations'")->fetchColumn();
}

function parkingOverview(PDO $pdo): array {
    $now = time();
    $spaces = !parkingHasBookingsTable($pdo)
        ? $pdo->query('SELECT s.*, l.lot_name FROM parking_spaces s JOIN parking_lots l ON l.lot_id=s.lot_id ORDER BY l.lot_name, s.space_code')->fetchAll()
        : parkingInventory($pdo, date('Y-m-d H:i:s', $now), date('Y-m-d H:i:s', $now+1));
    $lots = [];
    foreach ($pdo->query('SELECT lot_id, lot_name, location, total_capacity FROM parking_lots ORDER BY lot_name') as $lot) {
        $lots[$lot['lot_id']] = $lot + ['recorded_spaces'=>0, 'available_spaces'=>0,
            'reserved_spaces'=>0, 'occupied_spaces'=>0];
    }
    foreach ($spaces as $space) {
        $id = $space['lot_id'];
        $lots[$id]['recorded_spaces']++;
        $lots[$id][strtolower($space['status']).'_spaces']++;
    }
    return [array_values($lots), $spaces];
}

function reserveParking(PDO $pdo, int $lot, int $id, string $name, string $plate, string $from, string $to): int {
    if ($lot < 1 || $id < 1 || !preg_match('/^.{1,100}$/uD', $name)
        || !preg_match('/^[A-Z0-9][A-Z0-9 -]{0,29}$/D', $plate)) {
        throw new DomainException('Select a space, enter your name and use letters, numbers, spaces or hyphens for the plate.');
    }
    $pdo->beginTransaction();
    try {
        // Serialize competing requests on the same space, including when it has no bookings.
        $lock = $pdo->prepare('SELECT status FROM parking_spaces WHERE space_id=? AND lot_id=? FOR UPDATE');
        $lock->execute([$id, $lot]);
        if ($lock->fetchColumn() !== 'Available') {
            throw new DomainException('This space is unavailable. Search again.');
        }
        [$start, $end] = parkingPeriod($from, $to);
        $check = $pdo->prepare("SELECT reservation_id FROM parking_reservations
            WHERE space_id=? AND reservation_status='Confirmed'
            AND start_time < ? AND end_time > ? LIMIT 1 FOR UPDATE");
        $check->execute([$id, $end, $start]);
        if ($check->fetchColumn()) {
            throw new DomainException('This space is already booked for that time. Choose another space or time.');
        }
        $save = $pdo->prepare("INSERT INTO parking_reservations
            (space_id, student_name, vehicle_number, start_time, end_time, reservation_status)
            VALUES (?, ?, ?, ?, ?, 'Confirmed')");
        $save->execute([$id, $name, $plate, $start, $end]);
        $number = (int)$pdo->lastInsertId();
        $pdo->commit();
        return $number;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
