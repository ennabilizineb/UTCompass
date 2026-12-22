-- UTCompass | Subsystem 2, Module 1: Telemetry Ingestion & Data Smoothing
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

-- Every point received is kept for audit, including rejected ones.
CREATE TABLE IF NOT EXISTS gps_raw (
  raw_id        BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vehicle_id    INT UNSIGNED NOT NULL,
  lat           DECIMAL(9,6) NOT NULL,
  lng           DECIMAL(9,6) NOT NULL,
  speed_kmh     DECIMAL(5,1) NULL,
  accuracy_m    DECIMAL(6,1) NULL,
  recorded_at   DATETIME(3) NOT NULL,        -- device time, UTC
  received_at   DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  status        ENUM('accepted','rejected') NOT NULL,
  reject_reason VARCHAR(40) NULL,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id),
  INDEX idx_raw_vehicle_time (vehicle_id, recorded_at)
) ENGINE=InnoDB;

-- Cleaned track history (used later by the ETA engine and analytics).
CREATE TABLE IF NOT EXISTS gps_smoothed (
  smoothed_id   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  raw_id        BIGINT UNSIGNED NOT NULL,
  vehicle_id    INT UNSIGNED NOT NULL,
  lat           DECIMAL(9,6) NOT NULL,
  lng           DECIMAL(9,6) NOT NULL,
  speed_kmh     DECIMAL(5,1) NULL,
  heading_deg   DECIMAL(5,1) NULL,
  recorded_at   DATETIME(3) NOT NULL,
  FOREIGN KEY (raw_id) REFERENCES gps_raw(raw_id),
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id),
  INDEX idx_smooth_vehicle_time (vehicle_id, recorded_at)
) ENGINE=InnoDB;

-- One row per bus: the latest smoothed position. Fast read for the live map.
CREATE TABLE IF NOT EXISTS bus_live_position (
  vehicle_id    INT UNSIGNED PRIMARY KEY,
  lat           DECIMAL(9,6) NOT NULL,
  lng           DECIMAL(9,6) NOT NULL,
  speed_kmh     DECIMAL(5,1) NULL,
  heading_deg   DECIMAL(5,1) NULL,
  recorded_at   DATETIME(3) NOT NULL,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id)
) ENGINE=InnoDB;

-- Demo bus for the simulator (key: demo-key-bus01)
INSERT IGNORE INTO vehicles (plate_no, name, api_key_hash)
VALUES ('JPP1234', 'Demo Bus 01', SHA2('demo-key-bus01', 256));