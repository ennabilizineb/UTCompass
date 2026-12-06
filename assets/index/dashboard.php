<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$sql = "SELECT
            l.lot_id,
            l.lot_name,
            l.location,
            l.total_capacity,
            COUNT(s.space_id) AS recorded_spaces,
            COALESCE(SUM(s.status = 'Available'), 0) AS available_spaces,
            COALESCE(SUM(s.status = 'Occupied'), 0) AS occupied_spaces,
            COALESCE(SUM(s.status = 'Reserved'), 0) AS reserved_spaces
        FROM parking_lots l
        LEFT JOIN parking_spaces s ON s.lot_id = l.lot_id
        GROUP BY l.lot_id, l.lot_name, l.location, l.total_capacity
        ORDER BY l.lot_name";
$lots = $pdo->query($sql)->fetchAll();

$totals = ['capacity' => 0, 'available' => 0, 'occupied' => 0, 'reserved' => 0];
foreach ($lots as $lot) {
    $totals['capacity'] += (int) $lot['total_capacity'];
    $totals['available'] += (int) $lot['available_spaces'];
    $totals['occupied'] += (int) $lot['occupied_spaces'];
    $totals['reserved'] += (int) $lot['reserved_spaces'];
}
$totalRecorded = $totals['available'] + $totals['occupied'] + $totals['reserved'];
$occupancyRate = $totalRecorded > 0 ? round(($totals['occupied'] / $totalRecorded) * 100) : 0;
$notice = $_SESSION['flash_message'] ?? '';
$noticeType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Parking Monitor | UTCompass</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../style/utcompass-theme.css" rel="stylesheet">
    <link href="../style/style.css" rel="stylesheet">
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
            <a href="dashboard.php" aria-current="page">Parking Overview</a>
            <a href="reservation.php">Reservations</a>
            <a href="customer_support.php">Customer Support</a>
        </nav>
    </div>
</header>

<main class="uc-shell">
    <section class="uc-head uc-head--bar mb-4">
        <div class="uc-head__text">
            <p class="eyebrow mb-2">SUBSYSTEM 4 · PARKING LOT MONITORING</p>
            <h1 class="page-title">Campus parking overview</h1>
            <p>View recorded parking-space availability across the demonstration lots.</p>
        </div>
        <div class="uc-head__tools">
            <span class="updated-chip"><span class="status-dot"></span> Local demonstration data</span>
        </div>
    </section>

    <?php if ($notice !== ''): ?>
        <div class="alert alert-<?= e($noticeType) ?> alert-dismissible fade show" role="alert">
            <?= e($notice) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="demo-notice mb-4">
        <strong>Prototype notice:</strong> The figures shown are sample records stored in your local database. They are not connected to UTM sensors or a live parking system.
    </div>

    <section class="uc-stats mb-4" aria-label="Parking summary">
        <div class="uc-stat-col"><div class="metric-card uc-stat"><div class="metric-label uc-stat__label">Total capacity</div><div class="metric-value uc-stat__value"><?= $totals['capacity'] ?></div><div class="metric-foot">Configured spaces</div></div></div>
        <div class="uc-stat-col"><div class="metric-card metric-available uc-stat uc-stat--ok"><div class="metric-label uc-stat__label">Available</div><div class="metric-value uc-stat__value"><?= $totals['available'] ?></div><div class="metric-foot">Ready to use</div></div></div>
        <div class="uc-stat-col"><div class="metric-card metric-occupied uc-stat uc-stat--bad"><div class="metric-label uc-stat__label">Occupied</div><div class="metric-value uc-stat__value"><?= $totals['occupied'] ?></div><div class="metric-foot">Currently marked occupied</div></div></div>
        <div class="uc-stat-col"><div class="metric-card metric-reserved uc-stat uc-stat--warn"><div class="metric-label uc-stat__label">Reserved</div><div class="metric-value uc-stat__value"><?= $totals['reserved'] ?></div><div class="metric-foot">Marked reserved</div></div></div>
    </section>

    <section class="panel-card uc-panel mb-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3">
            <div><h2 class="section-title mb-1">Parking lots</h2><p class="text-secondary small mb-0">Availability is calculated from the individual space records.</p></div>
            <span class="small text-secondary align-self-sm-center"><?= count($lots) ?> lot(s) recorded</span>
        </div>
        <?php if (!$lots): ?>
            <div class="empty-state">No parking lots found. Import <code>database/parking_database.sql</code> or add records in phpMyAdmin.</div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($lots as $lot):
                    $recorded = (int) $lot['recorded_spaces'];
                    $available = (int) $lot['available_spaces'];
                    $occupied = (int) $lot['occupied_spaces'];
                    $reserved = (int) $lot['reserved_spaces'];
                    $percent = $recorded > 0 ? (int) round(($occupied / $recorded) * 100) : 0;
                ?>
                <div class="col-12 col-lg-6">
                    <article class="lot-card uc-panel h-100">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div><span class="lot-kicker">PARKING AREA</span><h3 class="lot-title"><?= e($lot['lot_name']) ?></h3><p class="lot-location mb-0"><?= e($lot['location']) ?></p></div>
                            <span class="occupancy-badge"><?= $percent ?>% occupied</span>
                        </div>
                        <div class="progress occupancy-progress my-3" role="progressbar" aria-label="Occupied spaces" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: <?= $percent ?>%"></div>
                        </div>
                        <div class="row g-2 lot-stats">
                            <div class="col-4"><div class="lot-stat"><span class="stat-number text-success"><?= $available ?></span><span>Available</span></div></div>
                            <div class="col-4"><div class="lot-stat"><span class="stat-number text-danger"><?= $occupied ?></span><span>Occupied</span></div></div>
                            <div class="col-4"><div class="lot-stat"><span class="stat-number text-warning"><?= $reserved ?></span><span>Reserved</span></div></div>
                        </div>
                        <div class="lot-capacity mt-3">Recorded spaces: <?= $recorded ?> / Configured capacity: <?= (int) $lot['total_capacity'] ?></div>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel-card uc-panel">
        <div class="mb-3"><h2 class="section-title mb-1">Update a space status</h2><p class="text-secondary small mb-0">Local prototype control for demonstrating occupancy updates.</p></div>
        <form action="../../api/parking/update_status.php" method="post" class="row g-3 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <div class="col-12 col-md-4">
                <label for="space_id" class="form-label">Parking space</label>
                <select class="form-select" id="space_id" name="space_id" required>
                    <option value="">Choose a space</option>
                    <?php
                    $spaces = $pdo->query("SELECT s.space_id, s.space_code, s.status, l.lot_name FROM parking_spaces s JOIN parking_lots l ON l.lot_id=s.lot_id ORDER BY l.lot_name, s.space_code")->fetchAll();
                    foreach ($spaces as $space): ?>
                        <option value="<?= (int) $space['space_id'] ?>"><?= e($space['lot_name'] . ' · ' . $space['space_code'] . ' (' . $space['status'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label for="status" class="form-label">New status</label>
                <select class="form-select" id="status" name="status" required>
                    <option value="Available">Available</option><option value="Occupied">Occupied</option><option value="Reserved">Reserved</option>
                </select>
            </div>
            <div class="col-12 col-md-4"><button class="btn btn-primary w-100" type="submit">Update space status</button></div>
        </form>
        <p class="small text-secondary mt-3 mb-0"><strong>Development note:</strong> This prototype update form has no user-login/role system. Use it only on your local machine; authentication and authorisation are required before any shared or production deployment.</p>
    </section>

    <footer class="app-footer text-center mt-4">UTCompass · SCSE2243 Application Development Project 1 · Parking Lot Monitoring prototype</footer>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../script/parking.js"></script>
</body>
</html>
