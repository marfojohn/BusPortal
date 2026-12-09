<?php
/**
 * Search API for the passenger portal.
 * GET /search.php?q=...&type=all|movies|music
 * Returns JSON. No admin session required — passengers call this directly.
 */
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$q = trim((string) ($_GET['q'] ?? ''));
$type = (string) ($_GET['type'] ?? 'all');
if (!in_array($type, ['all', 'movies', 'music'], true)) {
    $type = 'all';
}

if (mb_strlen($q) < 2) {
    echo json_encode(['query' => $q, 'movies' => [], 'music' => [], 'has_results' => false]);
    exit;
}

// Escape LIKE's own wildcard characters so a passenger typing "50%" or "a_b"
// searches for that literal text instead of a pattern. MySQL/MariaDB use
// backslash as the default LIKE escape character.
$escaped = addcslashes($q, '%_\\');
$like = '%' . $escaped . '%';

$movies = [];
if ($type === 'all' || $type === 'movies') {
    $stmt = db()->prepare(
        'SELECT video_id, title, category, series_name, season_number, episode_number, cover_image, duration
         FROM videos
         WHERE title LIKE ? OR category LIKE ? OR series_name LIKE ?
         ORDER BY title
         LIMIT 30'
    );
    $stmt->execute([$like, $like, $like]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $meta = $r['series_name']
            ? $r['series_name'] . ($r['episode_number'] !== null ? ' · Ep ' . (int) $r['episode_number'] : '')
            : $r['category'];
        $movies[] = [
            'id'    => (int) $r['video_id'],
            'title' => $r['title'],
            'meta'  => $meta,
            'cover' => $r['cover_image'],
            'href'  => 'watch.php?id=' . (int) $r['video_id'],
        ];
    }
}

$music = [];
if ($type === 'all' || $type === 'music') {
    $stmt = db()->prepare(
        'SELECT music_id, title, artist, album_name, filename, cover_image
         FROM music
         WHERE title LIKE ? OR artist LIKE ? OR album_name LIKE ?
         ORDER BY title
         LIMIT 30'
    );
    $stmt->execute([$like, $like, $like]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $music[] = [
            'id'     => (int) $r['music_id'],
            'title'  => $r['title'],
            'artist' => $r['artist'],
            'album'  => $r['album_name'],
            'cover'  => $r['cover_image'],
            'src'    => 'uploads/music/' . $r['filename'],
        ];
    }
}

echo json_encode([
    'query'       => $q,
    'movies'      => $movies,
    'music'       => $music,
    'has_results' => (count($movies) + count($music)) > 0,
]);
