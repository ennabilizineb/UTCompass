-- UTCompass | Subsystem 2, Module 1: GPS records tables (import AFTER vehicles.sql)
-- Owner: Ennabili Zineb
USE utcompass;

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