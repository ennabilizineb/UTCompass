<?php
require_once __DIR__ . '/module2_layout.php';
$routes = $vehicles = $drivers = $assignments = [];
$error = null;
try {
    $db=module2_db();
    $routes=$db->query('SELECT id,route_name FROM routes ORDER BY route_name')->fetchAll(PDO::FETCH_ASSOC);
    $vehicles=$db->query("SELECT id,plate_number FROM vehicles WHERE status='available' AND id NOT IN (SELECT vehicle_id FROM route_assignments) ORDER BY plate_number")->fetchAll(PDO::FETCH_ASSOC);
    $drivers=$db->query("SELECT id,driver_name FROM drivers WHERE status='available' AND id NOT IN (SELECT driver_id FROM route_assignments) ORDER BY driver_name")->fetchAll(PDO::FETCH_ASSOC);
    $assignments=$db->query('SELECT a.id,r.route_name,v.plate_number,d.driver_name FROM route_assignments a JOIN routes r ON r.id=a.route_id JOIN vehicles v ON v.id=a.vehicle_id JOIN drivers d ON d.id=a.driver_id ORDER BY a.id DESC')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error='Unable to load assignments. Run the database migrations first.';
}
module2_header('Vehicle & Driver Route Assignment');
?>
<?php if ($error): ?><div class="alert alert-danger"><?=module2_h($error)?></div><?php endif; ?>
<div class="row g-4"><div class="col-lg-5"><section class="card shadow-sm uc-panel"><div class="card-header fw-semibold">Assign to a route</div><div class="card-body"><form method="post" action="../../api/routes/assignments.php">
<?php module2_csrf(); ?><input type="hidden" name="action" value="assign">
<div class="mb-3"><label class="form-label" for="route_id">Route</label><select name="route_id" id="route_id" class="form-select" required><option value="">Choose route</option><?php foreach ($routes as $v): ?><option value="<?=(int)$v['id']?>"><?=module2_h($v['route_name'])?></option><?php endforeach; ?></select></div>
<div class="mb-3"><label class="form-label" for="vehicle_id">Available vehicle</label><select name="vehicle_id" id="vehicle_id" class="form-select" required><option value="">Choose vehicle</option><?php foreach ($vehicles as $v): ?><option value="<?=(int)$v['id']?>"><?=module2_h($v['plate_number'])?></option><?php endforeach; ?></select></div>
<div class="mb-3"><label class="form-label" for="driver_id">Available driver</label><select name="driver_id" id="driver_id" class="form-select" required><option value="">Choose driver</option><?php foreach ($drivers as $v): ?><option value="<?=(int)$v['id']?>"><?=module2_h($v['driver_name'])?></option><?php endforeach; ?></select></div>
<button class="btn btn-primary" <?=!$routes || !$vehicles || !$drivers ? 'disabled' : ''?>>Assign</button>
</form></div></section></div>
<div class="col-lg-7"><section class="card shadow-sm uc-panel"><div class="card-header fw-semibold">Current Assignments</div><div class="table-responsive"><table class="table align-middle mb-0 uc-table"><thead><tr><th>Route</th><th>Vehicle</th><th>Driver</th><th>Action</th></tr></thead><tbody>
<?php foreach ($assignments as $v): ?><tr><td><?=module2_h($v['route_name'])?></td><td><?=module2_h($v['plate_number'])?></td><td><?=module2_h($v['driver_name'])?></td><td><form method="post" action="../../api/routes/assignments.php" onsubmit="return confirm('Remove this assignment?');"><?php module2_csrf(); ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?=(int)$v['id']?>"><button class="btn btn-sm btn-outline-danger">Remove</button></form></td></tr><?php endforeach; ?>
<?php if (!$assignments): ?><tr><td colspan="4" class="text-secondary">No active assignments.</td></tr><?php endif; ?></tbody></table></div></section></div></div>
<?php module2_footer(); ?>
