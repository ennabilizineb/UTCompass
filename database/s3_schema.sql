-- UTCompass | Subsystem 3 | Sprint 1: Passenger Check-in & Pass Verification
-- Import first (phpMyAdmin > Import). Safe to re-run: nothing is dropped.
CREATE DATABASE IF NOT EXISTS utcompass_s3_demo
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE utcompass_s3_demo;

CREATE TABLE IF NOT EXISTS passengers (
  id INT PRIMARY KEY AUTO_INCREMENT,
  matric_no VARCHAR(20) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS passes (
  id INT PRIMARY KEY AUTO_INCREMENT,
  pass_code VARCHAR(30) NOT NULL UNIQUE,
  passenger_id INT NOT NULL,
  pass_type ENUM('semester','monthly','single') NOT NULL DEFAULT 'semester',
  valid_from DATETIME NOT NULL,
  valid_to DATETIME NOT NULL,
  status ENUM('active','suspended','cancelled') NOT NULL DEFAULT 'active',
  CONSTRAINT fk_passes_passenger FOREIGN KEY (passenger_id) REFERENCES passengers(id)
) ENGINE=InnoDB;

-- Own shuttle list for the check-in dropdown. At Sprint 4 integration, map it to Subsystem 2's vehicles table.
CREATE TABLE IF NOT EXISTS shuttles (
  id INT PRIMARY KEY AUTO_INCREMENT,
  plate_no VARCHAR(15) NOT NULL UNIQUE,
  route_name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- Every attempt is logged (success or rejected). Later sprints (analytics) read this table.
CREATE TABLE IF NOT EXISTS checkins (
  id INT PRIMARY KEY AUTO_INCREMENT,
  pass_id INT NULL,
  pass_code_entered VARCHAR(30) NOT NULL,
  shuttle_id INT NOT NULL,
  checkin_time DATETIME NOT NULL,
  result ENUM('success','rejected') NOT NULL,
  reason_code VARCHAR(30) NOT NULL,
  reason VARCHAR(100) NOT NULL,
  KEY idx_checkin_time (checkin_time),
  KEY idx_pass_shuttle (pass_id, shuttle_id, checkin_time),
  CONSTRAINT fk_checkins_pass FOREIGN KEY (pass_id) REFERENCES passes(id),
  CONSTRAINT fk_checkins_shuttle FOREIGN KEY (shuttle_id) REFERENCES shuttles(id)
) ENGINE=InnoDB;
