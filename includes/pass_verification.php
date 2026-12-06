<?php
/**
 * UTCompass | Subsystem 3 | Passenger Check-in & Pass Verification
 * Business rules + small shared functions. All names start with pv_ so they cannot clash with other subsystems.
 * Rules functions take the PDO connection (and optionally "now") so they can be unit tested without a web server.
 *
 * reason_code values: ok, not_found, suspended, cancelled, not_yet_valid, expired, single_used, duplicate
 */
date_default_timezone_set('Asia/Kuala_Lumpur');
const PV_DUPLICATE_WINDOW_SEC = 300;   // same pass cannot check in on the same shuttle again within 5 minutes

/* ---------- web helpers ---------- */

function pv_e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

function pv_session(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
}

function pv_csrf_token(): string {
    pv_session();
    if (empty($_SESSION['csrf_checkin'])) { $_SESSION['csrf_checkin'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf_checkin'];
}

function pv_csrf_ok($sent): bool {
    pv_session();
    return !empty($_SESSION['csrf_checkin']) && hash_equals($_SESSION['csrf_checkin'], (string)$sent);
}

function pv_respond(array $payload, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- rules ---------- */

/** Trim, upper-case and validate a pass code. Returns null if the format is invalid. */
function pv_normalise_code(string $raw): ?string {
    $code = strtoupper(trim($raw));
    return preg_match('/^[A-Z0-9-]{3,30}$/', $code) === 1 ? $code : null;
}

function pv_find_pass(PDO $pdo, string $code): ?array {
    $q = $pdo->prepare(
        'SELECT p.id, p.pass_code, p.pass_type, p.valid_from, p.valid_to, p.status, s.matric_no, s.full_name
         FROM passes p JOIN passengers s ON s.id = p.passenger_id
         WHERE p.pass_code = :code LIMIT 1'
    );
    $q->execute([':code' => $code]);
    $row = $q->fetch();
    return $row === false ? null : $row;
}

/** Can this pass be used at $now (Y-m-d H:i:s)? Writes nothing. */
function pv_verify(PDO $pdo, string $code, ?string $now = null): array {
    $now = $now ?? date('Y-m-d H:i:s');
    $pass = pv_find_pass($pdo, $code);
    if ($pass === null)                  { return ['ok' => false, 'reason_code' => 'not_found',     'reason' => 'Pass not found',          'pass' => null]; }
    if ($pass['status'] !== 'active')    { return ['ok' => false, 'reason_code' => $pass['status'], 'reason' => 'Pass is ' . $pass['status'], 'pass' => $pass]; }
    if ($now < $pass['valid_from'])      { return ['ok' => false, 'reason_code' => 'not_yet_valid', 'reason' => 'Pass is not valid yet',   'pass' => $pass]; }
    if ($now > $pass['valid_to'])        { return ['ok' => false, 'reason_code' => 'expired',       'reason' => 'Pass has expired',        'pass' => $pass]; }
    return ['ok' => true, 'reason_code' => 'ok', 'reason' => 'Pass is valid', 'pass' => $pass];
}

function pv_shuttle_exists(PDO $pdo, int $shuttleId): bool {
    $q = $pdo->prepare('SELECT 1 FROM shuttles WHERE id = :id');
    $q->execute([':id' => $shuttleId]);
    return $q->fetchColumn() !== false;
}

/** A "single" pass works for one successful check-in only. */
function pv_single_used(PDO $pdo, int $passId): bool {
    $q = $pdo->prepare("SELECT COUNT(*) FROM checkins WHERE pass_id = :p AND result = 'success'");
    $q->execute([':p' => $passId]);
    return (int)$q->fetchColumn() > 0;
}

function pv_recent(PDO $pdo, int $passId, int $shuttleId, string $now, int $windowSec = PV_DUPLICATE_WINDOW_SEC): bool {
    $since = date('Y-m-d H:i:s', strtotime($now) - $windowSec);
    $q = $pdo->prepare(
        "SELECT COUNT(*) FROM checkins
         WHERE pass_id = :p AND shuttle_id = :s AND result = 'success' AND checkin_time >= :since"
    );
    $q->execute([':p' => $passId, ':s' => $shuttleId, ':since' => $since]);
    return (int)$q->fetchColumn() > 0;
}

function pv_record(PDO $pdo, ?int $passId, string $code, int $shuttleId, string $result, string $reasonCode, string $reason, string $now): int {
    $q = $pdo->prepare(
        'INSERT INTO checkins (pass_id, pass_code_entered, shuttle_id, checkin_time, result, reason_code, reason)
         VALUES (:p, :c, :s, :t, :res, :rc, :r)'
    );
    $q->bindValue(':p', $passId, $passId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $q->bindValue(':c', $code);
    $q->bindValue(':s', $shuttleId, PDO::PARAM_INT);
    $q->bindValue(':t', $now);
    $q->bindValue(':res', $result);
    $q->bindValue(':rc', $reasonCode);
    $q->bindValue(':r', $reason);
    $q->execute();
    return (int)$pdo->lastInsertId();
}

/**
 * Full check-in: verify, apply single-use + duplicate rules, log the attempt.
 * Runs in a transaction and locks the pass row on MySQL so two simultaneous scans cannot both succeed.
 */
function pv_checkin(PDO $pdo, string $code, int $shuttleId, ?string $now = null): array {
    $now = $now ?? date('Y-m-d H:i:s');
    $pdo->beginTransaction();
    try {
        $v = pv_verify($pdo, $code, $now);
        $pass = $v['pass'];
        $passId = $pass ? (int)$pass['id'] : null;

        if ($v['ok']) {
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
                $pdo->prepare('SELECT id FROM passes WHERE id = :id FOR UPDATE')->execute([':id' => $passId]);
            }
            if ($pass['pass_type'] === 'single' && pv_single_used($pdo, $passId)) {
                $v = ['ok' => false, 'reason_code' => 'single_used', 'reason' => 'Single-trip pass already used', 'pass' => $pass];
            } elseif (pv_recent($pdo, $passId, $shuttleId, $now)) {
                $v = ['ok' => false, 'reason_code' => 'duplicate', 'reason' => 'Already checked in on this shuttle', 'pass' => $pass];
            }
        }
        $result = $v['ok'] ? 'success' : 'rejected';
        $reason = $v['ok'] ? 'Check-in successful' : $v['reason'];
        $id = pv_record($pdo, $passId, $code, $shuttleId, $result, $v['reason_code'], $reason, $now);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
    return ['ok' => $v['ok'], 'reason_code' => $v['reason_code'], 'reason' => $reason,
            'checkin_id' => $id, 'time' => $now, 'pass' => $v['pass']];
}

/** What the API may show about a pass (never the internal ids). */
function pv_public_passenger(?array $pass): ?array {
    if ($pass === null) { return null; }
    return ['name' => $pass['full_name'], 'matric_no' => $pass['matric_no'],
            'pass_type' => $pass['pass_type'], 'valid_to' => $pass['valid_to']];
}

/**
 * Check-in log for the admin page / API. Filters: result (success|rejected), shuttle_id, date (YYYY-MM-DD), limit (1-100).
 * Returns ['summary' => [total, success, rejected], 'rows' => [...]]. Summary ignores the result filter.
 * Throws InvalidArgumentException for a bad date.
 */
function pv_history(PDO $pdo, array $f = []): array {
    $where = []; $params = [];
    $sid = filter_var($f['shuttle_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($sid !== false) { $where[] = 'c.shuttle_id = :sid'; $params[':sid'] = $sid; }
    if (isset($f['date']) && $f['date'] !== '') {
        $d = DateTime::createFromFormat('!Y-m-d', (string)$f['date']);
        if ($d === false || $d->format('Y-m-d') !== $f['date']) { throw new InvalidArgumentException('Date must be YYYY-MM-DD.'); }
        $where[] = 'c.checkin_time >= :d1 AND c.checkin_time < :d2';
        $params[':d1'] = $d->format('Y-m-d') . ' 00:00:00';
        $params[':d2'] = $d->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    }
    $base = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $s = $pdo->prepare(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN c.result = 'success'  THEN 1 ELSE 0 END), 0) AS success,
                COALESCE(SUM(CASE WHEN c.result = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected
         FROM checkins c $base"
    );
    $s->execute($params);
    $sum = $s->fetch();

    $res = $f['result'] ?? '';
    if ($res === 'success' || $res === 'rejected') { $where[] = 'c.result = :res'; $params[':res'] = $res; }
    $listWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $limit = filter_var($f['limit'] ?? 50, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
    if ($limit === false) { $limit = 50; }

    $q = $pdo->prepare(
        "SELECT c.id, c.checkin_time, c.pass_code_entered, c.result, c.reason_code, c.reason,
                sh.id AS shuttle_id, sh.plate_no, sh.route_name, pa.full_name, pa.matric_no
         FROM checkins c
         JOIN shuttles sh ON sh.id = c.shuttle_id
         LEFT JOIN passes p ON p.id = c.pass_id
         LEFT JOIN passengers pa ON pa.id = p.passenger_id
         $listWhere
         ORDER BY c.checkin_time DESC, c.id DESC
         LIMIT :lim"
    );
    foreach ($params as $k => $v) { $q->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR); }
    $q->bindValue(':lim', $limit, PDO::PARAM_INT);
    $q->execute();
    $rows = $q->fetchAll();
    foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['shuttle_id'] = (int)$r['shuttle_id']; }
    unset($r);

    return ['summary' => ['total' => (int)$sum['total'], 'success' => (int)$sum['success'], 'rejected' => (int)$sum['rejected']],
            'rows' => $rows];
}
