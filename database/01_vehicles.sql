CREATE TABLE IF NOT EXISTS vehicles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  plate_number VARCHAR(30) NOT NULL UNIQUE,
  capacity INT NOT NULL,
  status ENUM('available','unavailable') NOT NULL DEFAULT 'available'
) ENGINE=InnoDB;
