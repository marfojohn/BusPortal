<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Music';
$activeTab = 'music';

$tracks = db()->query(
    'SELECT music_id, title, artist, album_name, track_number, filename, cover_image
     FROM music
     ORDER BY album_name IS NULL, album_name, track_number, created_at DESC'
)->fetchAll();

// Popularity-based: most-played tracks on this bus so far, from the `plays`
// aggregate counter table -- stays empty (and hidden) until plays exist.
$byId = array_column($tracks, null, 'music_id');
$popularTracks = [];
foreach (popular_music_ids(8) as $pid) {
    if (isset($byId[$pid])) {
        $popularTracks[] = $byId[$pid];
    }
}

/** One playable track row -- shared by the "Popular" strip and the full list below. */
function render_track_row(array $t): string {
    $pp = poster_style($t['title'] . '|' . $t['artist']);
    $sub = e($t['artist']) . (!empty($t['album_name']) ? ' · ' . e($t['album_name']) : '');
    $icon = !empty($t['cover_image'])
        ? '<span class="row-icon"><img src="uploads/covers/' . e($t['cover_image']) . '" alt="" loading="lazy"></span>'
        : '<span class="row-icon is-generated" style="' . e($pp['style']) . '">' . e($pp['initial']) . '</span>';

    return '<button type="button" class="rowitem track" role="listitem"'
        . ' data-src="uploads/music/' . e($t['filename']) . '"'
        . ' data-title="' . e($t['title']) . '"'
        . ' data-artist="' . $sub . '"'
        . ' data-cover="' . (!empty($t['cover_image']) ? 'uploads/covers/' . e($t['cover_image']) : '') . '"'
        . ' data-poster-bg="' . e($pp['style']) . '"'
        . ' data-poster-initial="' . e($pp['initial']) . '"'
        . ' data-id="' . (int) $t['music_id'] . '">'
        . $icon
        . '<span class="row-main"><span class="row-title" style="display:block;">' . e($t['title']) . '</span>'
        . '<span class="row-sub" style="display:block;">' . $sub . '</span></span>'
        . '</button>';
}

require __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Music</h1>
<p class="page-sub">Tap a track to play it. The player stays with you while you browse this page.</p>

<div class="browse-sticky">
  <div class="search-field mb-2">
    <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
    <input type="search" id="searchInput" data-search-type="music"
           aria-label="Search music" placeholder="What do you want to listen to?" autocomplete="off">
    <button type="button" class="search-clear" id="searchClear" aria-label="Clear search" hidden>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
    </button>
  </div>
</div>

<div id="searchResults" hidden></div>
<div id="searchEmpty" class="card empty" hidden>
  <div class="empty-title">No results</div>
  <div>Try a different title, artist, or album name.</div>
</div>

<div id="defaultContent">
<?php if (!$tracks): ?>
  <div class="card empty">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V6l10-2v11.5"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="15.5" r="2.5"/></svg>
    <div class="empty-title">No music on board yet</div>
    <div>The operator has not loaded music for this trip. Check the Movies section instead.</div>
  </div>
<?php else: ?>
  <?php if ($popularTracks): ?>
    <div class="section-head"><h2>Popular on this trip</h2></div>
    <div class="card rowlist mb-2" role="list">
      <?php foreach ($popularTracks as $t): ?>
        <?= render_track_row($t) ?>
      <?php endforeach; ?>
    </div>
    <div class="section-head"><h2>All music</h2></div>
  <?php endif; ?>
  <div class="card rowlist" role="list">
    <?php foreach ($tracks as $t): ?>
      <?= render_track_row($t) ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
</div>

<script src="assets/js/search.js?v=<?= asset_version('assets/js/search.js') ?>"></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
