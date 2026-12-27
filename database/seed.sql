USE utcompass_s1_demo;
INSERT INTO routes (id, route_name, description) VALUES
  (1, 'Campus Route A', 'Demo route A'),
  (2, 'Campus Route B', 'Demo route B')
ON DUPLICATE KEY UPDATE route_name = VALUES(route_name), description = VALUES(description);
INSERT INTO bus_stops (id, stop_name) VALUES
  (1, 'Stop A'), (2, 'Stop B'), (3, 'Stop C'),
  (4, 'Stop D'), (5, 'Stop E'), (6, 'Stop F')
ON DUPLICATE KEY UPDATE stop_name = VALUES(stop_name);
INSERT INTO route_stops (route_id, stop_id, stop_order) VALUES
  (1,1,1),(1,2,2),(1,3,3),
  (2,4,1),(2,5,2),(2,6,3)
ON DUPLICATE KEY UPDATE stop_id = VALUES(stop_id);
