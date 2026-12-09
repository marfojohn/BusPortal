<?php
require_once __DIR__ . '/config.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM news WHERE news_id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    flash('That article could not be found.', 'error');
    header('Location: news.php');
    exit;
}

$pageTitle = $item['title'];
$activeTab = 'news';

require __DIR__ . '/includes/header.php';
?>

<article>
  <p class="eyebrow mt-2"><?= e(date('j F Y', strtotime($item['news_date']))) ?></p>
  <h1 class="page-title mt-0"><?= e($item['title']) ?></h1>
  <?php if (!empty($item['source'])): ?>
    <p class="muted small mt-0">
      via <?= e($item['source']) ?><?php if (!empty($item['source_url'])): ?> · <a class="muted" href="<?= e($item['source_url']) ?>" target="_blank" rel="noopener noreferrer" data-confirm="This story lives outside the bus portal, so opening it needs your own internet connection — the bus Wi-Fi won't reach it. Continue?">Original story</a><?php endif; ?>
    </p>
  <?php endif; ?>
  <div class="card pad">
    <?= nl2br(e($item['description'])) ?>
  </div>
  <p class="mt-2"><a class="btn btn-quiet" href="news.php">Back to news</a></p>
</article>

<?php require __DIR__ . '/includes/footer.php'; ?>
