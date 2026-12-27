<?php
require_once __DIR__ . '/../../api/routes/module2_common.php';
function module2_h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function module2_header(string $title): void {
    $flash = $_SESSION['module2_flash'] ?? null;
    unset($_SESSION['module2_flash']);
    $currentPage= basename($_SERVER['SCRIPT_NAME']);
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>UTCompass | <?=module2_h($title)?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="../style/utcompass.css">
<link rel="stylesheet" href="../style/subsystem1.css">
</head>
<body class="bg-light">
<header class="uc-nav"><div class="uc-nav__inner uc-shell"><a class="uc-brand" href="admin.php"><img class="uc-brand__logo" src="../img/utcompass-logo.jpeg" alt="UTCompass Logo"><span class="uc-brand__text"><span class="uc-brand__name">UTCompass</span><span class="uc-brand__sub">Shuttle routes &amp; assignments</span></span></a><nav aria-label="Subsystem 1 navigation"><a href="admin.php">Routes</a><a href="stops.php">Stops</a><a href="vehicles.php" <?= $currentPage === 'vehicles.php' ? 'aria-current="page"' : '' ?>>Vehicles</a><a href="drivers.php" <?= $currentPage === 'drivers.php' ? 'aria-current="page"' : '' ?>>Drivers</a><a href="assignments.php" <?= $currentPage === 'assignments.php' ? 'aria-current="page"' : '' ?>>Assignments</a></nav></div></header>
<main class="uc-shell py-4"><section class="uc-head"><h1><?=module2_h($title)?></h1><p>Subsystem 1 · Shuttle management</p></section>
<?php if ($flash): ?><div class="alert <?=$flash['ok'] ? 'alert-success' : 'alert-danger'?>" role="alert"><?=module2_h($flash['message'])?></div><?php endif; ?>
<?php
}
function module2_footer(): void {
    echo '</main></body></html>';
}
function module2_csrf(): void {
    echo '<input type="hidden" name="csrf" value="' . module2_h($_SESSION['module2_csrf']) . '">';
}
