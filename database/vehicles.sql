-- UTCompass | Subsystem 2, Module 1: vehicles table (import this FIRST)
-- Owner: Ennabili Zineb
CREATE DATABASE IF NOT EXISTS utcompass CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE utcompass;

-- STUB: Subsystem 1 (Zeng Liting) owns the real vehicles table.
-- Merge columns with theirs when it exists; telemetry only needs vehicle_id + api_key_hash.
CREATE TABLE IF NOT EXISTS vehicles (
  vehicle_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  plate_no      VARCHAR(20) NOT NULL UNIQUE,
  name          VARCHAR(60) NOT NULL,
  api_key_hash  CHAR(64) NOT NULL,           -- SHA-256 of the device/simulator key
  is_active     TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Demo bus for the simulator (key: demo-key-bus01)
INSERT IGNORE INTO vehicles (plate_no, name, api_key_hash)
VALUES ('JPP1234', 'Demo Bus 01', SHA2('demo-key-bus01', 256));