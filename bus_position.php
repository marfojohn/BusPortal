<?php
/**
 * Live bus position for the passenger portal.
 * GET /bus_position.php -> { stop_id, status }
 * No admin session required — every connected phone polls this directly.
 * Position is set by the operator in admin/route.php, not GPS: there's no
 * location hardware on the bus, so this is the honest, simple alternative —
 * it just travels the same route line the operator already maintains.
 */
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$stopId = (int) (setting('current_stop_id', '0'));
$status = setting('bus_status', 'at_stop');
if (!in_array($status, ['at_stop', 'in_transit'], true)) {
    $status = 'at_stop';
}

// Fall back to the first stop if the operator has never set a position yet.
if ($stopId <= 0) {
    $stopId = (int) (db()->query('SELECT stop_id FROM route_stops ORDER BY sort_order LIMIT 1')->fetchColumn() ?: 0);
}

echo json_encode(['stop_id' => $stopId, 'status' => $status]);
