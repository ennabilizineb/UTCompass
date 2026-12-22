<?php
require_once __DIR__ . '/../../config/db.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['module2_csrf'])) {
    $_SESSION['module2_csrf'] = bin2hex(random_bytes(32));
}
function module2_db(): PDO {
    return getDb();
}
function module2_id($value): int {
    $id = filter_var($value, FILTER_VALIDATE_INT);
    return $id && $id > 0 ? (int)$id : 0;
}
function module2_json(array $body, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}
function module2_response(string $page, string $message, bool $ok = true, int $code = 200): void {
    if (isset($_POST['format']) && $_POST['format'] === 'json') {
        module2_json(['ok' => $ok, 'message' => $message], $code);
    }
    $_SESSION['module2_flash'] = ['ok' => $ok, 'message' => $message];
    header('Location: ../../assets/index/' . $page . '.php', true, 303);
    exit;
}
function module2_post(string $page, callable $action): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        module2_json(['error' => 'Method not allowed.'], 405);
    }
    if (!hash_equals($_SESSION['module2_csrf'], (string)($_POST['csrf'] ?? ''))) {
        module2_response($page, 'Invalid session token. Reload the page.', false, 403);
    }
    try {
        $action(module2_db());
        module2_response($page, 'Changes saved successfully.');
    } catch (InvalidArgumentException $e) {
        module2_response($page, $e->getMessage(), false, 400);
    } catch (PDOException $e) {
        error_log('UTCompass Module 2: ' . $e->getMessage());
        module2_response($page, $e->getCode() === '23000' ? 'Duplicate record or record currently in use.' : 'Unable to save changes.', false, 400);
    }
}
