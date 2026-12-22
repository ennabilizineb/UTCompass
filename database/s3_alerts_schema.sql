-- UTCompass | Subsystem 3 | Sprint 2: Service Disruption & Delay Alerts
-- Import AFTER database/s3_schema.sql (it needs the shuttles table). Safe to re-run: nothing is dropped.
USE utcompass_s3_demo;

-- One row per alert. shuttle_id NULL means the alert applies to every shuttle.
CREATE TABLE IF NOT EXISTS service_alerts (
  id INT PRIMARY KEY AUTO_INCREMENT,
  shuttle_id INT NULL,
  alert_type ENUM('delay','disruption','route_change') NOT NULL,
  severity ENUM('info','warning','critical') NOT NULL DEFAULT 'info',
  title VARCHAR(120) NOT NULL,
  message VARCHAR(500) NOT NULL,
  delay_minutes INT NULL,
  status ENUM('active','resolved') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL,
  resolved_at DATETIME NULL,
  KEY idx_alert_status (status, created_at),
  KEY idx_alert_shuttle (shuttle_id, status),
  CONSTRAINT fk_alerts_shuttle FOREIGN KEY (shuttle_id) REFERENCES shuttles(id)
) ENGINE=InnoDB;
