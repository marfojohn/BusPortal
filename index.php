<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Home';
$activeTab = 'home';

$counts = [
    'videos' => (int) db()->query('SELECT COUNT(*) FROM videos')->fetchColumn(),
    'music'  => (int) db()->query('SELECT COUNT(*) FROM music')->fetchColumn(),
    'news'   => (int) db()->query('SELECT COUNT(*) FROM news')->fetchColumn(),
];

$hasLayoverCol = (bool) db()->query("SHOW COLUMNS FROM route_stops LIKE 'layover_time'")->fetchColumn();
$stops = $hasLayoverCol
    ? db()->query('SELECT stop_id, stop_name, layover_time FROM route_stops ORDER BY sort_order')->fetchAll()
    : db()->query('SELECT stop_id, stop_name, 0 AS layover_time FROM route_stops ORDER BY sort_order')->fetchAll();

// Bus position is operator-set (admin/route.php), not GPS — there's no
// location hardware on the bus. It's just an index into the same stop list.
$currentStopId = (int) (setting('current_stop_id', '0'));
$busStatus = setting('bus_status', 'at_stop');
if (!in_array($busStatus, ['at_stop', 'in_transit'], true)) {
    $busStatus = 'at_stop';
}
$busPercent = 50;
if ($stops) {
    $stopIds = array_column($stops, 'stop_id');
    $idx = array_search($currentStopId, $stopIds, true);
    if ($idx === false) { $idx = 0; }
    if ($busStatus === 'in_transit' && $idx < count($stops) - 1) { $idx += 0.5; }
    $busPercent = count($stops) > 1 ? max(0, min(100, ($idx / (count($stops) - 1)) * 100)) : 50;
}

$adverts = db()->query(
    "SELECT company, image FROM advertisements
     WHERE start_date <= CURDATE() AND end_date >= CURDATE()
     ORDER BY advert_id DESC"
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Akwaaba. Enjoy the ride.</h1>
<p class="page-sub">Free movies, music and travel info no data needed.</p>

<section class="journey" aria-label="Your journey">
  <div class="bus-name"><?= e(setting('bus_name', 'Your bus')) ?></div>
  <div class="route-label"><?= e(setting('route_label', '')) ?></div>
  <?php if (count($stops) >= 2): ?>
  <div class="journey-line" aria-hidden="true" id="journeyLine" data-stop-ids="<?= e(implode(',', array_column($stops, 'stop_id'))) ?>">
    <?php foreach ($stops as $i => $s): ?>
      <?php if ($i > 0): ?><div class="journey-seg"></div><?php endif; ?>
      <div class="journey-dot<?= (int) $s['layover_time'] > 10 ? ' is-rest' : '' ?>"></div>
    <?php endforeach; ?>
    <div class="bus-marker <?= $busStatus === 'in_transit' ? 'in-transit' : 'at-stop' ?>" id="busMarker" style="left: <?= number_format($busPercent, 2) ?>%;">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M4 15.5V8a3 3 0 0 1 3-3h10a3 3 0 0 1 3 3v7.5a1 1 0 0 1-1 1h-1a2 2 0 1 1-4 0H9a2 2 0 1 1-4 0H5a1 1 0 0 1-1-1Z"/></svg>
    </div>
  </div>
  <div class="journey-stops">
    <?php foreach ($stops as $s): ?><span><?= e($s['stop_name']) ?></span><?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<section aria-label="Browse">
  <div class="menu-grid">
    <a class="menu-card" href="movies.php">
      <span class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M10 9.5v5l4.5-2.5Z"/></svg></span>
      <span class="label">Movies</span>
      <span class="count"><?= $counts['videos'] ?> available</span>
    </a>
    <a class="menu-card" href="music.php">
      <span class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V6l10-2v11.5"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="15.5" r="2.5"/></svg></span>
      <span class="label">Music</span>
      <span class="count"><?= $counts['music'] ?> tracks</span>
    </a>
    <a class="menu-card" href="news.php">
      <span class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h13v14H6a2 2 0 0 1-2-2Z"/><path d="M17 8h3v9a2 2 0 0 1-2 2"/><path d="M7.5 9h6M7.5 12.5h6M7.5 16h4"/></svg></span>
      <span class="label">News</span>
      <span class="count"><?= $counts['news'] ?> updates</span>
    </a>
    <a class="menu-card" href="info.php">
      <span class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/></svg></span>
      <span class="label">Travel info</span>
      <span class="count">Route, safety, FAQ</span>
    </a>
  </div>
</section>

<?php if ($adverts): ?>
<section aria-label="Advertisements">
  <div class="ad-note">Advertisement</div>
  <div class="ad-strip">
    <?php foreach ($adverts as $ad): ?>
      <img src="uploads/adverts/<?= e($ad['image']) ?>" alt="<?= e($ad['company']) ?>">
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section aria-label="Emergency">
  <a class="btn btn-emergency" href="info.php#emergency">Emergency contacts</a>
</section>

<script src="assets/js/search.js?v=<?= asset_version('assets/js/search.js') ?>"></script>
<script src="assets/js/bus-position.js?v=<?= asset_version('assets/js/bus-position.js') ?>"></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
