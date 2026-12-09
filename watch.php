<?php
require_once __DIR__ . '/config.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM videos WHERE video_id = ?');
$stmt->execute([$id]);
$video = $stmt->fetch();

if (!$video) {
    flash('That movie could not be found. It may have been removed.', 'error');
    header('Location: movies.php');
    exit;
}

$pageTitle = $video['title'];
$activeTab = 'movies';

// If this is an episode, find what comes next so viewers aren't sent back to browse.
$seriesName = trim((string) ($video['series_name'] ?? ''));
$nextEp = null;
if ($seriesName !== '') {
    $n = db()->prepare(
        'SELECT video_id, title, episode_number FROM videos
         WHERE series_name = ?
           AND (season_number, episode_number) > (?, ?)
         ORDER BY season_number, episode_number LIMIT 1'
    );
    $n->execute([
        $seriesName,
        (int) ($video['season_number'] ?? 1),
        (int) ($video['episode_number'] ?? 0),
    ]);
    $nextEp = $n->fetch() ?: null;
}

// Build the "more to watch" strip: standalone movies plus one tile per other
// series, rather than every episode of every series as a separate card.
// Candidates are ranked by similar_videos() -- shared category and title
// keywords against the video playing now, with each candidate's own play
// count only as a tiebreaker -- instead of just "most recently added".
$MORE_LIMIT = 4;

$pool = db()->prepare(
    'SELECT video_id, title, category, series_name, cover_image, duration
     FROM videos WHERE video_id <> ? ORDER BY created_at DESC'
);
$pool->execute([$id]);

$candidates = [];
$seenSeries = [];
foreach ($pool->fetchAll() as $row) {
    $rowSeries = trim((string) ($row['series_name'] ?? ''));

    if ($rowSeries !== '') {
        // Episodes of what's already playing belong on the series page, not here.
        if ($rowSeries === $seriesName || isset($seenSeries[$rowSeries])) {
            continue;
        }
        $seenSeries[$rowSeries] = true;
        $candidates[] = [
            'kind'      => 'series',
            'label'     => $rowSeries,
            'meta'      => 'Series',
            'href'      => 'series.php?name=' . urlencode($rowSeries),
            'cover'     => $row['cover_image'],
            'title'     => $rowSeries,
            'category'  => $row['category'],
            'video_id'  => $row['video_id'],
        ];
    } else {
        $candidates[] = [
            'kind'      => 'movie',
            'label'     => $row['title'],
            'meta'      => $row['category'],
            'href'      => 'watch.php?id=' . (int) $row['video_id'],
            'cover'     => $row['cover_image'],
            'title'     => $row['title'],
            'category'  => $row['category'],
            'video_id'  => $row['video_id'],
        ];
    }
}

$more = similar_videos($video, $candidates, $MORE_LIMIT);

require __DIR__ . '/includes/header.php';
?>

<section class="mt-2">
  <div class="player-shell" data-video-id="<?= (int) $video['video_id'] ?>">
    <video preload="metadata" playsinline>
      <source src="uploads/videos/<?= e($video['filename']) ?>">
      Your browser cannot play this video format.
    </video>
    <button type="button" class="player-rotate" aria-label="Rotate to landscape">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="16" rx="2"/><path d="M11 22h2M4 9v2a2 2 0 0 0 2 2h1M20 9v2a2 2 0 0 1-2 2h-1"/></svg>
    </button>
    <div class="player-spinner"><div class="spinner-ring"></div></div>

    <div class="vp-tap-zone vp-tap-zone-back" data-vp="tapback" aria-hidden="true">
      <div class="vp-seek-flash" data-vp="flash-back">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6l-6 6 6 6"/><path d="M12 6l-6 6 6 6"/></svg>
        <span data-vp="flash-n">10</span> seconds
      </div>
    </div>
    <div class="vp-tap-zone vp-tap-zone-fwd" data-vp="tapfwd" aria-hidden="true">
      <div class="vp-seek-flash" data-vp="flash-fwd">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6l6 6-6 6"/><path d="M12 6l6 6-6 6"/></svg>
        <span data-vp="flash-n">10</span> seconds
      </div>
    </div>

    <div class="vp-controls" data-vp="controls">
      <div class="vp-seek-row">
        <span class="vp-time" data-vp="elapsed">0:00</span>
        <div class="vp-seek" data-vp="seek" role="slider" tabindex="0" aria-label="Seek" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
          <div class="vp-seek-fill" data-vp="fill"></div>
          <div class="vp-seek-handle" data-vp="handle"></div>
        </div>
        <span class="vp-time vp-remaining" data-vp="remaining">-0:00</span>
      </div>
      <div class="vp-row">
        <button type="button" class="vp-btn vp-skip" data-vp="back10" aria-label="Back 10 seconds">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 5V1L7 6l5 5V7c3.31 0 6 2.69 6 6s-2.69 6-6 6-6-2.69-6-6H4c0 4.42 3.58 8 8 8s8-3.58 8-8-3.58-8-8-8z"/></svg>
          <span class="vp-skip-n">10</span>
        </button>
        <button type="button" class="vp-btn vp-btn-lg" data-vp="play" aria-label="Play or pause">
          <svg data-vp="icon-play" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg>
          <svg data-vp="icon-pause" viewBox="0 0 24 24" fill="currentColor" style="display:none;"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
        </button>
        <button type="button" class="vp-btn vp-skip" data-vp="fwd10" aria-label="Forward 10 seconds">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 5V1l5 5-5 5V7c-3.31 0-6 2.69-6 6s2.69 6 6 6 6-2.69 6-6h2c0 4.42-3.58 8-8 8s-8-3.58-8-8 3.58-8 8-8z"/></svg>
          <span class="vp-skip-n">10</span>
        </button>
        <div class="vp-speed">
          <button type="button" class="vp-btn" data-vp="speed-toggle" aria-label="Playback speed">
            <span class="vp-speed-label" data-vp="speed-label">1x</span>
          </button>
          <div class="vp-speed-menu" data-vp="speed-menu">
            <button type="button" data-speed="0.5">0.5x</button>
            <button type="button" data-speed="0.75">0.75x</button>
            <button type="button" class="active" data-speed="1">Normal</button>
            <button type="button" data-speed="1.25">1.25x</button>
            <button type="button" data-speed="1.5">1.5x</button>
            <button type="button" data-speed="2">2x</button>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php if ($seriesName !== ''): ?>
    <a class="backlink" href="series.php?name=<?= urlencode($seriesName) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
      <?= e($seriesName) ?>
    </a>
  <?php endif; ?>

  <h1 class="page-title mt-1" style="font-size:21px;"><?= e($video['title']) ?></h1>
  <p class="muted small mt-0">
    <?php if ($seriesName !== '' && $video['episode_number'] !== null): ?>
      <?= $video['season_number'] !== null ? 'Season ' . (int) $video['season_number'] . ' · ' : '' ?>Episode <?= (int) $video['episode_number'] ?>
    <?php else: ?>
      <?= e($video['category']) ?>
    <?php endif; ?>
    <?= $video['duration'] ? ' · ' . e($video['duration']) : '' ?>
  </p>

  <?php if ($nextEp): ?>
    <a class="btn btn-primary btn-block mt-1" data-vp="next-episode" href="watch.php?id=<?= (int) $nextEp['video_id'] ?>">
      Next: <?= e($nextEp['title']) ?>
    </a>
  <?php endif; ?>
</section>

<?php if ($more): ?>
<section>
  <div class="section-head">
    <h2>More to watch</h2>
    <a href="movies.php">See all</a>
  </div>
  <div class="media-grid">
    <?php foreach ($more as $m): ?>
      <a class="media-card" href="<?= e($m['href']) ?>">
        <?php if (!empty($m['cover'])): ?>
          <div class="media-thumb">
            <img src="uploads/covers/<?= e($m['cover']) ?>" alt="" loading="lazy">
            <span class="play-badge"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg></span>
          </div>
        <?php else: $p = poster_style($m['label']); ?>
          <div class="media-thumb is-generated" style="<?= e($p['style']) ?>">
            <span class="poster-initial"><?= e($p['initial']) ?></span>
            <span class="play-badge"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg></span>
          </div>
        <?php endif; ?>
        <div class="title"><?= e($m['label']) ?></div>
        <div class="meta"><?= e($m['meta']) ?></div>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
