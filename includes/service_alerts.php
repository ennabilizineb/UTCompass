<?php
/**
 * UTCompass | Subsystem 3 | Service Disruption & Delay Alerts (Module 2)
 * Business rules for posting, resolving and listing alerts. All names start with sa_ so they cannot clash with other subsystems.
 * Web helpers (pv_e, pv_respond, pv_csrf_*) come from includes/pass_verification.php.
 * Rules functions take the PDO connection (and optionally "now") so they can be unit tested without a web server.
 */
require_once __DIR__ . '/pass_verification.php';

const SA_TYPES      = ['delay', 'disruption', 'route_change'];
const SA_SEVERITIES = ['info', 'warning', 'critical'];
const SA_STATUSES   = ['active', 'resolved'];

function sa_type_label(string $type): string {
    return ['delay' => 'Delay', 'disruption' => 'Disruption', 'route_change' => 'Route change'][$type] ?? $type;
}

/**
 * Check and clean the fields of a new alert.
 * Returns ['clean' => [...], 'errors' => ['field' => 'message']]. Errors is empty when the input is good.
 */
function sa_validate(PDO $pdo, array $in): array {
    $errors = [];
    $type = (string)($in['alert_type'] ?? '');
    if (!in_array($type, SA_TYPES, true)) { $errors['alert_type'] = 'Choose an alert type.'; }

    $severity = (string)($in['severity'] ?? '');
    if (!in_array($severity, SA_SEVERITIES, true)) { $errors['severity'] = 'Choose a severity.'; }

    $title = trim((string)($in['title'] ?? ''));
    $len = mb_strlen($title);
    if ($len < 3 || $len > 120) { $errors['title'] = 'Title must be 3 to 120 characters.'; }

    $message = trim((string)($in['message'] ?? ''));
    $len = mb_strlen($message);
    if ($len < 5 || $len > 500) { $errors['message'] = 'Message must be 5 to 500 characters.'; }

    $shuttleId = null;
    $rawShuttle = trim((string)($in['shuttle_id'] ?? ''));
    if ($rawShuttle !== '') {
        $sid = filter_var($rawShuttle, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($sid === false || !pv_shuttle_exists($pdo, $sid)) { $errors['shuttle_id'] = 'Unknown shuttle.'; }
        else { $shuttleId = $sid; }
    }

    $delay = null;
    if ($type === 'delay') {
        $d = filter_var(trim((string)($in['delay_minutes'] ?? '')), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 180]]);
        if ($d === false) { $errors['delay_minutes'] = 'Delay must be 1 to 180 minutes.'; }
        else { $delay = $d; }
    }

    return ['clean' => ['alert_type' => $type, 'severity' => $severity, 'title' => $title, 'message' => $message,
                        'shuttle_id' => $shuttleId, 'delay_minutes' => $delay],
            'errors' => $errors];
}

/** Insert an already-validated alert and return its id. */
function sa_create(PDO $pdo, array $clean, ?string $now = null): int {
    $now = $now ?? date('Y-m-d H:i:s');
    $q = $pdo->prepare(
        "INSERT INTO service_alerts (shuttle_id, alert_type, severity, title, message, delay_minutes, status, created_at)
         VALUES (:s, :t, :sev, :ti, :m, :d, 'active', :c)"
    );
    $q->bindValue(':s', $clean['shuttle_id'], $clean['shuttle_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $q->bindValue(':t', $clean['alert_type']);
    $q->bindValue(':sev', $clean['severity']);
    $q->bindValue(':ti', $clean['title']);
    $q->bindValue(':m', $clean['message']);
    $q->bindValue(':d', $clean['delay_minutes'], $clean['delay_minutes'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $q->bindValue(':c', $now);
    $q->execute();
    return (int)$pdo->lastInsertId();
}

/** Mark an alert resolved. Returns 'resolved', 'not_found' or 'already_resolved'. */
function sa_resolve(PDO $pdo, int $id, ?string $now = null): string {
    $now = $now ?? date('Y-m-d H:i:s');
    $q = $pdo->prepare('SELECT status FROM service_alerts WHERE id = :id');
    $q->execute([':id' => $id]);
    $status = $q->fetchColumn();
    if ($status === false)       { return 'not_found'; }
    if ($status === 'resolved')  { return 'already_resolved'; }
    $u = $pdo->prepare("UPDATE service_alerts SET status = 'resolved', resolved_at = :t WHERE id = :id AND status = 'active'");
    $u->execute([':t' => $now, ':id' => $id]);
    return $u->rowCount() > 0 ? 'resolved' : 'already_resolved';
}

/**
 * List alerts. Filters: status (active|resolved|all, default active), shuttle_id (also returns all-shuttle alerts),
 * alert_type, limit (1-100). Active alerts come first by severity, then newest first.
 * Returns ['summary' => [active, critical, warning, info], 'rows' => [...]].
 * The summary counts active alerts for the chosen shuttle and ignores the status/type filters.
 * Throws InvalidArgumentException for a bad filter value.
 */
function sa_list(PDO $pdo, array $f = []): array {
    $status = (string)($f['status'] ?? 'active');
    if ($status === '') { $status = 'active'; }
    if ($status !== 'all' && !in_array($status, SA_STATUSES, true)) { throw new InvalidArgumentException('Status must be active, resolved or all.'); }

    $type = (string)($f['alert_type'] ?? '');
    if ($type !== '' && !in_array($type, SA_TYPES, true)) { throw new InvalidArgumentException('Unknown alert type.'); }

    $shuttleWhere = ''; $params = [];
    $rawShuttle = trim((string)($f['shuttle_id'] ?? ''));
    if ($rawShuttle !== '') {
        $sid = filter_var($rawShuttle, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($sid === false) { throw new InvalidArgumentException('Shuttle must be a number.'); }
        $shuttleWhere = '(a.shuttle_id = :sid OR a.shuttle_id IS NULL)';
        $params[':sid'] = $sid;
    }

    $s = $pdo->prepare(
        "SELECT COALESCE(SUM(CASE WHEN a.status = 'active' THEN 1 ELSE 0 END), 0) AS active,
                COALESCE(SUM(CASE WHEN a.status = 'active' AND a.severity = 'critical' THEN 1 ELSE 0 END), 0) AS critical,
                COALESCE(SUM(CASE WHEN a.status = 'active' AND a.severity = 'warning'  THEN 1 ELSE 0 END), 0) AS warning,
                COALESCE(SUM(CASE WHEN a.status = 'active' AND a.severity = 'info'     THEN 1 ELSE 0 END), 0) AS info
         FROM service_alerts a" . ($shuttleWhere ? " WHERE $shuttleWhere" : '')
    );
    $s->execute($params);
    $sum = $s->fetch();

    $where = $shuttleWhere ? [$shuttleWhere] : [];
    if ($status !== 'all') { $where[] = 'a.status = :st'; $params[':st'] = $status; }
    if ($type !== '')      { $where[] = 'a.alert_type = :ty'; $params[':ty'] = $type; }
    $listWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $limit = filter_var($f['limit'] ?? 50, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
    if ($limit === false) { $limit = 50; }

    $q = $pdo->prepare(
        "SELECT a.id, a.shuttle_id, a.alert_type, a.severity, a.title, a.message, a.delay_minutes,
                a.status, a.created_at, a.resolved_at, sh.plate_no, sh.route_name
         FROM service_alerts a
         LEFT JOIN shuttles sh ON sh.id = a.shuttle_id
         $listWhere
         ORDER BY CASE a.status WHEN 'active' THEN 0 ELSE 1 END,
                  CASE a.severity WHEN 'critical' THEN 1 WHEN 'warning' THEN 2 ELSE 3 END,
                  a.created_at DESC, a.id DESC
         LIMIT :lim"
    );
    foreach ($params as $k => $v) { $q->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR); }
    $q->bindValue(':lim', $limit, PDO::PARAM_INT);
    $q->execute();
    $rows = $q->fetchAll();
    foreach ($rows as &$r) {
        $r['id'] = (int)$r['id'];
        $r['shuttle_id'] = $r['shuttle_id'] === null ? null : (int)$r['shuttle_id'];
        $r['delay_minutes'] = $r['delay_minutes'] === null ? null : (int)$r['delay_minutes'];
    }
    unset($r);

    return ['summary' => ['active' => (int)$sum['active'], 'critical' => (int)$sum['critical'],
                          'warning' => (int)$sum['warning'], 'info' => (int)$sum['info']],
            'rows' => $rows];
}

/** "Route A" style label for an alert row, or "All shuttles". */
function sa_target_label(array $row): string {
    return $row['shuttle_id'] === null ? 'All shuttles' : ($row['plate_no'] . ' (' . $row['route_name'] . ')');
}
