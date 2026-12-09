<?php
require_once __DIR__ . '/../config.php';
require_admin();

$pageTitle = 'Analytics';
$activeNav = 'analytics';

// search_analytics may not exist yet if migration_004 hasn't been run.
$hasTable = (bool) db()->query("SHOW TABLES LIKE 'search_analytics'")->fetchColumn();

$totalSearches  = 0;
$uniqueTerms    = 0;
$missingVolume  = 0;
$topMovies      = [];
$topMusic       = [];
$missing        = [];

if ($hasTable) {
    $totalSearches = (int) db()->query('SELECT COALESCE(SUM(count), 0) FROM search_analytics')->fetchColumn();
    $uniqueTerms   = (int) db()->query('SELECT COUNT(*) FROM search_analytics')->fetchColumn();
    $missingVolume = (int) db()->query('SELECT COALESCE(SUM(count), 0) FROM search_analytics WHERE has_results = 0')->fetchColumn();

    $topMovies = db()->query(
        "SELECT query, count, last_searched FROM search_analytics
         WHERE search_type = 'movies' AND has_results = 1
         ORDER BY count DESC, last_searched DESC LIMIT 10"
    )->fetchAll();

    $topMusic = db()->query(
        "SELECT query, count, last_searched FROM search_analytics
         WHERE search_type = 'music' AND has_results = 1
         ORDER BY count DESC, last_searched DESC LIMIT 10"
    )->fetchAll();

    $missing = db()->query(
        "SELECT query, search_type, count, last_searched FROM search_analytics
         WHERE has_results = 0
         ORDER BY count DESC, last_searched DESC LIMIT 20"
    )->fetchAll();
}

require __DIR__ . '/header.php';
?>

<h1 class="page-title">Analytics</h1>
<p class="page-sub">What passengers are searching for, and what they can't find on this bus.</p>

<?php if (!$hasTable): ?>
  <div class="card empty">
    <div class="empty-title">Analytics isn't set up yet</div>
    <div>Run <code>setup/migration_004_search_analytics.sql</code> in phpMyAdmin's SQL tab, then reload this page.</div>
  </div>
<?php else: ?>

<section class="stat-grid">
  <div class="card stat">
    <div class="stat-num"><?= $totalSearches ?></div>
    <div class="stat-label">Total searches</div>
  </div>
  <div class="card stat">
    <div class="stat-num"><?= $uniqueTerms ?></div>
    <div class="stat-label">Unique search terms</div>
  </div>
  <div class="card stat">
    <div class="stat-num"><?= $missingVolume ?></div>
    <div class="stat-label">Searches with no match</div>
  </div>
</section>

<section>
  <div class="section-head"><h2>Content passengers want but isn't available</h2></div>
  <?php if (!$missing): ?>
    <div class="card empty">
      <div class="empty-title">Nothing missing yet</div>
      <div>Every search so far has matched something on the bus.</div>
    </div>
  <?php else: ?>
  <div class="card table-scroll">
    <table class="admin-table">
      <thead><tr><th>Search term</th><th>Type</th><th>Times searched</th><th>Last searched</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($missing as $m): ?>
        <tr>
          <td><strong><?= e($m['query']) ?></strong></td>
          <td><span class="badge"><?= e(ucfirst($m['search_type'])) ?></span></td>
          <td class="muted"><?= (int) $m['count'] ?></td>
          <td class="muted"><?= e(date('j M Y', strtotime($m['last_searched']))) ?></td>
          <td style="text-align:right;">
            <?php $uploadType = $m['search_type'] === 'music' ? 'music' : 'video'; ?>
            <a class="btn btn-sm btn-primary" href="upload.php?type=<?= e($uploadType) ?>&q=<?= urlencode($m['query']) ?>">Add</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>

<section>
  <div class="section-head"><h2>Top 10 most searched movies</h2></div>
  <?php if (!$topMovies): ?>
    <div class="card empty">
      <div class="empty-title">No movie searches yet</div>
      <div>This fills in once passengers start using the search bar on the Movies page.</div>
    </div>
  <?php else: ?>
  <div class="card rowlist">
    <?php foreach ($topMovies as $i => $r): ?>
      <div class="rowitem" style="cursor:default;">
        <span class="row-icon"><?= $i + 1 ?></span>
        <span class="row-main">
          <span class="row-title" style="display:block;"><?= e($r['query']) ?></span>
          <span class="row-sub" style="display:block;">Last searched <?= e(date('j M Y', strtotime($r['last_searched']))) ?></span>
        </span>
        <span class="row-end"><?= (int) $r['count'] ?> search<?= (int) $r['count'] === 1 ? '' : 'es' ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<section>
  <div class="section-head"><h2>Top 10 most searched music / artists</h2></div>
  <?php if (!$topMusic): ?>
    <div class="card empty">
      <div class="empty-title">No music searches yet</div>
      <div>This fills in once passengers start using the search bar on the Music page.</div>
    </div>
  <?php else: ?>
  <div class="card rowlist">
    <?php foreach ($topMusic as $i => $r): ?>
      <div class="rowitem" style="cursor:default;">
        <span class="row-icon"><?= $i + 1 ?></span>
        <span class="row-main">
          <span class="row-title" style="display:block;"><?= e($r['query']) ?></span>
          <span class="row-sub" style="display:block;">Last searched <?= e(date('j M Y', strtotime($r['last_searched']))) ?></span>
        </span>
        <span class="row-end"><?= (int) $r['count'] ?> search<?= (int) $r['count'] === 1 ? '' : 'es' ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
