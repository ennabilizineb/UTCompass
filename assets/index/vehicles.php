<?php
require_once __DIR__ . '/module2_layout.php';
$items = [];
$editing = null;
$error = null;
try {
    $db=module2_db();
    $items=$db->query('SELECT id,plate_number,capacity,status FROM vehicles ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
    $id=module2_id($_GET['edit'] ?? null);
    if ($id) {
        $q=$db->prepare('SELECT id,plate_number,capacity,status FROM vehicles WHERE id=?');
        $q->execute([$id]);
        $editing=$q->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error='Unable to load vehicles. Run the vehicle database migration first.';
}
module2_header('Vehicle Management');
?>
<?php if ($error): ?><div class="alert alert-danger"><?=module2_h($error)?></div><?php endif; ?>
<div class="row g-4"><div class="col-lg-5"><section class="card shadow-sm uc-panel"><div class="card-header fw-semibold"><?=$editing ? 'Edit Vehicle' : 'Add Vehicle'?></div><div class="card-body"><form method="post" action="../../api/routes/vehicles.php">
<?php module2_csrf(); ?><input type="hidden" name="action" value="<?=$editing ? 'update' : 'create'?>">
<?php if ($editing): ?><input type="hidden" name="id" value="<?=(int)$editing['id']?>"><?php endif; ?>
<div class="mb-3"><label class="form-label" for="plate">Plate number</label><input class="form-control" id="plate" name="plate_number" maxlength="30" required value="<?=module2_h($editing['plate_number'] ?? '')?>"></div>
<div class="mb-3"><label class="form-label" for="capacity">Capacity</label><input class="form-control" type="number" id="capacity" name="capacity" min="1" max="100" required value="<?=module2_h($editing['capacity'] ?? '')?>"></div>
<div class="mb-3"><label class="form-label" for="status">Status</label><select id="status" name="status" class="form-select"><?php foreach (['available','unavailable'] as $status): ?><option value="<?=$status?>" <?=($editing['status'] ?? 'available') === $status ? 'selected' : ''?>><?=ucfirst($status)?></option><?php endforeach; ?></select></div>
<button class="btn btn-primary"><?=$editing ? 'Save Vehicle' : 'Add Vehicle'?></button> <?php if ($editing): ?><a class="btn btn-outline-secondary" href="vehicles.php">Cancel</a><?php endif; ?>
</form></div></section></div>
<div class="col-lg-7"><section class="card shadow-sm uc-panel"><div class="card-header fw-semibold">Vehicles</div><div class="table-responsive"><table class="table align-middle mb-0 uc-table"><thead><tr><th>Plate</th><th>Capacity</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($items as $v): ?><tr><td><?=module2_h($v['plate_number'])?></td><td><?=(int)$v['capacity']?></td><td><?=module2_h(ucfirst($v['status']))?></td><td><div class="d-flex gap-2 flex-wrap"><a class="btn btn-sm btn-outline-primary" href="vehicles.php?edit=<?=(int)$v['id']?>">Edit</a><form method="post" action="../../api/routes/vehicles.php" onsubmit="return confirm('Delete this vehicle?');"><?php module2_csrf(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$v['id']?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></div></td></tr><?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="4" class="text-secondary">No vehicles registered.</td></tr><?php endif; ?></tbody></table></div></section></div></div>
<?php module2_footer(); ?>
