<?php
require_once __DIR__ . '/../config.php';
require_admin();

$dir = incoming_dir();
if (!is_dir($dir)) {
    @mkdir($dir, 0775, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $selected   = $_POST['files'] ?? [];
    $titles     = $_POST['title'] ?? [];
    $seasons    = $_POST['season'] ?? [];
    $episodes   = $_POST['episode'] ?? [];
    $artists    = $_POST['artist'] ?? [];
    $bulkSeries = trim($_POST['bulk_series'] ?? '');
    $category   = trim($_POST['category'] ?? 'Movies');

    if (!is_array($selected) || !$selected) {
        flash('Tick at least one file to import.', 'error');
        header('Location: import.php');
        exit;
    }

    // Only files the scanner actually found are importable — never a submitted path.
    $available = [];
    foreach (scan_incoming() as $f) {
        $available[$f['name']] = $f;
    }

    $done = 0;
    $failed = [];
    $coverCache = [];   // source image => stored name, so shared art imports once
    $usedCovers = [];   // sources to remove once the whole batch succeeds

    $imageMime = ['image/jpeg', 'image/png', 'image/webp'];

    // One cover applied to every selected video — the usual case for a series.
    $bulkCoverStored = handle_optional_upload(
        $_FILES['series_cover'] ?? [],
        'covers',
        cover_extensions(),
        $imageMime,
        MAX_COVER_BYTES,
        'import.php'
    );

    foreach ($selected as $rawName) {
        $name = basename((string) $rawName);
        if (!isset($available[$name])) {
            $failed[] = $name;
            continue;
        }

        $meta  = $available[$name];
        $kind  = $meta['kind'];
        $guess = $meta['guess'];

        $stored = import_one($name, $kind);
        if ($stored === null) {
            $failed[] = $name;
            continue;
        }

        $title = trim((string) ($titles[$name] ?? ''));
        if ($title === '') {
            $title = $guess['title'] !== '' ? $guess['title'] : $name;
        }
        $title = mb_substr($title, 0, 150);

        // Cover priority: one picked for this row, then a matching image found
        // in the folder, then the shared series cover.
        $coverStored = handle_optional_upload(
            file_from_array($_FILES['cover'] ?? [], $name),
            'covers',
            cover_extensions(),
            $imageMime,
            MAX_COVER_BYTES,
            'import.php'
        );

        if ($coverStored === null && !empty($meta['cover'])) {
            $srcCover = $meta['cover'];
            if (isset($coverCache[$srcCover])) {
                $coverStored = $coverCache[$srcCover];
            } else {
                $coverStored = import_cover($srcCover);
                if ($coverStored !== null) {
                    $coverCache[$srcCover] = $coverStored;
                    $usedCovers[$srcCover] = true;
                }
            }
        }

        $destDir = UPLOAD_DIR . '/' . ($kind === 'video' ? 'videos' : 'music');

        if ($coverStored === null && $bulkCoverStored !== null) {
            $coverStored = $bulkCoverStored;
        }
        // Last resort for audio: the file's own ID3 tag, so a plain MP3 with
        // no sidecar image and no shared series/album cover still gets art.
        if ($coverStored === null && $kind === 'music') {
            $coverStored = extract_mp3_cover($destDir . '/' . $stored);
        }

        $size    = filesize($destDir . '/' . $stored) ?: 0;

        if ($kind === 'video') {
            $series = $bulkSeries !== '' ? $bulkSeries : trim((string) ($guess['series'] ?? ''));
            $series = $series !== '' ? mb_substr($series, 0, 150) : null;

            $season  = isset($seasons[$name])  && $seasons[$name]  !== '' ? (int) $seasons[$name]  : ($guess['season']  ?? null);
            $episode = isset($episodes[$name]) && $episodes[$name] !== '' ? (int) $episodes[$name] : ($guess['episode'] ?? null);

            // Season/episode only mean anything alongside a series name.
            if ($series === null) {
                $season = null;
                $episode = null;
            }

            $stmt = db()->prepare(
                'INSERT INTO videos (title, category, series_name, season_number, episode_number, filename, cover_image, size_bytes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $title,
                $series !== null ? 'Series' : ($category !== '' ? $category : 'Movies'),
                $series,
                $season,
                $episode,
                $stored,
                $coverStored,
                $size,
            ]);
        } else {
            $artist = trim((string) ($artists[$name] ?? ''));
            $stmt = db()->prepare('INSERT INTO music (title, artist, filename, cover_image, size_bytes) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$title, $artist !== '' ? mb_substr($artist, 0, 100) : 'Unknown artist', $stored, $coverStored, $size]);
        }

        $done++;
    }

    // Cover images were copied, not moved, so clear the consumed ones now that
    // the whole batch is done and nothing else needs them.
    foreach (array_keys($usedCovers) as $srcCover) {
        @unlink(incoming_dir() . DIRECTORY_SEPARATOR . basename($srcCover));
    }

    if ($done > 0 && !$failed) {
        flash($done . ' ' . ($done === 1 ? 'file is' : 'files are') . ' now live on the passenger portal.', 'success');
    } elseif ($done > 0) {
        flash($done . ' imported, but ' . count($failed) . ' could not be moved. Check folder permissions.', 'error');
    } else {
        flash('Nothing was imported. Check that the files are still in the incoming folder.', 'error');
    }

    header('Location: import.php');
    exit;
}

$files    = scan_incoming();
$videoCnt = count(array_filter($files, fn($f) => $f['kind'] === 'video'));
$musicCnt = count($files) - $videoCnt;

$pageTitle = 'Import from disk';
$activeNav = 'import';
require __DIR__ . '/header.php';
?>

<h1 class="page-title">Import from disk</h1>
<p class="page-sub">For media already on this computer. Files move straight into place, so even a 4&nbsp;GB movie takes a moment rather than a long upload.</p>

<div class="card pad mt-2">
  <strong>How to use this</strong>
  <ol class="muted" style="margin:8px 0 0 18px; line-height:1.7;">
    <li>Copy your videos or music into this folder:<br>
      <code style="display:inline-block; margin-top:4px; word-break:break-all;"><?= e(str_replace('/', DIRECTORY_SEPARATOR, incoming_dir())) ?></code>
    </li>
    <li>Come back here and press <em>Rescan folder</em>.</li>
    <li>Tick what you want, then import.</li>
  </ol>
</div>

<div class="seg mt-2">
  <a class="btn btn-sm btn-quiet" href="import.php">Rescan folder</a>
  <a class="btn btn-sm btn-quiet" href="upload.php?type=video">Upload from a phone instead</a>
</div>

<?php if (!$files): ?>
  <div class="card empty mt-2">
    <div class="empty-title">Nothing waiting to import</div>
    <div>Drop MP4, WEBM, MP3 or M4A files into the folder above, then press Rescan.</div>
  </div>
<?php else: ?>

<form method="post" id="importForm" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <p class="muted small mt-2">
    Found <?= (int) $videoCnt ?> video<?= $videoCnt === 1 ? '' : 's' ?>
    and <?= (int) $musicCnt ?> audio file<?= $musicCnt === 1 ? '' : 's' ?>.
  </p>

  <?php if ($videoCnt > 0): ?>
  <div class="card pad mt-1">
    <div class="field">
      <label for="bulk_series">Import all selected videos as one series <span class="hint-inline">(optional)</span></label>
      <input type="text" id="bulk_series" name="bulk_series" placeholder="e.g. Yolo Season 1" maxlength="150">
      <p class="hint">Leave blank for standalone movies. Filenames like <code>Show.S01E03.mp4</code> are detected automatically.</p>
    </div>
    <div class="field" style="margin-bottom:0;">
      <label for="series_cover">Cover for all selected <span class="hint-inline">(optional)</span></label>
      <input type="file" id="series_cover" name="series_cover" accept=".jpg,.jpeg,.png,.webp,image/*">
      <p class="hint">Used for anything below that has no cover of its own. Portrait 2:3 (around 600&nbsp;×&nbsp;900) for video, square for music.</p>
    </div>
  </div>
  <?php endif; ?>

  <div class="seg mt-2">
    <button type="button" class="btn btn-sm btn-quiet" id="selectAll">Select all</button>
    <button type="button" class="btn btn-sm btn-quiet" id="selectNone">Clear</button>
  </div>

  <div class="stack mt-1">
    <?php foreach ($files as $f):
      $n = $f['name'];
      $g = $f['guess'];
    ?>
      <div class="card pad import-row">
        <label class="import-head">
          <input type="checkbox" name="files[]" value="<?= e($n) ?>" class="import-check" checked>
          <span>
            <span class="import-name"><?= e($n) ?></span>
            <span class="muted small" style="display:block;">
              <?= $f['kind'] === 'video' ? 'Video' : 'Audio' ?> · <?= e(human_bytes($f['size'])) ?>
            </span>
          </span>
        </label>

        <div class="import-fields">
          <div class="field">
            <label for="t-<?= e(md5($n)) ?>">Title</label>
            <input type="text" id="t-<?= e(md5($n)) ?>" name="title[<?= e($n) ?>]"
                   value="<?= e($g['title']) ?>" maxlength="150">
          </div>

          <?php if ($f['cover']): ?>
            <p class="hint" style="margin:0 0 10px;">
              Cover found in folder: <strong><?= e($f['cover']) ?></strong>
            </p>
          <?php else: ?>
            <div class="field">
              <label for="c-<?= e(md5($n)) ?>">Cover image <span class="hint-inline">(optional)</span></label>
              <input type="file" id="c-<?= e(md5($n)) ?>" name="cover[<?= e($n) ?>]" accept=".jpg,.jpeg,.png,.webp,image/*">
            </div>
          <?php endif; ?>

          <?php if ($f['kind'] === 'video'): ?>
            <div class="field-pair">
              <div class="field">
                <label for="s-<?= e(md5($n)) ?>">Season</label>
                <input type="number" id="s-<?= e(md5($n)) ?>" name="season[<?= e($n) ?>]"
                       value="<?= $g['season'] !== null ? (int) $g['season'] : '' ?>" min="1" max="99" placeholder="—">
              </div>
              <div class="field">
                <label for="e-<?= e(md5($n)) ?>">Episode</label>
                <input type="number" id="e-<?= e(md5($n)) ?>" name="episode[<?= e($n) ?>]"
                       value="<?= $g['episode'] !== null ? (int) $g['episode'] : '' ?>" min="1" max="999" placeholder="—">
              </div>
            </div>
          <?php else: ?>
            <div class="field">
              <label for="a-<?= e(md5($n)) ?>">Artist</label>
              <input type="text" id="a-<?= e(md5($n)) ?>" name="artist[<?= e($n) ?>]"
                     placeholder="Unknown artist" maxlength="100">
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($videoCnt > 0): ?>
  <div class="card pad mt-2">
    <div class="field" style="margin-bottom:0;">
      <label for="category">Category for standalone videos</label>
      <input type="text" id="category" name="category" value="Movies" maxlength="50">
      <p class="hint">Ignored for anything tagged as a series.</p>
    </div>
  </div>
  <?php endif; ?>

  <button type="submit" class="btn btn-primary btn-block mt-2" id="importBtn">
    Import selected files
  </button>
  <p class="muted small mt-1">Files are moved out of the incoming folder, not copied, so nothing is stored twice.</p>
</form>

<script>
(function () {
  var form = document.getElementById("importForm");
  if (!form) return;

  function setAll(state) {
    form.querySelectorAll(".import-check").forEach(function (c) { c.checked = state; });
  }
  document.getElementById("selectAll").addEventListener("click", function () { setAll(true); });
  document.getElementById("selectNone").addEventListener("click", function () { setAll(false); });

  // Error prevention: don't let an empty submit look like a failure.
  form.addEventListener("submit", function (ev) {
    var any = form.querySelectorAll(".import-check:checked").length;
    if (!any) {
      ev.preventDefault();
      if (window.showToast) window.showToast("Tick at least one file first.", "error");
      return;
    }
    var btn = document.getElementById("importBtn");
    btn.disabled = true;
    btn.textContent = "Importing " + any + " file" + (any === 1 ? "" : "s") + "…";
  });
})();
</script>

<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
