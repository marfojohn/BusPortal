<?php
require_once __DIR__ . '/../config.php';
require_admin();

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';

$counts = [
    'videos'   => (int) db()->query('SELECT COUNT(*) FROM videos')->fetchColumn(),
    'music'    => (int) db()->query('SELECT COUNT(*) FROM music')->fetchColumn(),
    'news'     => (int) db()->query('SELECT COUNT(*) FROM news')->fetchColumn(),
    'adverts'  => (int) db()->query('SELECT COUNT(*) FROM advertisements WHERE end_date >= CURDATE()')->fetchColumn(),
];

$used = uploads_size();
$diskFree = @disk_free_space(UPLOAD_DIR) ?: 0;
$diskTotal = @disk_total_space(UPLOAD_DIR) ?: 0;
$diskPct = $diskTotal > 0 ? round((($diskTotal - $diskFree) / $diskTotal) * 100) : 0;

require __DIR__ . '/header.php';
?>

<h1 class="page-title">Dashboard</h1>
<p class="page-sub">What is on this bus right now.</p>

<section class="stat-grid">
  <div class="card stat">
    <div class="stat-num"><?= $counts['videos'] ?></div>
    <div class="stat-label">Movies</div>
  </div>
  <div class="card stat">
    <div class="stat-num"><?= $counts['music'] ?></div>
    <div class="stat-label">Music tracks</div>
  </div>
  <div class="card stat">
    <div class="stat-num"><?= $counts['news'] ?></div>
    <div class="stat-label">News items</div>
  </div>
  <div class="card stat">
    <div class="stat-num"><?= $counts['adverts'] ?></div>
    <div class="stat-label">Active adverts</div>
  </div>
</section>

<section>
  <div class="section-head"><h2>Storage</h2></div>
  <div class="card pad">
    <p style="margin-top:0;"><strong><?= e(human_bytes($used)) ?></strong> <span class="muted">used by uploaded media</span></p>
    <div class="progress active" aria-hidden="true"><div class="progress-bar" style="width:<?= $diskPct ?>%;"></div></div>
    <p class="muted small" style="margin-bottom:0;">Server disk: <?= e(human_bytes($diskTotal - $diskFree)) ?> of <?= e(human_bytes($diskTotal)) ?> used (<?= $diskPct ?>%). Free space: <?= e(human_bytes($diskFree)) ?>.</p>
  </div>
</section>

<section>
  <div class="section-head"><h2>Quick actions</h2></div>
  <div class="stack">
    <a class="btn btn-primary btn-block" href="upload.php">Upload a movie or music</a>
    <a class="btn btn-quiet btn-block" href="news.php">Post an announcement</a>
    <a class="btn btn-quiet btn-block" href="../index.php" target="_blank" rel="noopener">Open the passenger portal</a>
  </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
