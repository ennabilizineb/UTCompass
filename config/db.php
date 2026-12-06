<?php
$host = getenv('UTCOMPASS_DB_HOST') ?: '127.0.0.1';
$port = getenv('UTCOMPASS_DB_PORT') ?: '3306';
$dbname = 'utcompass_s1_demo';
$username = getenv('UTCOMPASS_DB_USER') ?: 'root';
$password = getenv('UTCOMPASS_DB_PASSWORD') ?: '';

function getDb(): PDO {
    global $host, $port, $dbname, $username, $password;
    return new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
}
