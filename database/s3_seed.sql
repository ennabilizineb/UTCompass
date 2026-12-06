-- UTCompass | Subsystem 3 | Sprint 1 demo data (fake). Import after schema.sql. Safe to re-run.
USE utcompass_s3_demo;

INSERT INTO passengers (id, matric_no, full_name) VALUES
  (1, 'A24DEMO001', 'Demo Student One'),
  (2, 'A24DEMO002', 'Demo Student Two'),
  (3, 'A24DEMO003', 'Demo Student Three'),
  (4, 'A24DEMO004', 'Demo Student Four'),
  (5, 'A24DEMO005', 'Demo Student Five'),
  (6, 'A24DEMO006', 'Demo Student Six')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

INSERT INTO passes (id, pass_code, passenger_id, pass_type, valid_from, valid_to, status) VALUES
  (1, 'UTC-1001', 1, 'semester', '2026-09-01 00:00:00', '2030-12-31 23:59:59', 'active'),
  (2, 'UTC-1002', 2, 'monthly',  '2026-09-01 00:00:00', '2026-09-30 23:59:59', 'active'),
  (3, 'UTC-1003', 3, 'semester', '2026-09-01 00:00:00', '2030-12-31 23:59:59', 'suspended'),
  (4, 'UTC-1004', 4, 'single',   '2026-09-01 00:00:00', '2030-12-31 23:59:59', 'active'),
  (5, 'UTC-1005', 5, 'semester', '2030-01-01 00:00:00', '2030-12-31 23:59:59', 'active'),
  (6, 'UTC-1006', 6, 'semester', '2026-09-01 00:00:00', '2030-12-31 23:59:59', 'cancelled')
ON DUPLICATE KEY UPDATE pass_code = VALUES(pass_code), status = VALUES(status),
                        valid_from = VALUES(valid_from), valid_to = VALUES(valid_to);

INSERT INTO shuttles (id, plate_no, route_name) VALUES
  (1, 'JQA 1234', 'Campus Route A'),
  (2, 'JQB 5678', 'Campus Route B')
ON DUPLICATE KEY UPDATE route_name = VALUES(route_name);
