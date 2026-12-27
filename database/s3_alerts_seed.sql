-- UTCompass | Subsystem 3 | Sprint 2 demo alerts (fake). Import after s3_alerts_schema.sql. Safe to re-run.
USE utcompass_s3_demo;

INSERT INTO service_alerts (id, shuttle_id, alert_type, severity, title, message, delay_minutes, status, created_at, resolved_at) VALUES
  (1, 1,    'delay',        'warning',  'Route A running late',        'Heavy traffic near the main gate. Expect a short wait at all stops.', 15,   'active',   NOW() - INTERVAL 40 MINUTE, NULL),
  (2, 2,    'disruption',   'critical', 'Route B shuttle breakdown',   'JQB 5678 is out of service. A replacement shuttle is on the way.',    NULL, 'active',   NOW() - INTERVAL 20 MINUTE, NULL),
  (3, NULL, 'route_change', 'info',     'Library stop closed today',   'All shuttles skip the Library stop today because of road works.',     NULL, 'active',   NOW() - INTERVAL 3 HOUR,    NULL),
  (4, 1,    'delay',        'info',     'Morning delay cleared',       'The earlier delay on Route A has been cleared.',                      5,    'resolved', NOW() - INTERVAL 1 DAY,     NOW() - INTERVAL 23 HOUR)
ON DUPLICATE KEY UPDATE title = VALUES(title), message = VALUES(message), severity = VALUES(severity);
