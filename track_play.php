<?php
/**
 * Fire-and-forget analytics logging for content plays -- powers the
 * popularity-based half of the recommender (see includes/functions.php).
 * POST /track_play.php with JSON body: { type: 'movie'|'music', id }
 * Never blocks or errors out loudly -- a failed log should never affect
 * the passenger's actual playback.
 */
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = [];
}

$type = (string) ($data['type'] ?? '');
$id = (int) ($data['id'] ?? 0);

if (!in_array($type, ['movie', 'music'], true) || $id <= 0) {
    echo json_encode(['ok' => false]);
    exit;
}

try {
    $stmt = db()->prepare(
        'INSERT INTO plays (content_type, content_id, play_count, first_played, last_played)
         VALUES (?, ?, 1, NOW(), NOW())
         ON DUPLICATE KEY UPDATE play_count = play_count + 1, last_played = NOW()'
    );
    $stmt->execute([$type, $id]);
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    // If plays doesn't exist yet (migration not run), fail quietly.
    echo json_encode(['ok' => false]);
}
