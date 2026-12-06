<?php
require_once __DIR__ . '/../../config/db.php';
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (empty($_SESSION['csrf_route'])) { $_SESSION['csrf_route'] = bin2hex(random_bytes(32)); }
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function bounce(string $status): void {
    header('Location: admin.php?status=' . rawurlencode($status));
    exit;
}
$error = null;
$routes = [];
$editing = null;
try {
    $db = getDb();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf_route'], (string)($_POST['csrf'] ?? ''))) {
            http_response_code(403);
            throw new RuntimeException('Invalid session token. Refresh the page and try again.');
        }
        $action = (string)($_POST['action'] ?? '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($action === 'create' || $action === 'update') {
            $name = trim((string)($_POST['route_name'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            if ($name === '' || mb_strlen($name) > 100 || mb_strlen($description) > 255) {
                throw new RuntimeException('Route name is required (max 100 characters); description max 255.');
            }
            if ($action === 'create') {
                $stmt = $db->prepare('INSERT INTO routes (route_name, description) VALUES (?, ?)');
                $stmt->execute([$name, $description !== '' ? $description : null]);
                bounce('created');
            }
            if (!$id || $id < 1) { throw new RuntimeException('Invalid route ID.'); }
            $stmt = $db->prepare('UPDATE routes SET route_name = ?, description = ? WHERE id = ?');
            $stmt->execute([$name, $description !== '' ? $description : null, $id]);
            bounce('updated');
        } elseif ($action === 'delete') {
            if (!$id || $id < 1) { throw new RuntimeException('Invalid route ID.'); }
            $stmt = $db->prepare('DELETE FROM routes WHERE id = ?');
            $stmt->execute([$id]);
            bounce('deleted');
        } else { throw new RuntimeException('Unknown action.'); }
    }
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($editId && $editId > 0) {
        $stmt = $db->prepare('SELECT id, route_name, description FROM routes WHERE id = ?');
        $stmt->execute([$editId]);
        $editing = $stmt->fetch();
        if (!$editing) { $error = 'Route not found.'; }
    }
    $routes = $db->query('SELECT id, route_name, description FROM routes ORDER BY id')->fetchAll();
} catch (PDOException $e) {
    error_log('UTCompass admin database error: ' . $e->getMessage());
    $error = $e->getCode() === '23000' ? 'Route name must be unique.' : 'Unable to complete this action.';
} catch (RuntimeException $e) { $error = $e->getMessage(); }
$messages = ['created'=>'Route created successfully.', 'updated'=>'Route updated successfully.', 'deleted'=>'Route deleted successfully.'];
$status = (string)($_GET['status'] ?? '');
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>UTCompass | Route Management</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="../style/utcompass.css"></head>
<body class="bg-light">
    <header class="uc-nav">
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
                <a href="routes.php">Routes</a>
                <a href="admin.php"aria-current="page">Manage Routes</a>
                <a href="stops.php">Manage Stops</a>
            </nav>
        </div>
    </header>
<main class="uc-shell py-4">
<section class="uc-head">
  <h1>Route Management</h1>
  <p>Create, update, and manage campus shuttle routes.</p>
</section>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?=h($error)?></div><?php endif; ?>
<?php if (isset($messages[$status])): ?><div class="alert alert-success" role="status"><?=h($messages[$status])?></div><?php endif; ?>
<div class="row g-4"><div class="col-md-5"><section class="card shadow-sm uc-panel"><div class="card-header fw-semibold"><?= $editing ? 'Edit route #'.(int)$editing['id'] : 'Add route' ?></div><div class="card-body">
<form method="post" action="admin.php">
<input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_route'])?>">
<input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
<?php if ($editing): ?><input type="hidden" name="id" value="<?=(int)$editing['id']?>"><?php endif; ?>
<div class="mb-3"><label class="form-label" for="route_name">Route name</label><input required maxlength="100" class="form-control" id="route_name" name="route_name" value="<?=h($editing['route_name'] ?? '')?>" placeholder="Enter route name"></div>
<div class="mb-3"><label class="form-label" for="description">Description</label><textarea maxlength="255" class="form-control" id="description" name="description" rows="3"><?=h($editing['description'] ?? '')?></textarea></div>
<button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add route' ?></button>
<?php if ($editing): ?><a href="admin.php" class="btn btn-outline-secondary">Cancel</a><?php endif; ?>
</form></div></section></div>
<div class="col-md-7"><section class="card shadow-sm uc-panel"><div class="card-header fw-semibold">Existing routes</div><div class="table-responsive"><table class="table align-middle mb-0 uc-table"><thead><tr><th>ID</th><th>Route</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($routes as $route): ?><tr><td><?= (int)$route['id'] ?></td><td><?=h($route['route_name'])?><div class="small text-secondary"><?=h($route['description'] ?? '')?></div></td><td><div class="d-flex gap-1 flex-wrap"><a class="btn btn-sm btn-outline-primary" href="admin.php?edit=<?=(int)$route['id']?>">Edit</a><a class="btn btn-sm btn-outline-secondary" href="routes.php?id=<?=(int)$route['id']?>">View</a>
<form method="post" action="admin.php" onsubmit="return confirm('Delete this route and its assigned stops?');"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_route'])?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$route['id']?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form></div></td></tr><?php endforeach; ?>
<?php if (!$routes): ?><tr><td colspan="3" class="text-secondary">No routes yet.</td></tr><?php endif; ?>
</tbody></table></div></section></div></div>
</main></body></html>
