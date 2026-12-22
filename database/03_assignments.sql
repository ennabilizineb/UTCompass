CREATE TABLE IF NOT EXISTS route_assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  route_id INT NOT NULL,
  vehicle_id INT NOT NULL,
  driver_id INT NOT NULL,
  assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_active_vehicle (vehicle_id),
  UNIQUE KEY uq_active_driver (driver_id),
  CONSTRAINT fk_assignment_route FOREIGN KEY (route_id) REFERENCES routes(id),
  CONSTRAINT fk_assignment_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
  CONSTRAINT fk_assignment_driver FOREIGN KEY (driver_id) REFERENCES drivers(id)
) ENGINE=InnoDB;
