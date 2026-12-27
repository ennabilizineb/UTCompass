<?php
// SQLite copy of database/s3_schema.sql + demo rows, used only by the automated tests (no MySQL needed).
function s3_test_schema(PDO $pdo): void {
    $pdo->exec("
    CREATE TABLE passengers (id INTEGER PRIMARY KEY AUTOINCREMENT, matric_no TEXT UNIQUE, full_name TEXT);
    CREATE TABLE passes (id INTEGER PRIMARY KEY AUTOINCREMENT, pass_code TEXT UNIQUE, passenger_id INTEGER, pass_type TEXT, valid_from TEXT, valid_to TEXT, status TEXT);
    CREATE TABLE shuttles (id INTEGER PRIMARY KEY AUTOINCREMENT, plate_no TEXT UNIQUE, route_name TEXT);
    CREATE TABLE checkins (id INTEGER PRIMARY KEY AUTOINCREMENT, pass_id INTEGER NULL, pass_code_entered TEXT, shuttle_id INTEGER, checkin_time TEXT, result TEXT, reason_code TEXT, reason TEXT);
    INSERT INTO passengers (id, matric_no, full_name) VALUES (1,'A24DEMO001','Demo Student One'),(2,'A24DEMO002','Demo Student Two'),(3,'A24DEMO003','Demo Student Three'),(4,'A24DEMO004','Demo Student Four'),(5,'A24DEMO005','Demo Student Five'),(6,'A24DEMO006','Demo Student Six');
    INSERT INTO passes (id, pass_code, passenger_id, pass_type, valid_from, valid_to, status) VALUES
      (1,'UTC-1001',1,'semester','2026-09-01 00:00:00','2030-12-31 23:59:59','active'),
      (2,'UTC-1002',2,'monthly','2026-09-01 00:00:00','2026-09-30 23:59:59','active'),
      (3,'UTC-1003',3,'semester','2026-09-01 00:00:00','2030-12-31 23:59:59','suspended'),
      (4,'UTC-1004',4,'single','2026-09-01 00:00:00','2030-12-31 23:59:59','active'),
      (5,'UTC-1005',5,'semester','2030-01-01 00:00:00','2030-12-31 23:59:59','active'),
      (6,'UTC-1006',6,'semester','2026-09-01 00:00:00','2030-12-31 23:59:59','cancelled');
    INSERT INTO shuttles (id, plate_no, route_name) VALUES (1,'JQA 1234','Campus Route A'),(2,'JQB 5678','Campus Route B');
    ");
}

// Module 2 (service alerts): SQLite copy of database/s3_alerts_schema.sql. Call after s3_test_schema().
function s3_test_alerts_schema(PDO $pdo): void {
    $pdo->exec("
    CREATE TABLE service_alerts (id INTEGER PRIMARY KEY AUTOINCREMENT, shuttle_id INTEGER NULL, alert_type TEXT, severity TEXT, title TEXT, message TEXT, delay_minutes INTEGER NULL, status TEXT DEFAULT 'active', created_at TEXT, resolved_at TEXT NULL);
    ");
}
