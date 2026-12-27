<?php
/** UTCompass | Subsystem 3 | Check-in History (admin). Server-rendered, filters by GET. No login yet (Sprint 4). */
require_once __DIR__ . '/../config/db_s3.php';
require_once __DIR__ . '/../includes/pass_verification.php';

$filters = [
    'result'     => (string)($_GET['result'] ?? ''),
    'shuttle_id' => (string)($_GET['shuttle_id'] ?? ''),
    'date'       => (string)($_GET['date'] ?? ''),
];
$shuttles = $rows = [];
$summary = ['total' => 0, 'success' => 0, 'rejected' => 0];
$error = null;
try {
    $pdo = getS3Db();
    $shuttles = $pdo->query('SELECT id, plate_no FROM shuttles ORDER BY id')->fetchAll();
    $data = pv_history($pdo, $filters);
    $rows = $data['rows'];
    $summary = $data['summary'];
} catch (InvalidArgumentException $ex) {
    $error = $ex->getMessage();
} catch (Throwable $ex) {
    error_log('UTCompass S3 history page DB: ' . $ex->getMessage());
    $error = 'Unable to load the check-in history.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>UTCompass | Check-in History</title>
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
      <a class="uc-tab is-active" href="history.php">History</a>
      <a class="uc-tab" href="admin_alerts.php">Manage alerts</a>
    </nav>
  </header>

  <main>
    <h1 class="uc-title">Check-in history <span class="uc-badge-admin">Admin</span></h1>
    <p class="uc-sub">Every check-in attempt, newest first.</p>

    <form method="get" class="uc-filters">
      <div class="uc-field">
        <label for="result" class="uc-label">Result</label>
        <select id="result" name="result" class="uc-select">
          <option value="">All</option>
          <option value="success"  <?= $filters['result'] === 'success'  ? 'selected' : '' ?>>Success</option>
          <option value="rejected" <?= $filters['result'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
      </div>
      <div class="uc-field">
        <label for="shuttle_id" class="uc-label">Shuttle</label>
        <select id="shuttle_id" name="shuttle_id" class="uc-select">
          <option value="">All</option>
          <?php foreach ($shuttles as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= $filters['shuttle_id'] === (string)$s['id'] ? 'selected' : '' ?>><?= pv_e($s['plate_no']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="uc-field">
        <label for="date" class="uc-label">Date</label>
        <input id="date" name="date" type="date" class="uc-input" value="<?= pv_e($filters['date']) ?>">
      </div>
      <div class="uc-actions">
        <button class="uc-btn uc-btn--primary">Apply</button>
        <a class="uc-btn uc-btn--ghost" href="history.php">Reset</a>
      </div>
    </form>

    <?php if ($error): ?><div class="uc-msg uc-msg--warning" style="margin-bottom:16px"><?= pv_e($error) ?></div><?php endif; ?>

    <div class="uc-stats">
      <div class="uc-stat"><strong><?= (int)$summary['total'] ?></strong><span>Total</span></div>
      <div class="uc-stat uc-stat--success"><strong><?= (int)$summary['success'] ?></strong><span>Success</span></div>
      <div class="uc-stat uc-stat--rejected"><strong><?= (int)$summary['rejected'] ?></strong><span>Rejected</span></div>
    </div>

    <div class="uc-table-wrap">
      <table class="uc-table">
        <thead><tr><th>Time</th><th>Passenger</th><th>Pass code</th><th>Shuttle</th><th>Result</th><th>Reason</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="6" class="uc-empty">No check-ins found.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= pv_e($r['checkin_time']) ?></td>
            <td><?= $r['full_name'] ? pv_e($r['full_name']) . ' (' . pv_e($r['matric_no']) . ')' : '-' ?></td>
            <td><?= pv_e($r['pass_code_entered']) ?></td>
            <td><?= pv_e($r['plate_no']) ?></td>
            <td><span class="uc-pill uc-pill--<?= $r['result'] === 'success' ? 'success' : 'rejected' ?>"><?= pv_e($r['result']) ?></span></td>
            <td><?= pv_e($r['reason']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
</body>
</html>
