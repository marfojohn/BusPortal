<?php
/**
 * Latest "important" announcement, for the popup every passenger page polls.
 * GET /announcement.php -> { id, title, excerpt } or { id: null } if none.
 * No admin session required — every connected phone polls this directly.
 */
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$hasCol = (bool) db()->query("SHOW COLUMNS FROM news LIKE 'is_important'")->fetchColumn();
if (!$hasCol) {
    echo json_encode(['id' => null]);
    exit;
}

$row = db()->query(
    'SELECT news_id, title, description FROM news WHERE is_important = 1 ORDER BY news_id DESC LIMIT 1'
)->fetch();

if (!$row) {
    echo json_encode(['id' => null]);
    exit;
}

echo json_encode([
    'id'      => (int) $row['news_id'],
    'title'   => $row['title'],
    'excerpt' => mb_strimwidth($row['description'], 0, 140, '…'),
]);
