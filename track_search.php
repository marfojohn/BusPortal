<?php
/**
 * Fire-and-forget analytics logging for passenger searches.
 * POST /track_search.php with JSON body: { query, type, has_results }
 * Never blocks or errors out loudly — a failed log should never affect
 * the passenger's actual search experience.
 */
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = [];
}

$query = trim((string) ($data['query'] ?? ($_POST['query'] ?? '')));
$type  = (string) ($data['type'] ?? ($_POST['type'] ?? 'all'));
$hasResults = !empty($data['has_results']);

if (!in_array($type, ['all', 'movies', 'music'], true)) {
    $type = 'all';
}

$query = mb_substr($query, 0, 200);

if (mb_strlen($query) < 2) {
    echo json_encode(['ok' => false]);
    exit;
}

try {
    $stmt = db()->prepare(
        'INSERT INTO search_analytics (query, search_type, count, has_results, first_searched, last_searched)
         VALUES (?, ?, 1, ?, NOW(), NOW())
         ON DUPLICATE KEY UPDATE count = count + 1, has_results = VALUES(has_results), last_searched = NOW()'
    );
    $stmt->execute([$query, $type, $hasResults ? 1 : 0]);
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    // If search_analytics doesn't exist yet (migration not run), fail quietly.
    echo json_encode(['ok' => false]);
}
