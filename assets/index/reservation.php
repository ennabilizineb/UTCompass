<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../api/parking/allocation.php';
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$_SESSION['parking_mine'] ??= [];
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function field(array $data, string $key, string $fallback=''): string {
    return is_string($data[$key] ?? null) ? trim($data[$key]) : $fallback;
}
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$input = $post ? $_POST : $_GET;
$lot = (int)filter_var(field($input,'lot_id'), FILTER_VALIDATE_INT);
$from = field($input,'start_time',date('Y-m-d\TH:i',time()+600));
$to = field($input,'end_time',date('Y-m-d\TH:i',time()+4200));
$name = field($input,'student_name');
$plate = strtoupper(field($input,'vehicle_number'));
$error = '';
$message = $_SESSION['parking_notice'] ?? '';
unset($_SESSION['parking_notice']);
$results = $records = $lots = [];
$searched = false;
$now = date('Y-m-d H:i:s');
try {
    if (!parkingHasBookingsTable($pdo)) {
        throw new DomainException('Import database/parking_reservations.sql into the parking database first.');
    }
    $lots = $pdo->query('SELECT lot_id, lot_name FROM parking_lots ORDER BY lot_name')->fetchAll();
    if ($post) {
        if (!hash_equals($_SESSION['csrf_token'], field($_POST,'csrf_token'))) {
            http_response_code(403);
            exit('Invalid form token. Please refresh the reservation page.');
        }
        $action = field($_POST,'action');
        if ($action === 'cancel') {
            $id = (int)filter_var(field($_POST,'reservation_id'), FILTER_VALIDATE_INT);
            if (empty($_SESSION['parking_mine'][$id])) {
                throw new DomainException('Only bookings made in this session can be cancelled.');
            }
            $cancel = $pdo->prepare("UPDATE parking_reservations SET reservation_status='Cancelled'
                WHERE reservation_id=? AND reservation_status='Confirmed' AND end_time > ?");
            $cancel->execute([$id, $now]);
            if (!$cancel->rowCount()) throw new DomainException('This reservation has already ended or was cancelled.');
            $_SESSION['parking_notice'] = "Reservation #$id cancelled. The time slot has been released.";
            header('Location: reservation.php', true, 303);
            exit;
        }
        if ($action !== 'book' || !isset($_POST['start_time'], $_POST['end_time'])) {
            throw new DomainException('Search again and select a time period.');
        }
        $space = (int)filter_var(field($_POST,'space_id'), FILTER_VALIDATE_INT);
        $id = reserveParking($pdo, $lot, $space, $name, $plate, $from, $to);
        $_SESSION['parking_mine'][$id] = true;
        $_SESSION['parking_notice'] = "Reservation #$id confirmed. Check your booking below.";
        header('Location: reservation.php?' . http_build_query(['lot_id'=>$lot,'start_time'=>$from,'end_time'=>$to]), true, 303);
        exit;
    }
    if (isset($_GET['lot_id'])) {
        [$start, $end] = parkingPeriod($from, $to);
        if (!in_array($lot, array_map('intval',array_column($lots,'lot_id')), true)) {
            throw new DomainException('Select a valid parking lot.');
        }
        foreach (parkingInventory($pdo, $start, $end) as $row) {
            if ((int)$row['lot_id'] === $lot) $results[] = $row;
        }
        $searched = true;
    }
} catch (DomainException $ex) {
    $error = $ex->getMessage();
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    $error = 'Parking could not be updated. Check the database and try again.';
}
try {
    $ids = array_keys($_SESSION['parking_mine']);
    if ($ids) {
        $marks = implode(',', array_fill(0,count($ids),'?'));
        $history = $pdo->prepare("SELECT r.*, s.space_code, l.lot_name FROM parking_reservations r
            JOIN parking_spaces s ON s.space_id=r.space_id JOIN parking_lots l ON l.lot_id=s.lot_id
            WHERE r.reservation_id IN ($marks) ORDER BY r.reservation_id DESC");
        $history->execute($ids);
        $records = $history->fetchAll();
    }
} catch (PDOException $ex) {
    $error = 'Booking history could not be loaded.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Space Allocation | UTCompass</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../style/utcompass-theme.css" rel="stylesheet">
    <link href="../style/style.css" rel="stylesheet">
    <link rel="stylesheet" href="../style/allocation.css">
</head>
<body>

<header class="uc-nav">
    <div class="uc-nav__inner uc-shell">
        <a class="uc-brand" href="dashboard.php" aria-label="UTCompass home">
            <img class="uc-brand__logo" src="../img/utcompass-logo.webp" alt="" width="40" height="40">
            <span class="uc-brand__text">
                <span class="uc-brand__name">UTCompass</span>
                <span class="uc-brand__sub">Campus parking services</span>
            </span>
        </a>
        <nav aria-label="Subsystem 4 navigation">
            <a href="dashboard.php">Parking Overview</a>
            <a href="reservation.php" aria-current="page">Reservations</a>
            <a href="customer_support.php">Customer Support</a>
        </nav>
    </div>
</header>
<main class="uc-shell booking">
    <section class="uc-head">
        <p class="eyebrow">SUBSYSTEM 4 · SPACE ALLOCATION</p>
        <h1 class="page-title">Reserve a parking space</h1>
        <p>Choose a lot and time to see which spaces are free. All times are in Malaysia time (MYT).</p>
    </section>
    <?php if ($message): ?><div role="status" class="notice"><?= e($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div role="alert" class="notice problem"><?= e($error) ?></div><?php endif; ?>
    <section class="panel-card uc-panel">
        <h2 class="section-title">1. Find a space</h2>
        <form method="get" class="finder">
            <label>Parking lot
                <select name="lot_id" required>
                    <option value="">Choose a lot</option>
                    <?php foreach ($lots as $l): ?>
                    <option value="<?= (int)$l['lot_id'] ?>" <?= $lot===(int)$l['lot_id']?'selected':'' ?>><?= e($l['lot_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Start time<input type="datetime-local" name="start_time" value="<?= e($from) ?>" required></label>
            <label>End time<input type="datetime-local" name="end_time" value="<?= e($to) ?>" required></label>
            <button>Check availability</button>
        </form>
    </section>
    <?php if ($searched):
        $available = count(array_filter($results, fn($s) => $s['status']==='Available')); ?>
    <section class="panel-card uc-panel" id="matches">
        <h2 class="section-title">2. Select a space · <?= $available ?> of <?= count($results) ?> available</h2>
        <p><?= e(date('d M Y, H:i',strtotime($start))) ?> – <?= e(date('d M Y, H:i',strtotime($end))) ?> MYT</p>
        <form method="post" action="reservation.php">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="book">
            <input type="hidden" name="lot_id" value="<?= $lot ?>">
            <input type="hidden" name="start_time" value="<?= e($from) ?>">
            <input type="hidden" name="end_time" value="<?= e($to) ?>">
            <div class="bays">
            <?php foreach ($results as $s): $free = $s['status']==='Available'; ?>
                <label class="bay <?= $free?'free':'blocked' ?>">
                    <input type="radio" name="space_id" value="<?= (int)$s['space_id'] ?>" <?= $free?'required':'disabled' ?>>
                    <b><?= e($s['space_code']) ?></b><span><?= e($s['status']) ?></span>
                </label>
            <?php endforeach; ?>
            </div>
            <?php if ($available): ?>
            <div class="finder details">
                <label>Student or staff name<input name="student_name" autocomplete="name" maxlength="100" required></label>
                <label>Vehicle registration<input name="vehicle_number" placeholder="e.g. UTM 2026" maxlength="30" required></label>
                <button>Confirm reservation</button>
            </div>
            <?php else: ?><p>No available spaces. Try another period or parking lot.</p><?php endif; ?>
        </form>
    </section>
    <?php endif; ?>
    <section class="panel-card uc-panel">
        <h2 class="section-title">My reservations</h2>
        <p>This prototype shows bookings made in this browser session. Keep the session open to cancel them.</p>
        <?php if (!$records): ?><p>No reservations in this session.</p><?php endif; ?>
        <?php foreach ($records as $r):
            $state = $r['reservation_status']==='Cancelled'?'Cancelled':($r['end_time'] <= $now?'Expired':($r['start_time'] <= $now?'Active':'Confirmed')); ?>
        <article class="record">
            <div><strong>#<?= (int)$r['reservation_id'] ?> · <?= e($r['lot_name'].' / '.$r['space_code']) ?></strong>
            <br><?= e($r['student_name'].' · '.$r['vehicle_number']) ?></div>
            <div><?= e(date('d M Y, H:i',strtotime($r['start_time']))) ?><br>to <?= e(date('d M Y, H:i',strtotime($r['end_time']))) ?></div>
            <strong><?= e($state) ?></strong>
            <?php if (in_array($state,['Active','Confirmed'],true)): ?>
            <form action="reservation.php" method="post" onsubmit="return confirm('Cancel this reservation?')">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="reservation_id" value="<?= (int)$r['reservation_id'] ?>">
                <button class="cancel">Cancel</button>
            </form>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </section>
</main>
<script>
const search = document.querySelector('.finder');
search.addEventListener('input', () => {
    const results = document.getElementById('matches');
    if (results) results.hidden = true;
});
</script>
</body>
</html>
