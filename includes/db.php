<?php
declare(strict_types=1);

function app_config(): array {
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/../config/config.php';
    }
    return $cfg;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $c = app_config();
        try {
            $pdo = new PDO(
                "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
                $c['db_user'], $c['db_pass'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
            // Timestamps are stored as UTC strings; keep the session consistent.
            $pdo->exec("SET time_zone = '+00:00'");
        } catch (PDOException $e) {
            require_once __DIR__ . '/http.php';
            respond(500, ['error' => 'Database connection failed. Check config/config.php and that MySQL is running.']);
        }
    }
    return $pdo;
}
