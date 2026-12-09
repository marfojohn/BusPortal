<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'News';
$activeTab = 'news';

$hasFeedCols = (bool) db()->query("SHOW COLUMNS FROM news LIKE 'source'")->fetchColumn();
$items = $hasFeedCols
    ? db()->query('SELECT news_id, title, description, news_date, source FROM news ORDER BY news_date DESC, news_id DESC')->fetchAll()
    : db()->query('SELECT news_id, title, description, news_date, NULL AS source FROM news ORDER BY news_date DESC, news_id DESC')->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">News & announcements</h1>
<p class="page-sub">Updates from the bus operator and general reading for the road.</p>

<?php if (!$items): ?>
  <div class="card empty">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h13v14H6a2 2 0 0 1-2-2Z"/><path d="M17 8h3v9a2 2 0 0 1-2 2"/><path d="M7.5 9h6M7.5 12.5h6M7.5 16h4"/></svg>
    <div class="empty-title">No news yet</div>
    <div>Announcements from the operator will appear here.</div>
  </div>
<?php else: ?>
  <div class="card rowlist">
    <?php foreach ($items as $n): ?>
      <a class="rowitem" href="article.php?id=<?= (int) $n['news_id'] ?>">
        <span class="row-main">
          <span class="row-title" style="display:block;"><?= e($n['title']) ?></span>
          <span class="row-sub" style="display:block;">
            <?php if (!empty($n['source'])): ?><?= e($n['source']) ?> · <?php endif; ?><?= e(mb_strimwidth($n['description'], 0, 90, '…')) ?>
          </span>
        </span>
        <span class="row-end"><?= e(date('j M', strtotime($n['news_date']))) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
