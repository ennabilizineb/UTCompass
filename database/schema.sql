CREATE DATABASE IF NOT EXISTS utcompass_s1_demo
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE utcompass_s1_demo;

CREATE TABLE IF NOT EXISTS routes (
  id INT PRIMARY KEY AUTO_INCREMENT,
  route_name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bus_stops (
  id INT PRIMARY KEY AUTO_INCREMENT,
  stop_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS route_stops (
  route_id INT NOT NULL,
  stop_id INT NOT NULL,
  stop_order INT NOT NULL,
  PRIMARY KEY (route_id, stop_order),
  UNIQUE KEY uq_route_stop (route_id, stop_id),
  CONSTRAINT fk_rs_route FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE,
  CONSTRAINT fk_rs_stop FOREIGN KEY (stop_id) REFERENCES bus_stops(id)
) ENGINE=InnoDB;
