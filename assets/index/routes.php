<?php
require_once __DIR__ . '/../../config/db.php';
$routes = [];
$selectedRoute = null;
$stops = [];
$error = null;
$selectedId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
try {
    $db = getDb();
    $routes = $db->query('SELECT id, route_name FROM routes ORDER BY id')->fetchAll();
    if (isset($_GET['id'])) {
        if ($selectedId === false || $selectedId === null || $selectedId < 1) {
            $error = 'Invalid route ID.';
        } else {
            $stmt = $db->prepare('SELECT id, route_name, description FROM routes WHERE id = ?');
            $stmt->execute([$selectedId]);
            $selectedRoute = $stmt->fetch() ?: null;
            if ($selectedRoute) {
                $stmt = $db->prepare('SELECT bs.stop_name FROM route_stops rs JOIN bus_stops bs ON bs.id = rs.stop_id WHERE rs.route_id = ? ORDER BY rs.stop_order');
                $stmt->execute([$selectedId]);
                $stops = $stmt->fetchAll();
            } else { $error = 'Route not found.'; }
        }
    }
} catch (PDOException $e) {
    error_log('UTCompass route page DB error: ' . $e->getMessage());
    $error = 'Unable to load routes. Please try again later.';
}
function esc(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>UTCompass | Shuttle Routes</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="../style/utcompass.css"></head>
<body class="bg-light"><header class="uc-nav">
  <div class="uc-nav__inner uc-shell">
    <a class="uc-brand" href="routes.php">
      <span class="uc-brand__logo uc-brand__fallback" aria-hidden="true"><img src="../img/utcompass-logo.jpeg"
     class="uc-brand__logo"alt="UTCompass Logo"></span>
      <span class="uc-brand__text">
        <span class="uc-brand__name">UTCompass</span>
        <span class="uc-brand__sub">Shuttle Route Management</span>
      </span>
    </a>

    <nav aria-label="Subsystem 1 navigation">
      <a href="routes.php" aria-current="page">Routes</a>
      <a href="admin.php">Manage Routes</a>
      <a href="stops.php">Manage Stops</a>
    </nav>
  </div>
</header>
<main class="uc-shell py-4">
<section class="uc-head">
  <h1>Shuttle Routes &amp; Stops</h1>
  <p>Select a route to view its ordered bus stops.</p>
</section>
<?php if ($error): ?><div class="alert alert-warning" role="alert"><?= esc($error) ?></div><?php endif; ?>
<div class="row g-4">
<section class="col-md-5"><div class="card shadow-sm uc-panel h-100"><div class="card-header fw-semibold">Available Routes</div>
<div class="list-group list-group-flush">
<?php foreach ($routes as $route): ?>
<a href="?id=<?= (int)$route['id'] ?>" class="list-group-item list-group-item-action <?= $selectedId === (int)$route['id'] ? 'active' : '' ?>"><?= esc($route['route_name']) ?></a>
<?php endforeach; ?>
<?php if (!$routes): ?><div class="list-group-item text-secondary">No routes available.</div><?php endif; ?>
</div></div></section>
<section class="col-md-7"><div class="card shadow-sm uc-panel h-100"><div class="card-header fw-semibold">Route Details</div><div class="card-body">
<?php if ($selectedRoute): ?>
<h2 class="h5"><?= esc($selectedRoute['route_name']) ?></h2>
<?php if ($selectedRoute['description']): ?><p class="text-secondary"><?= esc($selectedRoute['description']) ?></p><?php endif; ?>
<h3 class="h6 mt-4">Bus Stops (in travel order)</h3>
<ol class="list-group list-group-numbered">
<?php foreach ($stops as $stop): ?><li class="list-group-item"><?= esc($stop['stop_name']) ?></li><?php endforeach; ?>
<?php if (!$stops): ?><li class="list-group-item text-secondary">No stops assigned.</li><?php endif; ?>
</ol>
<?php else: ?><p class="text-secondary mb-0">Select a route to view its details.</p><?php endif; ?>
</div></div></section></div>
</main></body></html>
