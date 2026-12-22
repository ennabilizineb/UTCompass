<?php
/** UTCompass | Subsystem 3 | Service alerts board (passenger-facing). Server-rendered, filters by GET. */
require_once __DIR__ . '/../config/db_s3.php';
require_once __DIR__ . '/../includes/service_alerts.php';

$filters = [
    'status'     => (string)($_GET['status'] ?? 'active'),
    'shuttle_id' => (string)($_GET['shuttle_id'] ?? ''),
    'alert_type' => (string)($_GET['alert_type'] ?? ''),
];
$shuttles = $rows = [];
$summary = ['active' => 0, 'critical' => 0, 'warning' => 0, 'info' => 0];
$error = null;
try {
    $pdo = getS3Db();
    $shuttles = $pdo->query('SELECT id, plate_no, route_name FROM shuttles ORDER BY id')->fetchAll();
    $data = sa_list($pdo, $filters);
    $rows = $data['rows'];
    $summary = $data['summary'];
} catch (InvalidArgumentException $ex) {
    $error = $ex->getMessage();
} catch (Throwable $ex) {
    error_log('UTCompass S3 alerts page DB: ' . $ex->getMessage());
    $error = 'Unable to load alerts. Check that MySQL is running and database/s3_alerts_schema.sql was imported.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="refresh" content="60">
  <title>UTCompass | Service Alerts</title>
  <link rel="stylesheet" href="../assets/style/utcompass-s3.css">
</head>
<body>
<div class="uc-shell">
  <header class="uc-topbar">
    <a class="uc-brand" href="checkin.php">
      <img src="../assets/img/logo.png" alt="UTCompass" onerror="this.style.display='none';this.nextElementSibling.style.display='grid'">
      <span class="uc-mark" aria-hidden="true">U</span><span>UTCompass</span>
    </a>
    <nav class="uc-tabs" aria-label="Pages">
      <a class="uc-tab" href="checkin.php">Check-in</a>
      <a class="uc-tab is-active" href="alerts.php">Alerts</a>
      <a class="uc-tab" href="history.php">History</a>
      <a class="uc-tab" href="admin_alerts.php">Manage alerts</a>
    </nav>
  </header>

  <main>
    <h1 class="uc-title">Service alerts</h1>
    <p class="uc-sub">Delays, disruptions and route changes on the campus shuttles. This page refreshes every minute.</p>

    <form method="get" class="uc-filters uc-filters--3">
      <div class="uc-field">
        <label for="shuttle_id" class="uc-label">Shuttle</label>
        <select id="shuttle_id" name="shuttle_id" class="uc-select">
          <option value="">All shuttles</option>
          <?php foreach ($shuttles as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= $filters['shuttle_id'] === (string)$s['id'] ? 'selected' : '' ?>><?= pv_e($s['plate_no']) ?> &ndash; <?= pv_e($s['route_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="uc-field">
        <label for="alert_type" class="uc-label">Type</label>
        <select id="alert_type" name="alert_type" class="uc-select">
          <option value="">All types</option>
          <?php foreach (SA_TYPES as $t): ?>
            <option value="<?= pv_e($t) ?>" <?= $filters['alert_type'] === $t ? 'selected' : '' ?>><?= pv_e(sa_type_label($t)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="uc-field">
        <label for="status" class="uc-label">Show</label>
        <select id="status" name="status" class="uc-select">
          <option value="active"   <?= $filters['status'] === 'active'   ? 'selected' : '' ?>>Active alerts</option>
          <option value="resolved" <?= $filters['status'] === 'resolved' ? 'selected' : '' ?>>Resolved alerts</option>
          <option value="all"      <?= $filters['status'] === 'all'      ? 'selected' : '' ?>>All alerts</option>
        </select>
      </div>
      <div class="uc-actions">
        <button class="uc-btn uc-btn--primary">Apply</button>
        <a class="uc-btn uc-btn--ghost" href="alerts.php">Reset</a>
      </div>
    </form>

    <?php if ($error): ?><div class="uc-msg uc-msg--warning" style="margin-bottom:16px"><?= pv_e($error) ?></div><?php endif; ?>

    <div class="uc-stats">
      <div class="uc-stat"><strong><?= (int)$summary['active'] ?></strong><span>Active</span></div>
      <div class="uc-stat uc-stat--rejected"><strong><?= (int)$summary['critical'] ?></strong><span>Critical</span></div>
      <div class="uc-stat uc-stat--warning"><strong><?= (int)$summary['warning'] ?></strong><span>Warning</span></div>
    </div>

    <?php if (!$rows && !$error): ?>
      <div class="uc-card"><p class="uc-empty-note">No alerts to show. All shuttles are running normally.</p></div>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <article class="uc-alert uc-alert--<?= pv_e($r['severity']) ?><?= $r['status'] === 'resolved' ? ' uc-alert--resolved' : '' ?>">
        <div class="uc-alert-head">
          <h2><?= pv_e($r['title']) ?></h2>
          <span class="uc-pill uc-pill--<?= pv_e($r['severity']) ?>"><?= pv_e(ucfirst($r['severity'])) ?></span>
        </div>
        <p class="uc-alert-meta">
          <span class="uc-tag"><?= pv_e(sa_type_label($r['alert_type'])) ?></span>
          <span><?= pv_e(sa_target_label($r)) ?></span>
          <?php if ($r['delay_minutes'] !== null): ?><span>Delay: about <?= (int)$r['delay_minutes'] ?> min</span><?php endif; ?>
        </p>
        <p class="uc-alert-body"><?= pv_e($r['message']) ?></p>
        <p class="uc-alert-time">
          Posted <?= pv_e($r['created_at']) ?>
          <?php if ($r['status'] === 'resolved'): ?> &middot; Resolved <?= pv_e($r['resolved_at']) ?><?php endif; ?>
        </p>
      </article>
    <?php endforeach; ?>
  </main>
</div>
</body>
</html>
