<?php
/**
 * UTCompass | Subsystem 3 | Passenger Check-in & Pass Verification
 * Database connection. Same style as subsystem1/config/db.php (PDO, env-var overrides, XAMPP defaults).
 * The function is called getS3Db() so it never clashes with another subsystem's getDb() at integration.
 */
$s3Host = getenv('UTCOMPASS_DB_HOST') ?: '127.0.0.1';
$s3Port = getenv('UTCOMPASS_DB_PORT') ?: '3306';
$s3Name = getenv('UTCOMPASS_DB_NAME') ?: 'utcompass_s3_demo';
$s3User = getenv('UTCOMPASS_DB_USER') ?: 'root';
$s3Pass = getenv('UTCOMPASS_DB_PASSWORD') ?: '';

function getS3Db(): PDO {
    global $s3Host, $s3Port, $s3Name, $s3User, $s3Pass;
    static $pdo = null;                       // one connection per request
    if ($pdo instanceof PDO) { return $pdo; }

    // UTCOMPASS_S3_TEST_DSN is only used by tests/ (SQLite). Leave it unset on XAMPP.
    $dsn = getenv('UTCOMPASS_S3_TEST_DSN') ?: "mysql:host={$s3Host};port={$s3Port};dbname={$s3Name};charset=utf8mb4";
    $pdo = new PDO($dsn, $s3User, $s3Pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}
