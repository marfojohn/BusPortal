<?php
require_once __DIR__ . '/../config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'settings') {
        $busName = trim($_POST['bus_name'] ?? '');
        $routeLabel = trim($_POST['route_label'] ?? '');
        if ($busName === '' || $routeLabel === '') {
            flash('Fill in both the bus name and the route label.', 'error');
        } else {
            $stmt = db()->prepare('REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)');
            $stmt->execute(['bus_name', $busName]);
            $stmt->execute(['route_label', $routeLabel]);
            flash('Saved. The passenger home screen now shows the new details.');
        }
    }

    if ($action === 'add_stop') {
        $stop = trim($_POST['stop_name'] ?? '');
        $layover = max(0, (int) ($_POST['layover_minutes'] ?? 0));
        if ($stop === '') {
            flash('Type the stop name before adding it.', 'error');
        } else {
            $max = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) FROM route_stops')->fetchColumn();
            $stmt = db()->prepare('INSERT INTO route_stops (stop_name, sort_order, layover_time) VALUES (?, ?, ?)');
            $stmt->execute([$stop, $max + 1, $layover]);
            flash('Stop added to the end of the route.');
        }
    }

    if ($action === 'set_layover') {
        $id = (int) ($_POST['id'] ?? 0);
        $layover = max(0, (int) ($_POST['layover_minutes'] ?? 0));
        $stmt = db()->prepare('UPDATE route_stops SET layover_time = ? WHERE stop_id = ?');
        $stmt->execute([$layover, $id]);
        flash('Layover time saved.');
    }

    if ($action === 'delete_stop') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('DELETE FROM route_stops WHERE stop_id = ?');
        $stmt->execute([$id]);
        flash('Stop removed.');
    }

    if ($action === 'bus_depart') {
        $stmt = db()->prepare('REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)');
        $stmt->execute(['bus_status', 'in_transit']);
        flash('Marked as on the move. Passengers now see the bus heading to the next stop.');
    }

    if ($action === 'bus_arrive') {
        $ids = db()->query('SELECT stop_id FROM route_stops ORDER BY sort_order')->fetchAll(PDO::FETCH_COLUMN);
        $currentStopId = (int) setting('current_stop_id', '0');
        $idx = array_search($currentStopId, $ids, true);
        if ($idx === false) {
            $idx = 0;
        }
        if (isset($ids[$idx + 1])) {
            $stmt = db()->prepare('REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)');
            $stmt->execute(['current_stop_id', (string) $ids[$idx + 1]]);
            $stmt->execute(['bus_status', 'at_stop']);
            flash('Marked as arrived. Passengers now see the bus at this stop.');
        } else {
            flash('Already at the final stop on the route.', 'error');
        }
    }

    if ($action === 'bus_reset') {
        $first = (int) (db()->query('SELECT stop_id FROM route_stops ORDER BY sort_order LIMIT 1')->fetchColumn() ?: 0);
        $stmt = db()->prepare('REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)');
        $stmt->execute(['current_stop_id', (string) $first]);
        $stmt->execute(['bus_status', 'at_stop']);
        flash('Reset to the start of the route.');
    }

    header('Location: route.php');
    exit;
}

$pageTitle = 'Route';
$activeNav = 'route';

// layover_time may not exist yet if migration_005 hasn't been run.
$hasLayoverCol = (bool) db()->query("SHOW COLUMNS FROM route_stops LIKE 'layover_time'")->fetchColumn();

$stops = $hasLayoverCol
    ? db()->query('SELECT stop_id, stop_name, layover_time FROM route_stops ORDER BY sort_order')->fetchAll()
    : db()->query('SELECT stop_id, stop_name, 0 AS layover_time FROM route_stops ORDER BY sort_order')->fetchAll();

$currentStopId = (int) setting('current_stop_id', '0');
$busStatus = setting('bus_status', 'at_stop');
if (!in_array($busStatus, ['at_stop', 'in_transit'], true)) {
    $busStatus = 'at_stop';
}
$stopIds = array_column($stops, 'stop_id');
$curIdx = array_search($currentStopId, $stopIds, true);
if ($curIdx === false) {
    $curIdx = 0;
}
$currentStopName = $stops[$curIdx]['stop_name'] ?? null;
$nextStopName = $stops[$curIdx + 1]['stop_name'] ?? null;

require __DIR__ . '/header.php';
?>

<h1 class="page-title">Bus & route</h1>
<p class="page-sub">These details appear on the journey strip and route timeline that passengers see.</p>

<?php if (!$hasLayoverCol): ?>
  <div class="card empty mb-2">
    <div class="empty-title">Layover times aren't set up yet</div>
    <div>Run <code>setup/migration_005_route_layover.sql</code> in phpMyAdmin's SQL tab to add layover times per stop.</div>
  </div>
<?php endif; ?>

<?php if ($stops): ?>
<div class="section-head"><h2>Live position</h2></div>
<div class="card pad mb-2">
  <p style="margin-top:0;">
    <?php if ($busStatus === 'in_transit'): ?>
      On the move, heading to <strong><?= e($nextStopName ?? '—') ?></strong>. Passengers see the bus animating along the route.
    <?php else: ?>
      Currently at <strong><?= e($currentStopName ?? '—') ?></strong>.
    <?php endif; ?>
  </p>
  <div class="stack">
    <?php if ($busStatus !== 'in_transit' && $nextStopName): ?>
      <form method="post" action="route.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="bus_depart">
        <button class="btn btn-primary btn-block" type="submit">Departed — heading to <?= e($nextStopName) ?></button>
      </form>
    <?php elseif ($busStatus === 'in_transit'): ?>
      <form method="post" action="route.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="bus_arrive">
        <button class="btn btn-primary btn-block" type="submit">Arrived at <?= e($nextStopName) ?></button>
      </form>
    <?php else: ?>
      <p class="muted small">This is the final stop — nowhere further to mark as departed.</p>
    <?php endif; ?>
    <form method="post" action="route.php" data-confirm="Reset the live position to the start of the route?">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="bus_reset">
      <button class="btn btn-quiet btn-block" type="submit">Reset to start of route</button>
    </form>
  </div>
</div>
<?php endif; ?>

<form class="card pad mb-2" method="post" action="route.php">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="settings">
  <div class="field">
    <label for="bus_name">Bus name</label>
    <input type="text" id="bus_name" name="bus_name" required maxlength="120" value="<?= e(setting('bus_name')) ?>">
  </div>
  <div class="field">
    <label for="route_label">Route label</label>
    <input type="text" id="route_label" name="route_label" required maxlength="120" value="<?= e(setting('route_label')) ?>" placeholder="e.g. Accra to Kumasi">
  </div>
  <button class="btn btn-primary btn-block" type="submit">Save details</button>
</form>

<div class="section-head"><h2>Stops, in order</h2></div>

<form class="card pad mb-2" method="post" action="route.php">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add_stop">
  <div class="field">
    <label for="stop_name">Add a stop</label>
    <input type="text" id="stop_name" name="stop_name" required maxlength="120" placeholder="e.g. Nkawkaw">
    <p class="hint">New stops join the end of the route.</p>
  </div>
  <?php if ($hasLayoverCol): ?>
  <div class="field">
    <label for="layover_minutes">Layover <span class="hint-inline">(minutes, optional)</span></label>
    <input type="number" id="layover_minutes" name="layover_minutes" min="0" max="600" value="0" placeholder="0">
    <p class="hint">Over 10 minutes shows as a "Rest stop" on the passenger route timeline. Leave at 0 for a quick stop.</p>
  </div>
  <?php endif; ?>
  <button class="btn btn-primary btn-block" type="submit">Add stop</button>
</form>

<?php if ($stops): ?>
<div class="card rowlist">
  <?php foreach ($stops as $i => $s): ?>
    <div class="rowitem" style="cursor:default; flex-wrap:wrap;">
      <span class="row-icon"><?= $i + 1 ?></span>
      <span class="row-main">
        <span class="row-title" style="display:block;"><?= e($s['stop_name']) ?></span>
        <span class="row-sub" style="display:block;">
          <?= (int) $s['layover_time'] > 0
                ? (int) $s['layover_time'] . ' min' . ((int) $s['layover_time'] > 10 ? ' · Rest stop' : ' stop')
                : 'Quick stop' ?>
        </span>
      </span>
      <?php if ($hasLayoverCol): ?>
      <form method="post" action="route.php" style="display:flex; gap:6px; align-items:center;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="set_layover">
        <input type="hidden" name="id" value="<?= (int) $s['stop_id'] ?>">
        <input type="number" name="layover_minutes" min="0" max="600" value="<?= (int) $s['layover_time'] ?>"
               style="width:64px;" aria-label="Layover minutes for <?= e($s['stop_name']) ?>">
        <button class="btn btn-sm btn-quiet" type="submit">Save</button>
      </form>
      <?php endif; ?>
      <form method="post" action="route.php" data-confirm="Remove this stop from the route?" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete_stop">
        <input type="hidden" name="id" value="<?= (int) $s['stop_id'] ?>">
        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
      </form>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
