-- UTCompass | Subsystem 4 | Space Allocation (UC11)
-- Run parking_database.sql first. Select utcompass_parking before importing.
-- Existing tables and records are left unchanged. This is a fresh-install script.
CREATE TABLE IF NOT EXISTS parking_reservations (
    reservation_id INT NOT NULL AUTO_INCREMENT,
    space_id INT NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    vehicle_number VARCHAR(30) NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    reservation_status ENUM('Confirmed','Cancelled') NULL DEFAULT 'Confirmed',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (reservation_id),
    INDEX idx_parking_space_period (space_id, reservation_status, start_time, end_time),
    CONSTRAINT fk_parking_reservations_space FOREIGN KEY (space_id)
        REFERENCES parking_spaces (space_id) ON DELETE RESTRICT,
    CONSTRAINT chk_parking_period CHECK (end_time > start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
