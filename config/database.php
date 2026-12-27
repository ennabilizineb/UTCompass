<?php
/**
 * UTCompass - Parking Lot Monitoring
 * Local XAMPP connection settings.
 * Change these values only if your local MariaDB credentials differ.
 */

$host = '127.0.0.1';
$database = 'utcompass_parking';
$username = 'root';
$password = ''; // Default XAMPP MariaDB root password is commonly blank.
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$database};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $exception) {
    http_response_code(500);
    $safeMessage = htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
    exit(
        '<h1>Database connection failed</h1>' .
        '<p>Check that Apache and MySQL are running in XAMPP and that the database ' .
        '<code>utcompass_parking</code> exists.</p>' .
        '<pre>' . $safeMessage . '</pre>'
    );
}
