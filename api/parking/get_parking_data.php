<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php';

try {
    require_once __DIR__ . '/../../api/parking/allocation.php';
    [$lots, $spaces] = parkingOverview($pdo);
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
