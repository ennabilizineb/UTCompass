<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php';

try {
    $sql = "SELECT l.lot_id, l.lot_name, l.location, l.total_capacity,
                   COUNT(s.space_id) AS recorded_spaces,
                   COALESCE(SUM(s.status = 'Available'), 0) AS available_spaces,
                   COALESCE(SUM(s.status = 'Occupied'), 0) AS occupied_spaces,
                   COALESCE(SUM(s.status = 'Reserved'), 0) AS reserved_spaces
            FROM parking_lots l
            LEFT JOIN parking_spaces s ON s.lot_id = l.lot_id
            GROUP BY l.lot_id, l.lot_name, l.location, l.total_capacity
            ORDER BY l.lot_name";
    $lots = $pdo->query($sql)->fetchAll();
    foreach ($lots as &$lot) {
        foreach (['lot_id', 'total_capacity', 'recorded_spaces', 'available_spaces', 'occupied_spaces', 'reserved_spaces'] as $field) {
            $lot[$field] = (int) $lot[$field];
        }
    }
    unset($lot);
    echo json_encode(['success' => true, 'data' => $lots], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to retrieve parking data.']);
}
