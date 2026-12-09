<?php
require_once __DIR__ . '/../config.php';
require_admin();

$kind = $_GET['kind'] ?? ($_POST['kind'] ?? '');
if (!in_array($kind, ['video', 'music'], true)) {
    flash('Choose a movie or a track to edit.', 'error');
    header('Location: media.php');
    exit;
}

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$isVideo = $kind === 'video';
$table   = $isVideo ? 'videos' : 'music';
$pk      = $isVideo ? 'video_id' : 'music_id';
$back    = 'media.php?tab=' . ($isVideo ? 'video' : 'music');

$stmt = db()->prepare("SELECT * FROM {$table} WHERE {$pk} = ?");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    flash('That item was not found. It may already be deleted.', 'error');
    header('Location: ' . $back);
    exit;
}

$videoCategories = ['Movies', 'Series', 'Documentary', 'Kids', 'Education', 'Gospel'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $newCover = handle_optional_upload(
        $_FILES['cover'] ?? [],
        'covers',
        cover_extensions(),
        ['image/jpeg', 'image/png', 'image/webp'],
        MAX_COVER_BYTES,
        'edit.php?kind=' . $kind . '&id=' . $id
    );

    $oldCover = $item['cover_image'];

    if ($isVideo) {
        $category = trim($_POST['category'] ?? 'Movies');
        if (!in_array($category, $videoCategories, true)) {
            $category = 'Movies';
        }
        // A series episode's category is fixed to "Series" everywhere else in
        // the app (see upload.php); keep that consistent rather than letting
        // one episode drift to a different category from its siblings.
        if (trim((string) ($item['series_name'] ?? '')) !== '') {
            $category = 'Series';
        }

        if ($newCover !== null) {
            $upd = db()->prepare('UPDATE videos SET category = ?, cover_image = ? WHERE video_id = ?');
            $upd->execute([$category, $newCover, $id]);
        } else {
            $upd = db()->prepare('UPDATE videos SET category = ? WHERE video_id = ?');
            $upd->execute([$category, $id]);
        }
    } else {
        if ($newCover !== null) {
            $upd = db()->prepare('UPDATE music SET cover_image = ? WHERE music_id = ?');
            $upd->execute([$newCover, $id]);
        }
    }

    // Only remove the old file from disk once nothing else still points to
    // it — series and albums deliberately share one cover image across
    // several rows (see existing_cover() in functions.php), so deleting it
    // here would blank out every other episode/track using the same art.
    if ($newCover !== null && $oldCover !== null && $oldCover !== '') {
        $stillUsed = db()->prepare("SELECT COUNT(*) FROM videos WHERE cover_image = ?
                                     UNION ALL
                                     SELECT COUNT(*) FROM music WHERE cover_image = ?");
        $stillUsed->execute([$oldCover, $oldCover]);
        $counts = $stillUsed->fetchAll(PDO::FETCH_COLUMN);
        $totalUses = array_sum(array_map('intval', $counts));
        if ($totalUses === 0) {
            $oldPath = UPLOAD_DIR . '/covers/' . $oldCover;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }
    }

    action_done(($isVideo ? 'Movie' : 'Track') . ' updated.', $back);
}

$pageTitle = 'Edit ' . ($isVideo ? 'movie' : 'track');
$activeNav = 'media';
require __DIR__ . '/header.php';
?>

<h1 class="page-title">Edit <?= $isVideo ? 'movie' : 'track' ?></h1>
<p class="page-sub"><?= e($item['title']) ?></p>

<form class="card pad" method="post" action="edit.php?kind=<?= e($kind) ?>&id=<?= $id ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="kind" value="<?= e($kind) ?>">
  <input type="hidden" name="id" value="<?= $id ?>">

  <div class="field">
    <label>Current cover</label>
    <?php if (!empty($item['cover_image'])): ?>
      <div class="media-thumb" style="width:140px;">
        <img src="../uploads/covers/<?= e($item['cover_image']) ?>" alt="">
      </div>
    <?php else: $p = poster_style($item['title']); ?>
      <div class="media-thumb is-generated" style="width:140px;<?= e($p['style']) ?>">
        <span class="poster-initial"><?= e($p['initial']) ?></span>
      </div>
      <p class="hint">No cover uploaded yet — passengers see this generated placeholder instead.</p>
    <?php endif; ?>
  </div>

  <div class="field">
    <label for="cover"><?= !empty($item['cover_image']) ? 'Replace cover' : 'Add a cover' ?> <span class="hint-inline">(optional)</span></label>
    <input type="file" id="cover" name="cover" accept=".jpg,.jpeg,.png,.webp,image/*">
    <p class="hint">
      <?= $isVideo
          ? 'Portrait poster shape, 2:3 — around 600&nbsp;×&nbsp;900 pixels works well.'
          : 'Square album art, 1:1 — around 600&nbsp;×&nbsp;600 pixels.' ?>
      Leave this blank to keep the current cover. Limit: <?= e(human_bytes(MAX_COVER_BYTES)) ?>.
    </p>
  </div>

  <?php if ($isVideo): ?>
    <?php $inSeries = trim((string) ($item['series_name'] ?? '')) !== ''; ?>
    <div class="field">
      <label for="category">Category</label>
      <select id="category" name="category" <?= $inSeries ? 'disabled' : '' ?>>
        <?php foreach ($videoCategories as $c): ?>
          <option <?= $item['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($inSeries): ?>
        <p class="hint">This is an episode of "<?= e($item['series_name']) ?>", so its category stays "Series" to match the rest of the show.</p>
        <input type="hidden" name="category" value="Series">
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <button class="btn btn-primary btn-block" type="submit">Save changes</button>
</form>

<p class="text-center mt-2"><a class="muted small" href="<?= e($back) ?>" style="text-decoration:none;">Cancel and go back</a></p>

<?php require __DIR__ . '/footer.php'; ?>
