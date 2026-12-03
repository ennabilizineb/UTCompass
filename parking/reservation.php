
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid form token. Please refresh the page.');
    }

    $spaceId = filter_input(INPUT_POST, 'space_id', FILTER_VALIDATE_INT);
    $student = trim($_POST['student_name'] ?? '');
    $vehicle = strtoupper(trim($_POST['vehicle_number'] ?? ''));
    $start = $_POST['start_time'] ?? '';
    $end = $_POST['end_time'] ?? '';

    if (!$spaceId || $student === '' || $vehicle === '' || $start === '' || $end === '') {
        $message = 'Please complete all fields.';
        $messageType = 'danger';
    } elseif (strtotime($start) < time() || strtotime($end) <= strtotime($start)) {
        $message = 'Please select valid future reservation times.';
        $messageType = 'danger';
    } else {
        try {
            $pdo->beginTransaction();

            $check = $pdo->prepare(
                "SELECT status FROM parking_spaces
                 WHERE space_id = ? FOR UPDATE"
            );
            $check->execute([$spaceId]);
            $space = $check->fetch();

            if (!$space || $space['status'] !== 'Available') {
                $pdo->rollBack();
                $message = 'This parking space is no longer available.';
                $messageType = 'warning';
            } else {
                $insert = $pdo->prepare(
                    "INSERT INTO parking_reservations
                    (space_id, student_name, vehicle_number, start_time, end_time)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $insert->execute([
                    $spaceId,
                    $student,
                    $vehicle,
                    date('Y-m-d H:i:s', strtotime($start)),
                    date('Y-m-d H:i:s', strtotime($end))
                ]);

                $update = $pdo->prepare(
                    "UPDATE parking_spaces SET status = 'Reserved'
                     WHERE space_id = ?"
                );
                $update->execute([$spaceId]);

                $pdo->commit();
                $message = 'Reservation created successfully!';
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = 'Unable to create reservation. Please check your database.';
            $messageType = 'danger';
        }
    }
}

$spaces = $pdo->query(
    "SELECT s.space_id, s.space_code, l.lot_name
     FROM parking_spaces s
     JOIN parking_lots l ON l.lot_id = s.lot_id
     WHERE s.status = 'Available'
     ORDER BY l.lot_name, s.space_code"
)->fetchAll();

$reservations = $pdo->query(
    "SELECT r.*, s.space_code, l.lot_name
     FROM parking_reservations r
     JOIN parking_spaces s ON s.space_id = r.space_id
     JOIN parking_lots l ON l.lot_id = s.lot_id
     ORDER BY r.created_at DESC"
)->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Space Allocation | UTCompass</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-dark app-navbar">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">UTCompass</a>
        <a href="dashboard.php" class="btn btn-outline-light btn-sm">Parking Dashboard</a>
    </div>
</nav>

<main class="container py-5">
    <p class="eyebrow">SUBSYSTEM 4 · SPACE ALLOCATION</p>
    <h1 class="page-title mb-2">Parking Space Reservation</h1>
    <p class="text-secondary">Select an available parking space and submit your reservation details.</p>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= e($messageType) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <section class="panel-card mb-4">
        <h2 class="section-title mb-3">Create a reservation</h2>

        <form method="POST" class="row g-3">
            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['csrf_token']) ?>">

            <div class="col-md-6">
                <label class="form-label">Student name</label>
                <input type="text" name="student_name" class="form-control"
                       maxlength="100" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Vehicle registration number</label>
                <input type="text" name="vehicle_number" class="form-control"
                       maxlength="30" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Available parking space</label>
                <select name="space_id" class="form-select" required>
                    <option value="">Choose a space</option>
                    <?php foreach ($spaces as $space): ?>
                        <option value="<?= (int)$space['space_id'] ?>">
                            <?= e($space['lot_name'] . ' - ' . $space['space_code']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!$spaces): ?>
                    <small class="text-danger">No available spaces currently.</small>
                <?php endif; ?>
            </div>

            <div class="col-md-3">
                <label class="form-label">Start time</label>
                <input type="datetime-local" name="start_time"
                       class="form-control" required>
            </div>

            <div class="col-md-3">
                <label class="form-label">End time</label>
                <input type="datetime-local" name="end_time"
                       class="form-control" required>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary"
                        <?= !$spaces ? 'disabled' : '' ?>>
                    Confirm Reservation
                </button>
            </div>
        </form>
    </section>

    <section class="panel-card">
        <h2 class="section-title mb-3">Reservation Records</h2>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Vehicle</th>
                        <th>Parking Space</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($reservations as $r): ?>
                    <tr>
                        <td><?= e($r['student_name']) ?></td>
                        <td><?= e($r['vehicle_number']) ?></td>
                        <td><?= e($r['lot_name'] . ' - ' . $r['space_code']) ?></td>
                        <td><?= e($r['start_time']) ?></td>
                        <td><?= e($r['end_time']) ?></td>
                        <td>
                            <span class="badge bg-success">
                                <?= e($r['reservation_status']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$reservations): ?>
                    <tr>
                        <td colspan="6" class="text-center text-secondary">
                            No reservations have been made.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
