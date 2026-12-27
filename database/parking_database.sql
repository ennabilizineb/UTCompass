-- UTCompass Parking Lot Monitoring database
-- Safe to import into the local utcompass_parking database.
-- Existing tables are retained. Demo rows are inserted only when their names/codes do not exist.

CREATE DATABASE IF NOT EXISTS utcompass_parking
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE utcompass_parking;

CREATE TABLE IF NOT EXISTS parking_lots (
    lot_id INT AUTO_INCREMENT PRIMARY KEY,
    lot_name VARCHAR(100) NOT NULL,
    location VARCHAR(255) NOT NULL,
    total_capacity INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS parking_spaces (
    space_id INT AUTO_INCREMENT PRIMARY KEY,
    lot_id INT NOT NULL,
    space_code VARCHAR(30) NOT NULL,
    status ENUM('Available', 'Occupied', 'Reserved') NOT NULL DEFAULT 'Available',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE (lot_id, space_code),
    CONSTRAINT fk_parking_spaces_lot FOREIGN KEY (lot_id)
        REFERENCES parking_lots(lot_id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO parking_lots (lot_name, location, total_capacity)
SELECT 'Demo Parking Lot A', 'UTM Campus - Demo Location A', 4
WHERE NOT EXISTS (SELECT 1 FROM parking_lots WHERE lot_name = 'Demo Parking Lot A');

INSERT INTO parking_lots (lot_name, location, total_capacity)
SELECT 'Demo Parking Lot B', 'UTM Campus - Demo Location B', 4
WHERE NOT EXISTS (SELECT 1 FROM parking_lots WHERE lot_name = 'Demo Parking Lot B');

INSERT INTO parking_spaces (lot_id, space_code, status)
SELECT l.lot_id, sample.space_code, sample.status
FROM parking_lots l
JOIN (
    SELECT 'Demo Parking Lot A' AS lot_name, 'A01' AS space_code, 'Occupied' AS status UNION ALL
    SELECT 'Demo Parking Lot A', 'A02', 'Available' UNION ALL
    SELECT 'Demo Parking Lot A', 'A03', 'Occupied' UNION ALL
    SELECT 'Demo Parking Lot A', 'A04', 'Reserved' UNION ALL
    SELECT 'Demo Parking Lot B', 'B01', 'Available' UNION ALL
    SELECT 'Demo Parking Lot B', 'B02', 'Available' UNION ALL
    SELECT 'Demo Parking Lot B', 'B03', 'Occupied' UNION ALL
    SELECT 'Demo Parking Lot B', 'B04', 'Available'
) AS sample ON sample.lot_name = l.lot_name
WHERE NOT EXISTS (
    SELECT 1 FROM parking_spaces existing
    WHERE existing.lot_id = l.lot_id AND existing.space_code = sample.space_code
);
