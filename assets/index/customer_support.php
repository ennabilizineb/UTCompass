
<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid form token. Refresh the page.');
    }

    $name = trim($_POST['student_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $details = trim($_POST['message'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || $category === '' || $subject === '' || $details === '') {
        $message = 'Please complete all fields correctly.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO support_tickets
            (student_name, email, category, subject, message)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([$name, $email, $category, $subject, $details]);
        $message = 'Your support ticket has been submitted successfully!';
    }
}

if (isset($_POST['update_status'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid form token.');
    }

    $id = filter_var($_POST['ticket_id'], FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';

    if ($id && in_array($status, ['Open', 'In Progress', 'Resolved'], true)) {
        $stmt = $pdo->prepare(
            "UPDATE support_tickets SET status = ? WHERE ticket_id = ?"
        );
        $stmt->execute([$status, $id]);
        $message = 'Ticket status updated.';
    }
}

$tickets = $pdo->query(
    "SELECT * FROM support_tickets ORDER BY created_at DESC"
)->fetchAll();

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Customer Support | UTCompass</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../style/utcompass-theme.css" rel="stylesheet">
    <link href="../style/style.css" rel="stylesheet">
</head>
<body>

<header class="uc-nav">
    <div class="uc-nav__inner uc-shell">
        <a class="uc-brand" href="dashboard.php" aria-label="UTCompass home">
            <img class="uc-brand__logo" src="../img/utcompass-logo.webp" alt="" width="40" height="40">
            <span class="uc-brand__text">
                <span class="uc-brand__name">UTCompass</span>
                <span class="uc-brand__sub">Campus parking services</span>
            </span>
        </a>
        <nav aria-label="Subsystem 4 navigation">
            <a href="dashboard.php">Parking Overview</a>
            <a href="reservation.php">Reservations</a>
            <a href="customer_support.php" aria-current="page">Customer Support</a>
        </nav>
    </div>
</header>

<main class="uc-shell">
<section class="uc-head">
<p class="eyebrow">SUBSYSTEM 4 · CUSTOMER SUPPORT</p>
<h1 class="page-title">Customer Support</h1>
<p>Report parking issues and manage support requests.</p>
</section>

<?php if ($message): ?>
<div class="alert alert-info"><?= h($message) ?></div>
<?php endif; ?>

<section class="panel-card uc-panel mb-4">
<h2 class="section-title mb-3">Submit a support request</h2>

<form method="POST" class="row g-3">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

<div class="col-md-6">
<label class="form-label">Student name</label>
<input class="form-control" name="student_name" maxlength="100" required>
</div>

<div class="col-md-6">
<label class="form-label">Email address</label>
<input class="form-control" type="email" name="email" maxlength="150" required>
</div>

<div class="col-md-6">
<label class="form-label">Issue category</label>
<select class="form-select" name="category" required>
<option value="">Select category</option>
<option>Parking Availability</option>
<option>Reservation Problem</option>
<option>Incorrect Parking Information</option>
<option>Other</option>
</select>
</div>

<div class="col-md-6">
<label class="form-label">Subject</label>
<input class="form-control" name="subject" maxlength="150" required>
</div>

<div class="col-12">
<label class="form-label">Description</label>
<textarea class="form-control" name="message" rows="4" required></textarea>
</div>

<div class="col-12">
<button class="btn btn-primary" type="submit">Submit Ticket</button>
</div>
</form>
</section>

<section class="panel-card uc-panel">
<h2 class="section-title mb-3">Support Ticket Management</h2>

<div class="table-responsive uc-tablewrap">
<table class="table table-hover align-middle uc-table">
<thead>
<tr>
<th>ID</th>
<th>Student</th>
<th>Subject</th>
<th>Category</th>
<th>Status</th>
<th>Action</th>
</tr>
</thead>
<tbody>

<?php foreach ($tickets as $ticket): ?>
<tr>
<td>#<?= (int)$ticket['ticket_id'] ?></td>
<td><?= h($ticket['student_name']) ?></td>
<td><?= h($ticket['subject']) ?></td>
<td><?= h($ticket['category']) ?></td>
<td>
<?php
$statusClass = $ticket['status'] === 'Resolved' ? 'uc-badge--ok' : ($ticket['status'] === 'In Progress' ? 'uc-badge--warn' : 'uc-badge--neutral');
?>
<span class="uc-badge <?= $statusClass ?>"><?= h($ticket['status']) ?></span>
</td>
<td>
<form method="POST" class="d-flex gap-2">
<input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
<input type="hidden" name="ticket_id" value="<?= (int)$ticket['ticket_id'] ?>">
<select name="status" class="form-select form-select-sm">
<?php foreach (['Open','In Progress','Resolved'] as $s): ?>
<option value="<?= $s ?>" <?= $ticket['status'] === $s ? 'selected' : '' ?>>
<?= $s ?>
</option>
<?php endforeach; ?>
</select>
<button class="btn btn-primary btn-sm" name="update_status" value="1">
Update
</button>
</form>
</td>
</tr>
<?php endforeach; ?>

<?php if (!$tickets): ?>
<tr><td colspan="6" class="text-center text-secondary">No support tickets yet.</td></tr>
<?php endif; ?>

</tbody>
</table>
</div>
</section>
</main>
</body>
</html>
