<?php
require_once __DIR__ . '/../config.php';
require_admin();

$tab = $_GET['tab'] ?? 'video';
if (!in_array($tab, ['video', 'music', 'advert'], true)) {
    $tab = 'video';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $kind = $_POST['kind'] ?? '';

    $map = [
        'video'  => ['videos', 'video_id', 'filename', 'videos'],
        'music'  => ['music', 'music_id', 'filename', 'music'],
        'advert' => ['advertisements', 'advert_id', 'image', 'adverts'],
    ];

    if (isset($map[$kind])) {
        [$table, $pk, $fileCol, $dir] = $map[$kind];
        $stmt = db()->prepare("SELECT {$fileCol} AS f FROM {$table} WHERE {$pk} = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $path = UPLOAD_DIR . '/' . $dir . '/' . $row['f'];
            if (is_file($path)) {
                @unlink($path);
            }
            $del = db()->prepare("DELETE FROM {$table} WHERE {$pk} = ?");
            $del->execute([$id]);
            flash('Deleted. It is no longer visible to passengers.');
        } else {
            flash('That item was not found. It may already be deleted.', 'error');
        }
    }
    header('Location: media.php?tab=' . urlencode($kind ?: $tab));
    exit;
}

$pageTitle = 'Media';
$activeNav = 'media';

$videos  = db()->query('SELECT video_id, title, category, size_bytes, created_at FROM videos ORDER BY created_at DESC')->fetchAll();
$tracks  = db()->query('SELECT music_id, title, artist, size_bytes, created_at FROM music ORDER BY created_at DESC')->fetchAll();
$adverts = db()->query('SELECT advert_id, company, image, start_date, end_date FROM advertisements ORDER BY advert_id DESC')->fetchAll();

require __DIR__ . '/header.php';

function delete_form(string $kind, int $id): string {
    return '<form method="post" action="media.php" data-confirm="Delete this permanently? Passengers will lose access immediately." style="display:inline;">'
        . csrf_field()
        . '<input type="hidden" name="action" value="delete">'
        . '<input type="hidden" name="kind" value="' . e($kind) . '">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<button class="btn btn-danger btn-sm" type="submit">Delete</button>'
        . '</form>';
}
?>

<h1 class="page-title">Media</h1>
<p class="page-sub">Everything currently stored on the bus. Edit a title's category or cover art, or delete it to remove the file from the server.</p>

<div class="seg" role="tablist" aria-label="Media type">
  <a class="btn btn-sm <?= $tab === 'video' ? 'btn-primary' : 'btn-quiet' ?>" href="media.php?tab=video">Movies (<?= count($videos) ?>)</a>
  <a class="btn btn-sm <?= $tab === 'music' ? 'btn-primary' : 'btn-quiet' ?>" href="media.php?tab=music">Music (<?= count($tracks) ?>)</a>
  <a class="btn btn-sm <?= $tab === 'advert' ? 'btn-primary' : 'btn-quiet' ?>" href="media.php?tab=advert">Adverts (<?= count($adverts) ?>)</a>
</div>

<?php if ($tab === 'video'): ?>
  <?php if (!$videos): ?>
    <div class="card empty">
      <div class="empty-title">No movies uploaded</div>
      <div><a href="upload.php?type=video">Upload the first movie</a> and it appears here.</div>
    </div>
  <?php else: ?>
  <div class="card table-scroll">
    <table class="admin-table">
      <thead><tr><th>Title</th><th>Category</th><th>Size</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($videos as $v): ?>
        <tr>
          <td><strong><?= e($v['title']) ?></strong></td>
          <td><span class="badge"><?= e($v['category']) ?></span></td>
          <td class="muted"><?= e(human_bytes((float) $v['size_bytes'])) ?></td>
          <td style="text-align:right; white-space:nowrap;">
            <a class="btn btn-sm btn-quiet" href="edit.php?kind=video&id=<?= (int) $v['video_id'] ?>">Edit</a>
            <?= delete_form('video', (int) $v['video_id']) ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

<?php elseif ($tab === 'music'): ?>
  <?php if (!$tracks): ?>
    <div class="card empty">
      <div class="empty-title">No music uploaded</div>
      <div><a href="upload.php?type=music">Upload the first track</a> and it appears here.</div>
    </div>
  <?php else: ?>
  <div class="card table-scroll">
    <table class="admin-table">
      <thead><tr><th>Title</th><th>Artist</th><th>Size</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($tracks as $t): ?>
        <tr>
          <td><strong><?= e($t['title']) ?></strong></td>
          <td class="muted"><?= e($t['artist']) ?></td>
          <td class="muted"><?= e(human_bytes((float) $t['size_bytes'])) ?></td>
          <td style="text-align:right; white-space:nowrap;">
            <a class="btn btn-sm btn-quiet" href="edit.php?kind=music&id=<?= (int) $t['music_id'] ?>">Edit</a>
            <?= delete_form('music', (int) $t['music_id']) ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

<?php else: ?>
  <?php if (!$adverts): ?>
    <div class="card empty">
      <div class="empty-title">No adverts scheduled</div>
      <div><a href="upload.php?type=advert">Add an advert</a> to show it on the passenger home screen.</div>
    </div>
  <?php else: ?>
  <div class="card table-scroll">
    <table class="admin-table">
      <thead><tr><th>Company</th><th>Runs</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php $today = date('Y-m-d'); ?>
        <?php foreach ($adverts as $a): ?>
        <tr>
          <td><strong><?= e($a['company']) ?></strong></td>
          <td class="muted"><?= e(date('j M', strtotime($a['start_date']))) ?> – <?= e(date('j M Y', strtotime($a['end_date']))) ?></td>
          <td>
            <?php if ($a['start_date'] <= $today && $a['end_date'] >= $today): ?>
              <span class="badge live">Live</span>
            <?php elseif ($a['end_date'] < $today): ?>
              <span class="badge">Ended</span>
            <?php else: ?>
              <span class="badge">Scheduled</span>
            <?php endif; ?>
          </td>
          <td style="text-align:right;"><?= delete_form('advert', (int) $a['advert_id']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
