<?php
require_once __DIR__ . '/../config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $date = $_POST['news_date'] ?? date('Y-m-d');
        $important = isset($_POST['is_important']) ? 1 : 0;
        if ($title === '' || $description === '') {
            flash('Fill in both the title and the announcement text.', 'error');
        } else {
            $hasImportantCol = (bool) db()->query("SHOW COLUMNS FROM news LIKE 'is_important'")->fetchColumn();
            if ($hasImportantCol) {
                $stmt = db()->prepare('INSERT INTO news (title, description, news_date, is_important) VALUES (?, ?, ?, ?)');
                $stmt->execute([$title, $description, $date, $important]);
            } else {
                $stmt = db()->prepare('INSERT INTO news (title, description, news_date) VALUES (?, ?, ?)');
                $stmt->execute([$title, $description, $date]);
            }
            flash($important ? 'Posted — passengers will see this as a popup until they read or dismiss it.' : 'Posted. Passengers can read it now.');
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('DELETE FROM news WHERE news_id = ?');
        $stmt->execute([$id]);
        flash('Deleted.');
    }

    if ($action === 'toggle_important') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('UPDATE news SET is_important = 1 - is_important WHERE news_id = ?');
        $stmt->execute([$id]);
        flash('Updated.');
    }

    if ($action === 'save_feeds') {
        $raw = trim($_POST['news_feed_urls'] ?? '');
        $stmt = db()->prepare('REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)');
        $stmt->execute(['news_feed_urls', $raw]);
        flash('Feed list saved.');
    }

    if ($action === 'fetch_news') {
        $result = fetch_news_feeds();
        if ($result['added'] > 0) {
            $msg = $result['added'] . ' new ' . ($result['added'] === 1 ? 'story' : 'stories') . ' added.';
            if ($result['errors']) {
                $msg .= ' (' . implode('; ', $result['errors']) . ')';
            }
            flash($msg);
        } else {
            flash($result['errors']
                ? implode(' ', $result['errors'])
                : 'No new stories — everything from your feeds is already posted.', $result['errors'] ? 'error' : 'success');
        }
    }

    header('Location: news.php');
    exit;
}

$pageTitle = 'News';
$activeNav = 'news';

$hasFeedCols = (bool) db()->query("SHOW COLUMNS FROM news LIKE 'guid'")->fetchColumn();
$hasImportantCol = (bool) db()->query("SHOW COLUMNS FROM news LIKE 'is_important'")->fetchColumn();

$sourceExpr = $hasFeedCols ? 'source' : 'NULL AS source';
$importantExpr = $hasImportantCol ? 'is_important' : '0 AS is_important';
$items = db()->query(
    "SELECT news_id, title, news_date, {$sourceExpr}, {$importantExpr} FROM news ORDER BY news_date DESC, news_id DESC"
)->fetchAll();
require __DIR__ . '/header.php';
?>

<h1 class="page-title">News & announcements</h1>
<p class="page-sub">Post updates for passengers: schedule changes, welcome notes, local information.</p>

<div class="section-head"><h2>Fetch from the internet</h2></div>
<?php if ($hasFeedCols): ?>
<div class="card pad mb-2">
  <p class="muted small mt-0">Runs only when you click it — good for whenever this laptop has internet (depot Wi-Fi, a SIM hotspot). Passengers on the bus still read it with no connection of their own. Paste any RSS or Atom feed URL; if one doesn't come through, some sites block automated fetches, so try a different outlet's official feed.</p>
  <form method="post" action="news.php" class="mb-2">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_feeds">
    <div class="field">
      <label for="news_feed_urls">Feed URLs <span class="hint-inline">(one per line)</span></label>
      <textarea id="news_feed_urls" name="news_feed_urls" rows="3" placeholder="https://example.com/news/rss.xml"><?= e(setting('news_feed_urls')) ?></textarea>
    </div>
    <button class="btn btn-quiet btn-block" type="submit">Save feed list</button>
  </form>
  <form method="post" action="news.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="fetch_news">
    <button class="btn btn-primary btn-block" type="submit">Fetch news now</button>
  </form>
</div>
<?php else: ?>
<div class="card empty mb-2">
  <div class="empty-title">Fetching from the internet isn't set up yet</div>
  <div>Run <code>setup/migration_006_news_feed.sql</code> in phpMyAdmin's SQL tab, then reload this page.</div>
</div>
<?php endif; ?>

<div class="section-head"><h2>Write an announcement</h2></div>
<form class="card pad mb-2" method="post" action="news.php">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <div class="field">
    <label for="title">Title</label>
    <input type="text" id="title" name="title" required maxlength="200" placeholder="e.g. Short stop at Nkawkaw today">
  </div>
  <div class="field">
    <label for="description">Announcement</label>
    <textarea id="description" name="description" required placeholder="Write the full announcement here."></textarea>
  </div>
  <div class="field">
    <label for="news_date">Date</label>
    <input type="date" id="news_date" name="news_date" value="<?= e(date('Y-m-d')) ?>" required>
  </div>
  <?php if ($hasImportantCol): ?>
  <div class="field">
    <label style="display:flex; align-items:center; gap:8px; font-weight:600;">
      <input type="checkbox" name="is_important" value="1" style="width:20px; height:20px;">
      Show as a popup on every page until a passenger reads or dismisses it
    </label>
    <p class="hint">Use this for things passengers need to notice right away — a route change, a breakdown, a safety notice — not routine news.</p>
  </div>
  <?php endif; ?>
  <button class="btn btn-primary btn-block" type="submit">Post announcement</button>
</form>

<?php if ($items): ?>
<div class="card table-scroll">
  <table class="admin-table">
    <thead><tr><th>Title</th><th>Source</th><th>Date</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($items as $n): ?>
      <tr>
        <td>
          <strong><?= e($n['title']) ?></strong>
          <?php if ($n['is_important']): ?><span class="badge" style="background: rgba(232,169,61,0.18); color: var(--gold-deep);">Popup</span><?php endif; ?>
        </td>
        <td class="muted"><?= e($n['source'] ?: 'Operator') ?></td>
        <td class="muted"><?= e(date('j M Y', strtotime($n['news_date']))) ?></td>
        <td style="text-align:right; white-space:nowrap;">
          <?php if ($hasImportantCol): ?>
          <form method="post" action="news.php" style="display:inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_important">
            <input type="hidden" name="id" value="<?= (int) $n['news_id'] ?>">
            <button class="btn btn-quiet btn-sm" type="submit"><?= $n['is_important'] ? 'Unpin' : 'Pin as popup' ?></button>
          </form>
          <?php endif; ?>
          <form method="post" action="news.php" data-confirm="Delete this announcement?" style="display:inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $n['news_id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
