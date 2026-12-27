CREATE TABLE IF NOT EXISTS drivers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  staff_id VARCHAR(30) NOT NULL UNIQUE,
  driver_name VARCHAR(100) NOT NULL,
  status ENUM('available','unavailable') NOT NULL DEFAULT 'available'
) ENGINE=InnoDB;
