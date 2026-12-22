<?php
/** UTCompass | Subsystem 3 | Passenger Check-in page (passenger-facing). */
require_once __DIR__ . '/../config/db_s3.php';
require_once __DIR__ . '/../includes/pass_verification.php';

$csrf = pv_csrf_token();
$shuttles = [];
$error = null;
try {
    $shuttles = getS3Db()->query('SELECT id, plate_no, route_name FROM shuttles ORDER BY id')->fetchAll();
} catch (Throwable $ex) {
    error_log('UTCompass S3 checkin page DB: ' . $ex->getMessage());
    $error = 'Unable to load shuttles. Check that MySQL is running and database/s3_schema.sql was imported.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>UTCompass | Passenger Check-in</title>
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
      <a class="uc-tab is-active" href="checkin.php">Check-in</a>
      <a class="uc-tab" href="alerts.php">Alerts</a>
      <a class="uc-tab" href="history.php">History</a>
      <a class="uc-tab" href="admin_alerts.php">Manage alerts</a>
    </nav>
  </header>

  <main>
    <h1 class="uc-title">Passenger check-in</h1>
    <p class="uc-sub">Enter your pass code before boarding the shuttle.</p>

    <?php if ($error): ?><div class="uc-msg uc-msg--danger" style="margin-bottom:16px"><?= pv_e($error) ?></div><?php endif; ?>

    <div class="uc-grid">
    <form id="checkinForm" class="uc-card" novalidate>
      <input type="hidden" id="csrf" value="<?= pv_e($csrf) ?>">
      <div class="uc-field">
        <label for="shuttle" class="uc-label">Shuttle</label>
        <select id="shuttle" class="uc-select" required>
          <option value="">Select a shuttle</option>
          <?php foreach ($shuttles as $s): ?>
            <option value="<?= (int)$s['id'] ?>"><?= pv_e($s['plate_no']) ?> &ndash; <?= pv_e($s['route_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="uc-field">
        <label for="passCode" class="uc-label">Pass code</label>
        <input id="passCode" class="uc-input uc-input--code" maxlength="30" autocomplete="off" placeholder="e.g. UTC-1001" required>
        <div class="uc-help">Letters, numbers and dashes only.</div>
      </div>
      <div class="uc-actions">
        <button type="button" id="verifyBtn" class="uc-btn uc-btn--ghost">Verify only</button>
        <button type="submit" id="checkinBtn" class="uc-btn uc-btn--primary">Check in</button>
      </div>
    </form>

    <section class="uc-card uc-panel" aria-label="Result">
      <h2 class="uc-panel-title">Result</h2>
      <div id="result" class="uc-result" role="status" aria-live="polite"><p class="uc-empty-note">Verify a pass or check in to see the result here.</p></div>
    </section>
    </div>
    <a class="uc-link" href="history.php">Admin: check-in history</a>
  </main>
</div>
<script src="../assets/script/checkin.js"></script>
</body>
</html>
