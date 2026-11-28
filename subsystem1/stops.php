<?php
require_once __DIR__ . '/config/db.php';
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (empty($_SESSION['csrf_stops'])) { $_SESSION['csrf_stops'] = bin2hex(random_bytes(32)); }
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$routes = $allStops = $assigned = [];
$error = null;
$routeId = filter_input(INPUT_GET, 'route_id', FILTER_VALIDATE_INT) ?: 0;
try {
    $db = getDb();
    $routes = $db->query('SELECT id,route_name FROM routes ORDER BY route_name')->fetchAll();
    $allStops = $db->query('SELECT id,stop_name FROM bus_stops ORDER BY stop_name')->fetchAll();
    if ($routeId) {
        $q = $db->prepare('SELECT bs.id,bs.stop_name,rs.stop_order FROM route_stops rs JOIN bus_stops bs ON bs.id=rs.stop_id WHERE rs.route_id=? ORDER BY rs.stop_order');
        $q->execute([$routeId]);
        $assigned = $q->fetchAll();
    }
} catch (PDOException $ex) {
    error_log('UTCompass stop page DB: '.$ex->getMessage());
    $error = 'Unable to load bus stops.';
}
$messages = ['saved'=>'Changes saved successfully.','deleted'=>'Bus stop deleted.', 'in_use'=>'Remove this stop from its routes before deleting it.', 'duplicate'=>'That stop name or route assignment already exists.', 'invalid'=>'Please check the entered information.', 'error'=>'Unable to complete the action.'];
$selected = (string)($_GET['status'] ?? '');
$assignedIds = array_map(static fn($s) => (int)$s['id'], $assigned);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>UTCompass | Bus Stop Management</title><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"></head>
<body class="bg-light"><main class="container py-5" style="max-width:1080px">
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4"><div><h1 class="h3 mb-1">UTCompass · Bus Stop Management</h1><p class="text-secondary mb-0">Manage bus stops and route sequences</p></div><div class="d-flex gap-2"><a class="btn btn-outline-primary" href="admin.php">Manage routes</a><a class="btn btn-outline-secondary" href="routes.php">View routes</a></div></div>
<?php if ($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<?php if (isset($messages[$selected])): ?><div class="alert <?=in_array($selected, ['saved','deleted'], true)?'alert-success':'alert-warning'?>" role="alert"><?=e($messages[$selected])?></div><?php endif; ?>
<div class="row g-4"><section class="col-lg-5"><div class="card shadow-sm mb-4"><div class="card-header fw-semibold">Add bus stop</div><div class="card-body"><form action="api/stops.php" method="post"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf_stops'])?>"><input type="hidden" name="action" value="create_stop"><input type="hidden" name="route_id" value="<?= $routeId ?>"><label for="new_stop" class="form-label">Stop name</label><div class="input-group"><input id="new_stop" class="form-control" name="stop_name" maxlength="100" required placeholder="Enter stop name"><button class="btn btn-primary">Add</button></div></form></div></div>
<div class="card shadow-sm"><div class="card-header fw-semibold">All bus stops</div><div class="card-body">
<?php if (!$allStops): ?><p class="text-secondary mb-0">No bus stops available.</p><?php endif; ?>
<?php foreach ($allStops as $stop): ?><div class="border-bottom py-2"><form action="api/stops.php" method="post" class="d-flex gap-2 mb-2"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf_stops'])?>"><input type="hidden" name="action" value="rename_stop"><input type="hidden" name="stop_id" value="<?=(int)$stop['id']?>"><input type="hidden" name="route_id" value="<?= $routeId ?>"><input class="form-control form-control-sm" name="stop_name" value="<?=e($stop['stop_name'])?>" maxlength="100" required aria-label="Stop name"><button class="btn btn-sm btn-outline-primary">Save</button></form><form action="api/stops.php" method="post" onsubmit="return confirm('Delete this bus stop?');"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf_stops'])?>"><input type="hidden" name="action" value="delete_stop"><input type="hidden" name="stop_id" value="<?=(int)$stop['id']?>"><input type="hidden" name="route_id" value="<?= $routeId ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></div><?php endforeach; ?>
</div></div></section>
<section class="col-lg-7"><div class="card shadow-sm"><div class="card-header fw-semibold">Route bus stops</div><div class="card-body">
<form method="get" action="stops.php" class="mb-3"><label class="form-label" for="route_id">Select route</label><select class="form-select" name="route_id" id="route_id" onchange="this.form.submit()"><option value="">Select a route</option><?php foreach ($routes as $route): ?><option value="<?=(int)$route['id']?>" <?= $routeId===(int)$route['id']?'selected':'' ?>><?=e($route['route_name'])?></option><?php endforeach; ?></select></form>
<?php if ($routeId): ?>
<form action="api/stops.php" method="post" class="mb-4"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf_stops'])?>"><input type="hidden" name="action" value="assign_stop"><input type="hidden" name="route_id" value="<?=$routeId?>"><label for="assign_stop" class="form-label">Add existing stop to route</label><div class="input-group"><select id="assign_stop" name="stop_id" class="form-select" required><option value="">Choose a stop</option><?php foreach ($allStops as $stop): if (in_array((int)$stop['id'], $assignedIds, true)) continue; ?><option value="<?=(int)$stop['id']?>"><?=e($stop['stop_name'])?></option><?php endforeach; ?></select><button class="btn btn-primary">Assign</button></div></form>
<ol class="list-group list-group-numbered"><?php foreach ($assigned as $index => $stop): ?><li class="list-group-item"><div class="d-flex align-items-center justify-content-between gap-2"><span class="me-auto"><?=e($stop['stop_name'])?></span><div class="d-flex gap-1">
<?php foreach (['move_up'=>'↑','move_down'=>'↓','remove_stop'=>'Remove'] as $action=>$label): ?><form action="api/stops.php" method="post" <?= $action==='remove_stop'?'onsubmit="return confirm(\'Remove this stop from the route?\');"':'' ?>><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf_stops'])?>"><input type="hidden" name="action" value="<?=e($action)?>"><input type="hidden" name="route_id" value="<?=$routeId?>"><input type="hidden" name="stop_id" value="<?=(int)$stop['id']?>"><button type="submit" class="btn btn-sm <?= $action==='remove_stop'?'btn-outline-danger':'btn-outline-secondary' ?>" aria-label="<?=e($action==='move_up'?'Move up':($action==='move_down'?'Move down':'Remove from route'))?>" <?= ($action==='move_up' && $index===0)||($action==='move_down' && $index===count($assigned)-1)?'disabled':'' ?>><?=e($label)?></button></form><?php endforeach; ?>
</div></div></li><?php endforeach; ?><?php if (!$assigned): ?><li class="list-group-item text-secondary">No stops assigned to this route.</li><?php endif; ?></ol>
<?php endif; ?></div></div></section></div>
</main></body></html>
