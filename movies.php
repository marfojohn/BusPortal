<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Movies';
$activeTab = 'movies';

$rows = db()->query(
    'SELECT video_id, title, category, series_name, season_number, episode_number, cover_image, duration
     FROM videos ORDER BY created_at DESC'
)->fetchAll();

// Episodes collapse into one card per series; everything else stays a normal tile.
$singles = [];
$series  = [];
foreach ($rows as $r) {
    $name = trim((string) ($r['series_name'] ?? ''));
    if ($name === '') {
        $singles[] = $r;
        continue;
    }
    if (!isset($series[$name])) {
        // Category is taken from the first episode seen and assumed to hold
        // for the whole series, the same way its cover art is picked below.
        $series[$name] = ['name' => $name, 'count' => 0, 'cover' => null, 'category' => $r['category']];
    }
    $series[$name]['count']++;
    if ($series[$name]['cover'] === null && !empty($r['cover_image'])) {
        $series[$name]['cover'] = $r['cover_image'];
    }
}

// Category filter pills: only worth showing once there's more than one
// category to choose between.
$categories = array_values(array_unique(array_filter(array_column($rows, 'category'))));
sort($categories);

// Popularity-based: most-played videos on this bus so far. Backed by the
// `plays` aggregate counter table -- no per-passenger history involved --
// so this stays empty (and hidden) until the migration is run and a few
// plays have happened.
$byId = array_column($rows, null, 'video_id');
$popular = [];
foreach (popular_video_ids(8) as $pid) {
    if (isset($byId[$pid])) {
        $popular[] = $byId[$pid];
    }
}

require __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Movies</h1>
<p class="page-sub">Tap anything to start watching. It streams from the bus, not the internet.</p>

<div class="browse-sticky">
  <div class="search-field mb-2">
    <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
    <input type="search" id="searchInput" data-search-type="movies"
           aria-label="Search movies" placeholder="What do you want to watch?" autocomplete="off">
    <button type="button" class="search-clear" id="searchClear" aria-label="Clear search" hidden>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
    </button>
  </div>

  <?php if (count($categories) > 1): ?>
  <div class="cat-pills" id="categoryPills" role="tablist" aria-label="Filter by category">
    <button type="button" class="pill active" data-filter="all" role="tab" aria-selected="true">All</button>
    <?php foreach ($categories as $cat): ?>
      <button type="button" class="pill" data-filter="<?= e($cat) ?>" role="tab" aria-selected="false"><?= e($cat) ?></button>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<div id="searchResults" hidden></div>
<div id="searchEmpty" class="card empty" hidden>
  <div class="empty-title">No results</div>
  <div>Try a different title, category, or series name.</div>
</div>

<div id="defaultContent">
<?php if (!$rows): ?>
  <div class="card empty">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M10 9.5v5l4.5-2.5Z"/></svg>
    <div class="empty-title">No movies on board yet</div>
    <div>The operator has not loaded movies for this trip. Check the Music and News sections instead.</div>
  </div>
<?php else: ?>
  <?php if ($popular): ?>
    <section data-filter-section>
      <div class="section-head"><h2>Popular on this trip</h2></div>
      <div class="media-grid">
        <?php foreach ($popular as $v): ?>
          <a class="media-card" data-video-id="<?= (int) $v['video_id'] ?>" data-category="<?= e($v['category']) ?>" href="watch.php?id=<?= (int) $v['video_id'] ?>">
            <?php if (!empty($v['cover_image'])): ?>
              <div class="media-thumb">
                <img src="uploads/covers/<?= e($v['cover_image']) ?>" alt="" loading="lazy">
                <span class="watched-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>Watched</span>
                <span class="play-badge"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg></span>
              </div>
            <?php else: $p = poster_style($v['title']); ?>
              <div class="media-thumb is-generated" style="<?= e($p['style']) ?>">
                <span class="poster-initial"><?= e($p['initial']) ?></span>
                <span class="watched-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>Watched</span>
                <span class="play-badge"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg></span>
              </div>
            <?php endif; ?>
            <div class="title"><?= e($v['title']) ?></div>
            <div class="meta"><?= e($v['category']) ?><?= $v['duration'] ? ' · ' . e($v['duration']) : '' ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($singles): ?>
    <section<?= ($series || $popular) ? ' class="mt-2"' : '' ?> data-filter-section>
      <?php if ($series || $popular): ?><div class="section-head"><h2>Movies</h2></div><?php endif; ?>
      <div class="media-grid">
        <?php foreach ($singles as $v): ?>
          <a class="media-card" data-video-id="<?= (int) $v['video_id'] ?>" data-category="<?= e($v['category']) ?>" href="watch.php?id=<?= (int) $v['video_id'] ?>">
            <?php if (!empty($v['cover_image'])): ?>
              <div class="media-thumb">
                <img src="uploads/covers/<?= e($v['cover_image']) ?>" alt="" loading="lazy">
                <span class="watched-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>Watched</span>
                <span class="play-badge"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg></span>
              </div>
            <?php else: $p = poster_style($v['title']); ?>
              <div class="media-thumb is-generated" style="<?= e($p['style']) ?>">
                <span class="poster-initial"><?= e($p['initial']) ?></span>
                <span class="watched-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>Watched</span>
                <span class="play-badge"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg></span>
              </div>
            <?php endif; ?>
            <div class="title"><?= e($v['title']) ?></div>
            <div class="meta"><?= e($v['category']) ?><?= $v['duration'] ? ' · ' . e($v['duration']) : '' ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($series): ?>
    <section data-filter-section>
      <div class="section-head"><h2>Series</h2></div>
      <div class="media-grid">
        <?php foreach ($series as $s): ?>
          <a class="media-card" data-category="<?= e($s['category']) ?>" href="series.php?name=<?= urlencode($s['name']) ?>">
            <?php if ($s['cover']): ?>
              <div class="media-thumb">
                <img src="uploads/covers/<?= e($s['cover']) ?>" alt="" loading="lazy">
                <span class="stack-badge"><?= (int) $s['count'] ?> eps</span>
              </div>
            <?php else: $p = poster_style($s['name']); ?>
              <div class="media-thumb is-generated" style="<?= e($p['style']) ?>">
                <span class="poster-initial"><?= e($p['initial']) ?></span>
                <span class="stack-badge"><?= (int) $s['count'] ?> eps</span>
              </div>
            <?php endif; ?>
            <div class="title"><?= e($s['name']) ?></div>
            <div class="meta"><?= (int) $s['count'] ?> episode<?= $s['count'] === 1 ? '' : 's' ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

<?php endif; ?>
</div>

<script src="assets/js/search.js?v=<?= asset_version('assets/js/search.js') ?>"></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
