<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Travel info';
$activeTab = 'info';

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

$tips     = db()->query('SELECT title, body FROM safety_tips ORDER BY sort_order')->fetchAll();
$contacts = db()->query('SELECT institution, phone FROM emergency_contacts ORDER BY sort_order')->fetchAll();
$faqs     = db()->query('SELECT question, answer FROM faqs ORDER BY sort_order')->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Travel info</h1>
<p class="page-sub">Your route, safety guidance, and who to call if something goes wrong.</p>

<div class="seg" data-tabs role="tablist">
  <button type="button" class="active" data-pane="pane-route">Route</button>
  <button type="button" data-pane="pane-safety">Safety</button>
  <button type="button" data-pane="pane-emergency">Emergency</button>
  <button type="button" data-pane="pane-faq">FAQ</button>
</div>

<div class="pane active" id="pane-route">
  <div class="journey">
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
    <p class="muted small mt-1" style="margin-bottom:0;">
      <?= $busStatus === 'in_transit' ? 'On the move' : 'Currently stopped' ?> — position set by the operator.
    </p>
    <?php endif; ?>
  </div>

  <?php if ($stops): ?>
    <div class="route-timeline mt-2">
      <?php foreach ($stops as $i => $s):
        $layover = (int) $s['layover_time'];
        $isRest  = $layover > 10;
        $isLast  = $i === count($stops) - 1;
      ?>
        <div class="route-stop<?= $isRest ? ' is-rest' : '' ?>">
          <div class="route-marker">
            <span class="route-dot"></span>
            <?php if (!$isLast): ?><span class="route-line"></span><?php endif; ?>
          </div>
          <div class="route-info">
            <div class="route-name"><?= e($s['stop_name']) ?></div>
            <?php if ($isRest): ?>
              <span class="badge rest-badge">Rest stop · <?= $layover ?> min</span>
            <?php elseif ($layover > 0): ?>
              <span class="muted small"><?= $layover ?> min stop</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="card empty mt-2"><div class="empty-title">Route not set</div><div>The operator has not added route stops yet.</div></div>
  <?php endif; ?>
</div>

<div class="pane" id="pane-safety">
  <div class="stack">
    <?php foreach ($tips as $t): ?>
      <div class="card pad">
        <strong><?= e($t['title']) ?></strong>
        <p class="muted mt-1" style="margin-bottom:0;"><?= nl2br(e($t['body'])) ?></p>
      </div>
    <?php endforeach; ?>
    <?php if (!$tips): ?>
      <div class="card empty"><div class="empty-title">No safety notes yet</div></div>
    <?php endif; ?>
  </div>
</div>

<div class="pane" id="pane-emergency">
  <div class="card rowlist">
    <?php foreach ($contacts as $c): ?>
      <a class="rowitem" href="tel:<?= e(preg_replace('/\s+/', '', $c['phone'])) ?>">
        <span class="row-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/></svg></span>
        <span class="row-main">
          <span class="row-title" style="display:block;"><?= e($c['institution']) ?></span>
          <span class="row-sub" style="display:block;"><?= e($c['phone']) ?></span>
        </span>
        <span class="row-end">Call</span>
      </a>
    <?php endforeach; ?>
    <?php if (!$contacts): ?>
      <div class="empty"><div class="empty-title">No contacts listed yet</div></div>
    <?php endif; ?>
  </div>
  <p class="muted small mt-1">Calls use your phone network, not the bus Wi-Fi. Emergency numbers are free to call.</p>
</div>

<div class="pane" id="pane-faq">
  <div class="stack">
    <?php foreach ($faqs as $q): ?>
      <div class="card pad">
        <strong><?= e($q['question']) ?></strong>
        <p class="muted mt-1" style="margin-bottom:0;"><?= nl2br(e($q['answer'])) ?></p>
      </div>
    <?php endforeach; ?>
    <?php if (!$faqs): ?>
      <div class="card empty"><div class="empty-title">No questions yet</div></div>
    <?php endif; ?>
  </div>
</div>

<script src="assets/js/bus-position.js?v=<?= asset_version('assets/js/bus-position.js') ?>"></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
