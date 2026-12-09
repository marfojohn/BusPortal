<?php
require_once __DIR__ . '/config.php';

$name = trim((string) ($_GET['name'] ?? ''));
if ($name === '') {
    header('Location: movies.php');
    exit;
}

$stmt = db()->prepare(
    'SELECT video_id, title, season_number, episode_number, cover_image, duration
     FROM videos WHERE series_name = ?
     ORDER BY season_number IS NULL, season_number, episode_number IS NULL, episode_number, created_at'
);
$stmt->execute([$name]);
$episodes = $stmt->fetchAll();

if (!$episodes) {
    header('Location: movies.php');
    exit;
}

// Group by season so a multi-season show doesn't read as one long list.
$bySeason = [];
foreach ($episodes as $ep) {
    $s = $ep['season_number'] !== null ? (int) $ep['season_number'] : 0;
    $bySeason[$s][] = $ep;
}

$pageTitle = $name;
$activeTab = 'movies';
require __DIR__ . '/includes/header.php';
?>

<a class="backlink" href="movies.php">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
  All movies
</a>

<h1 class="page-title mt-1"><?= e($name) ?></h1>
<p class="page-sub"><?= count($episodes) ?> episode<?= count($episodes) === 1 ? '' : 's' ?> on board</p>

<?php foreach ($bySeason as $seasonNo => $list): ?>
  <section class="mt-2">
    <?php if (count($bySeason) > 1 || $seasonNo > 0): ?>
      <div class="section-head">
        <h2><?= $seasonNo > 0 ? 'Season ' . (int) $seasonNo : 'Episodes' ?></h2>
      </div>
    <?php endif; ?>

    <div class="card rowlist">
      <?php foreach ($list as $ep): ?>
        <a class="rowitem" data-video-id="<?= (int) $ep['video_id'] ?>" href="watch.php?id=<?= (int) $ep['video_id'] ?>">
          <?php if (!empty($ep['cover_image'])): ?>
            <span class="row-icon"><img src="uploads/covers/<?= e($ep['cover_image']) ?>" alt="" loading="lazy"></span>
          <?php elseif ($ep['episode_number'] !== null): ?>
            <span class="row-icon"><?= (int) $ep['episode_number'] ?></span>
          <?php else: $p = poster_style($ep['title']); ?>
            <span class="row-icon is-generated" style="<?= e($p['style']) ?>"><?= e($p['initial']) ?></span>
          <?php endif; ?>
          <span class="row-main">
            <span class="row-title" style="display:block;"><?= e($ep['title']) ?></span>
            <?php if ($ep['duration']): ?>
              <span class="row-sub" style="display:block;"><?= e($ep['duration']) ?></span>
            <?php endif; ?>
          </span>
          <span class="row-end watched-flag">Play</span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
