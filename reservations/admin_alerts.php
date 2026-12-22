<?php
/** UTCompass | Subsystem 3 | Manage service alerts (admin): post a new alert, resolve active ones. No login yet (Sprint 4). */
require_once __DIR__ . '/../config/db_s3.php';
require_once __DIR__ . '/../includes/service_alerts.php';

$csrf = pv_csrf_token();
$shuttles = $rows = [];
$summary = ['active' => 0, 'critical' => 0, 'warning' => 0, 'info' => 0];
$error = null;
try {
    $pdo = getS3Db();
    $shuttles = $pdo->query('SELECT id, plate_no, route_name FROM shuttles ORDER BY id')->fetchAll();
    $data = sa_list($pdo, ['status' => 'all', 'limit' => 100]);
    $rows = $data['rows'];
    $summary = $data['summary'];
} catch (Throwable $ex) {
    error_log('UTCompass S3 admin alerts page DB: ' . $ex->getMessage());
    $error = 'Unable to load alerts. Check that MySQL is running and database/s3_alerts_schema.sql was imported.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>UTCompass | Manage Alerts</title>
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
      <a class="uc-tab" href="alerts.php">Alerts</a>
      <a class="uc-tab" href="history.php">History</a>
      <a class="uc-tab is-active" href="admin_alerts.php">Manage alerts</a>
    </nav>
  </header>

  <main>
    <h1 class="uc-title">Manage alerts <span class="uc-badge-admin">Admin</span></h1>
    <p class="uc-sub">Post a delay, disruption or route change for passengers, and resolve it when the problem is over.</p>

    <?php if ($error): ?><div class="uc-msg uc-msg--danger" style="margin-bottom:16px"><?= pv_e($error) ?></div><?php endif; ?>

    <div class="uc-grid">
      <form id="alertForm" class="uc-card" novalidate>
        <input type="hidden" id="csrf" value="<?= pv_e($csrf) ?>">
        <div class="uc-field">
          <label for="alert_type" class="uc-label">Type</label>
          <select id="alert_type" name="alert_type" class="uc-select">
            <option value="">Select a type</option>
            <?php foreach (SA_TYPES as $t): ?><option value="<?= pv_e($t) ?>"><?= pv_e(sa_type_label($t)) ?></option><?php endforeach; ?>
          </select>
          <div class="uc-error" data-error-for="alert_type"></div>
        </div>
        <div class="uc-field">
          <label for="severity" class="uc-label">Severity</label>
          <select id="severity" name="severity" class="uc-select">
            <option value="">Select a severity</option>
            <option value="info">Info</option>
            <option value="warning">Warning</option>
            <option value="critical">Critical</option>
          </select>
          <div class="uc-error" data-error-for="severity"></div>
        </div>
        <div class="uc-field">
          <label for="shuttle_id" class="uc-label">Shuttle</label>
          <select id="shuttle_id" name="shuttle_id" class="uc-select">
            <option value="">All shuttles</option>
            <?php foreach ($shuttles as $s): ?>
              <option value="<?= (int)$s['id'] ?>"><?= pv_e($s['plate_no']) ?> &ndash; <?= pv_e($s['route_name']) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="uc-error" data-error-for="shuttle_id"></div>
        </div>
        <div class="uc-field" id="delayField" hidden>
          <label for="delay_minutes" class="uc-label">Delay (minutes)</label>
          <input id="delay_minutes" name="delay_minutes" type="number" min="1" max="180" class="uc-input" placeholder="e.g. 15">
          <div class="uc-error" data-error-for="delay_minutes"></div>
        </div>
        <div class="uc-field">
          <label for="title" class="uc-label">Title</label>
          <input id="title" name="title" class="uc-input" maxlength="120" autocomplete="off" placeholder="e.g. Route A running late">
          <div class="uc-error" data-error-for="title"></div>
        </div>
        <div class="uc-field">
          <label for="message" class="uc-label">Message</label>
          <textarea id="message" name="message" class="uc-input uc-textarea" maxlength="500" placeholder="What should passengers know?"></textarea>
          <div class="uc-error" data-error-for="message"></div>
        </div>
        <div class="uc-actions">
          <button type="submit" id="postBtn" class="uc-btn uc-btn--primary">Post alert</button>
        </div>
      </form>

      <section class="uc-card uc-panel" aria-label="Result">
        <h2 class="uc-panel-title">Result</h2>
        <div id="result" class="uc-result" role="status" aria-live="polite"><p class="uc-empty-note">Post an alert or resolve one to see the result here.</p></div>
        <div class="uc-stats uc-stats--mini">
          <div class="uc-stat"><strong><?= (int)$summary['active'] ?></strong><span>Active</span></div>
          <div class="uc-stat uc-stat--rejected"><strong><?= (int)$summary['critical'] ?></strong><span>Critical</span></div>
          <div class="uc-stat uc-stat--warning"><strong><?= (int)$summary['warning'] ?></strong><span>Warning</span></div>
        </div>
      </section>
    </div>

    <h2 class="uc-section-title">All alerts</h2>
    <div class="uc-table-wrap">
      <table class="uc-table">
        <thead><tr><th>Posted</th><th>Type</th><th>Severity</th><th>Shuttle</th><th>Title</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="7" class="uc-empty">No alerts yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= pv_e($r['created_at']) ?></td>
            <td><?= pv_e(sa_type_label($r['alert_type'])) ?></td>
            <td><span class="uc-pill uc-pill--<?= pv_e($r['severity']) ?>"><?= pv_e(ucfirst($r['severity'])) ?></span></td>
            <td><?= $r['shuttle_id'] === null ? 'All shuttles' : pv_e($r['plate_no']) ?></td>
            <td class="uc-cell-wrap"><?= pv_e($r['title']) ?></td>
            <td><span class="uc-pill uc-pill--<?= $r['status'] === 'active' ? 'active' : 'resolved' ?>"><?= pv_e($r['status']) ?></span></td>
            <td><?php if ($r['status'] === 'active'): ?><button type="button" class="uc-btn uc-btn--ghost uc-btn--inline uc-btn--small js-resolve" data-id="<?= (int)$r['id'] ?>">Resolve</button><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <a class="uc-link" href="alerts.php">View the passenger alert board</a>
  </main>
</div>
<script src="../assets/script/admin_alerts.js"></script>
</body>
</html>
