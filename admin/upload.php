<?php
require_once __DIR__ . '/../config.php';
require_admin();

$type = $_GET['type'] ?? ($_POST['type'] ?? 'video');
if (!in_array($type, ['video', 'music', 'advert'], true)) {
    $type = 'video';
}

// Optional prefill via ?q= (e.g. a link from wherever an operator spotted a
// title worth adding), so they don't have to retype it into the form.
$prefillTitle = trim((string) ($_GET['q'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $back = 'upload.php?type=' . $type;

    if ($type === 'video') {
        $list = files_from_multi($_FILES['files'] ?? []);
        if (!$list) {
            upload_fail('Choose at least one video file.', $back);
        }

        $series   = trim($_POST['series'] ?? '');
        $category = trim($_POST['category'] ?? 'Movies');
        $typed    = trim($_POST['title'] ?? '');

        if ($series === '' && count($list) === 1 && $typed === '') {
            upload_fail('Give the movie a title before uploading.', $back);
        }

        $cover = handle_optional_upload(
            $_FILES['cover'] ?? [],
            'covers',
            cover_extensions(),
            ['image/jpeg', 'image/png', 'image/webp'],
            MAX_COVER_BYTES,
            $back
        );
        // Adding to a series that already has artwork? Reuse it.
        if ($cover === null && $series !== '') {
            $cover = existing_cover('series_name', $series);
        }

        $stmt = db()->prepare(
            'INSERT INTO videos (title, category, series_name, season_number, episode_number, filename, cover_image, size_bytes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $added = 0;
        foreach ($list as $file) {
            $name = handle_upload(
                $file,
                'videos',
                ['mp4', 'webm', 'm4v'],
                ['video/mp4', 'video/webm', 'video/x-m4v'],
                MAX_VIDEO_BYTES,
                $back
            );

            $guess = guess_from_filename($file['name']);
            $title = (count($list) === 1 && $typed !== '')
                ? $typed
                : ($guess['title'] !== '' ? $guess['title'] : $file['name']);

            $season = null;
            $episode = null;
            if ($series !== '') {
                $season  = $guess['season'] !== null ? (int) $guess['season'] : 1;
                $episode = $guess['episode'] !== null
                    ? (int) $guess['episode']
                    : next_episode_number($series, $season);
            }

            $size = filesize(UPLOAD_DIR . '/videos/' . $name) ?: 0;
            $stmt->execute([
                mb_substr($title, 0, 150),
                $series !== '' ? 'Series' : ($category !== '' ? $category : 'Movies'),
                $series !== '' ? mb_substr($series, 0, 150) : null,
                $season,
                $episode,
                $name,
                $cover,
                $size,
            ]);
            $added++;
        }

        $msg = $series !== ''
            ? $added . ' episode' . ($added === 1 ? '' : 's') . ' added to "' . $series . '".'
            : ($added === 1 ? '"' . $typed . '" is now live on the passenger portal.' : $added . ' movies are now live on the passenger portal.');
        action_done($msg, 'media.php?tab=video');
    }

    if ($type === 'music') {
        $list = files_from_multi($_FILES['files'] ?? []);
        if (!$list) {
            upload_fail('Choose at least one audio file.', $back);
        }

        $album  = trim($_POST['album'] ?? '');
        $artist = trim($_POST['artist'] ?? '');
        $typed  = trim($_POST['title'] ?? '');

        if ($album === '' && count($list) === 1 && $typed === '') {
            upload_fail('Give the track a title before uploading.', $back);
        }

        $cover = handle_optional_upload(
            $_FILES['cover'] ?? [],
            'covers',
            cover_extensions(),
            ['image/jpeg', 'image/png', 'image/webp'],
            MAX_COVER_BYTES,
            $back
        );
        if ($cover === null && $album !== '') {
            $cover = existing_cover('album_name', $album);
        }

        $stmt = db()->prepare(
            'INSERT INTO music (title, artist, album_name, track_number, filename, cover_image, size_bytes)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $added = 0;
        foreach ($list as $file) {
            $name = handle_upload(
                $file,
                'music',
                ['mp3', 'm4a', 'aac', 'ogg'],
                ['audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/aac', 'audio/ogg', 'application/ogg', 'video/mp4'],
                MAX_MUSIC_BYTES,
                $back
            );

            $guess = guess_from_filename($file['name']);
            $title = (count($list) === 1 && $typed !== '')
                ? $typed
                : ($guess['title'] !== '' ? $guess['title'] : $file['name']);

            $track = $album !== '' ? next_track_number($album) : null;

            // Each file gets its own attempt: no manual cover and no existing
            // album art means this track's own ID3 tag is the next fallback,
            // and different tracks can carry different embedded art.
            $trackCover = $cover ?? extract_mp3_cover(UPLOAD_DIR . '/music/' . $name);

            $size = filesize(UPLOAD_DIR . '/music/' . $name) ?: 0;
            $stmt->execute([
                mb_substr($title, 0, 150),
                $artist !== '' ? mb_substr($artist, 0, 100) : 'Unknown artist',
                $album !== '' ? mb_substr($album, 0, 150) : null,
                $track,
                $name,
                $trackCover,
                $size,
            ]);
            $added++;
        }

        $msg = $album !== ''
            ? $added . ' track' . ($added === 1 ? '' : 's') . ' added to "' . $album . '".'
            : ($added === 1 ? '"' . $typed . '" is now live on the passenger portal.' : $added . ' tracks are now live on the passenger portal.');
        action_done($msg, 'media.php?tab=music');
    }

    if ($type === 'advert') {
        $company = trim($_POST['company'] ?? '');
        $start = $_POST['start_date'] ?? '';
        $end = $_POST['end_date'] ?? '';
        if ($company === '' || $start === '' || $end === '') {
            upload_fail('Fill in the company name and both dates before uploading.', $back);
        }
        if ($end < $start) {
            upload_fail('The end date is before the start date. Swap them and try again.', $back);
        }
        $name = handle_upload(
            $_FILES['file'] ?? [],
            'adverts',
            ['jpg', 'jpeg', 'png', 'webp'],
            ['image/jpeg', 'image/png', 'image/webp'],
            MAX_IMAGE_BYTES,
            $back
        );
        $stmt = db()->prepare('INSERT INTO advertisements (company, image, start_date, end_date) VALUES (?, ?, ?, ?)');
        $stmt->execute([$company, $name, $start, $end]);
        action_done('The advert for ' . $company . ' is scheduled.', 'media.php?tab=advert');
    }
}

$pageTitle = 'Upload';
$activeNav = 'upload';
require __DIR__ . '/header.php';
?>

<h1 class="page-title">Upload</h1>
<p class="page-sub">Add content to the bus. Passengers see it the moment the upload finishes.</p>

<?php if ($prefillTitle !== ''): ?>
  <div class="card pad mb-2" style="border-color: var(--gold);">
    <strong>From a passenger search</strong>
    <p class="muted small" style="margin:4px 0 0;">Passengers have searched for "<?= e($prefillTitle) ?>" — the title below is pre-filled. Adjust it if the exact match differs.</p>
  </div>
<?php endif; ?>

<div class="seg" role="tablist" aria-label="Upload type">
  <a class="btn btn-sm <?= $type === 'video' ? 'btn-primary' : 'btn-quiet' ?>" href="upload.php?type=video">Movie</a>
  <a class="btn btn-sm <?= $type === 'music' ? 'btn-primary' : 'btn-quiet' ?>" href="upload.php?type=music">Music</a>
  <a class="btn btn-sm <?= $type === 'advert' ? 'btn-primary' : 'btn-quiet' ?>" href="upload.php?type=advert">Advert</a>
</div>

<form class="card pad" id="uploadForm" method="post" action="upload.php?type=<?= e($type) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="type" value="<?= e($type) ?>">

  <?php if ($type === 'video'): ?>
    <div class="field">
      <label for="series">Series <span class="hint-inline">(optional)</span></label>
      <input type="text" id="series" name="series" list="seriesList" maxlength="150" placeholder="Leave blank for a standalone movie">
      <datalist id="seriesList">
        <?php foreach (existing_series() as $s): ?>
          <option value="<?= e($s) ?>"></option>
        <?php endforeach; ?>
      </datalist>
      <p class="hint">Type a new name, or pick a series you already have to add more episodes to it. Numbering continues from the last episode.</p>
    </div>

    <div class="field">
      <label for="title">Movie title <span class="hint-inline">(single upload only)</span></label>
      <input type="text" id="title" name="title" maxlength="150" placeholder="e.g. The Journey Home" value="<?= e($prefillTitle) ?>">
      <p class="hint">Ignored when you select several files — each one is named from its filename.</p>
    </div>
    <div class="field">
      <label for="category">Category</label>
      <select id="category" name="category">
        <option>Movies</option>
        <option>Series</option>
        <option>Documentary</option>
        <option>Kids</option>
        <option>Education</option>
        <option>Gospel</option>
      </select>
    </div>
    <div class="field">
      <label for="file">Video file(s)</label>
      <input type="file" id="file" name="files[]" accept=".mp4,.webm,.m4v,video/mp4,video/webm" multiple required>
      <p class="hint">
        Use <strong>MP4 with H.264 video and AAC audio</strong>. Limit: <?= e(human_bytes(MAX_VIDEO_BYTES)) ?>. Large files take a while — keep this page open.<br>
        H.265/HEVC and 10-bit files play as a black screen on phones even though the sound works. If that happens, re-encode with HandBrake using the <em>Fast 1080p30</em> preset, codec H.264, and <em>Web Optimized</em> ticked.
      </p>
    </div>
    <div class="field">
      <label for="cover">Cover image <span class="hint-inline">(optional)</span></label>
      <input type="file" id="cover" name="cover" accept=".jpg,.jpeg,.png,.webp,image/*">
      <p class="hint">Portrait poster shape, 2:3 — around 600&nbsp;×&nbsp;900 pixels works well. That's the standard movie-poster ratio, so it fills the tile exactly. Skip it and passengers see a generated cover instead of a blank tile. Limit: <?= e(human_bytes(MAX_COVER_BYTES)) ?>.</p>
    </div>

  <?php elseif ($type === 'music'): ?>
    <div class="field">
      <label for="album">Album <span class="hint-inline">(optional)</span></label>
      <input type="text" id="album" name="album" list="albumList" maxlength="150" placeholder="Leave blank for a single track">
      <datalist id="albumList">
        <?php foreach (existing_albums() as $a): ?>
          <option value="<?= e($a) ?>"></option>
        <?php endforeach; ?>
      </datalist>
      <p class="hint">Type a new name, or pick an album you already have to add more tracks to it.</p>
    </div>

    <div class="field">
      <label for="title">Track title <span class="hint-inline">(single upload only)</span></label>
      <input type="text" id="title" name="title" maxlength="150" value="<?= e($prefillTitle) ?>">
      <p class="hint">Ignored when you select several files — each one is named from its filename.</p>
    </div>
    <div class="field">
      <label for="artist">Artist</label>
      <input type="text" id="artist" name="artist" maxlength="100" placeholder="e.g. Highlife All Stars">
    </div>
    <div class="field">
      <label for="file">Audio file(s)</label>
      <input type="file" id="file" name="files[]" accept=".mp3,.m4a,.aac,.ogg,audio/*" multiple required>
      <p class="hint">MP3 works on every phone. Limit: <?= e(human_bytes(MAX_MUSIC_BYTES)) ?>.</p>
    </div>
    <div class="field">
      <label for="cover">Album art <span class="hint-inline">(optional)</span></label>
      <input type="file" id="cover" name="cover" accept=".jpg,.jpeg,.png,.webp,image/*">
      <p class="hint">Square album art, 1:1 — around 600&nbsp;×&nbsp;600 pixels. Leave this blank and MP3s that already carry embedded cover art use that automatically; only a generated cover shows up if a track has neither. Limit: <?= e(human_bytes(MAX_COVER_BYTES)) ?>.</p>
    </div>

  <?php else: ?>
    <div class="field">
      <label for="company">Company or business name</label>
      <input type="text" id="company" name="company" required maxlength="120">
    </div>
    <div class="field">
      <label for="start_date">Runs from</label>
      <input type="date" id="start_date" name="start_date" required>
    </div>
    <div class="field">
      <label for="end_date">Runs until</label>
      <input type="date" id="end_date" name="end_date" required>
      <p class="hint">The advert shows on the passenger home screen between these dates.</p>
    </div>
    <div class="field">
      <label for="file">Advert image</label>
      <input type="file" id="file" name="file" accept=".jpg,.jpeg,.png,.webp,image/*" required>
      <p class="hint">A wide banner image works best. Limit: <?= e(human_bytes(MAX_IMAGE_BYTES)) ?>.</p>
    </div>
  <?php endif; ?>

  <button class="btn btn-primary btn-block" type="submit">Upload</button>
  <div class="progress" id="progress"><div class="progress-bar" id="progressBar"></div></div>
  <p class="progress-label" id="progressLabel"></p>
</form>

<?php if ($type === 'music'): ?>
<script>
/* Reads the selected MP3's own ID3v2 tag in the browser -- before it's ever
 * uploaded -- to autofill Title/Artist/Album and to stage the embedded cover
 * art into the Cover file input, so the operator only has to fix things up
 * when a track's tag is missing or wrong instead of typing them from scratch
 * every time. Mirrors read_id3_cover_frame() in includes/functions.php,
 * which does the same job server-side as a fallback for anything this can't
 * reach (multi-file batches, or a browser with no File/DataTransfer support).
 * Never touches a field the operator has actually typed into, and a manually
 * chosen cover always wins over anything detected here. */
(function () {
  "use strict";

  var fileInput = document.getElementById("file");
  var titleInput = document.getElementById("title");
  var artistInput = document.getElementById("artist");
  var albumInput = document.getElementById("album");
  var coverInput = document.getElementById("cover");
  if (!fileInput || !window.DataTransfer || !window.TextDecoder) return;

  [titleInput, artistInput, albumInput].forEach(function (el) {
    if (!el) return;
    el.addEventListener("input", function () {
      el.dataset.touched = "1";
      delete el.dataset.autofilled;
    });
  });
  if (coverInput) {
    coverInput.addEventListener("change", function () {
      if (coverInput.files && coverInput.files.length > 0) {
        coverInput.dataset.manual = "1";
        clearCoverPreview();
      } else {
        delete coverInput.dataset.manual;
      }
    });
  }

  function autofill(el, value) {
    if (!el || !value) return;
    if (el.dataset.touched === "1" && el.dataset.autofilled !== "1") return; // a real edit wins, always
    el.value = value;
    el.dataset.autofilled = "1";
  }

  var previewEl = null;
  function showCoverPreview(blob) {
    if (!coverInput) return;
    var wrap = coverInput.closest(".field");
    if (!wrap) return;
    if (!previewEl) {
      previewEl = document.createElement("p");
      previewEl.className = "hint";
      wrap.appendChild(previewEl);
    }
    var url = URL.createObjectURL(blob);
    previewEl.innerHTML = '<img src="' + url + '" alt="" style="width:48px;height:48px;object-fit:cover;'
      + 'border-radius:6px;vertical-align:middle;margin-right:8px;">Found in the file’s own tag — '
      + 'used automatically. Choose a file above to use something else instead.';
  }
  function clearCoverPreview() {
    if (previewEl) { previewEl.remove(); previewEl = null; }
  }

  function syncsafe(b) { return ((b[0] & 0x7f) << 21) | ((b[1] & 0x7f) << 14) | ((b[2] & 0x7f) << 7) | (b[3] & 0x7f); }
  function uint(bytes) {
    var v = 0;
    for (var i = 0; i < bytes.length; i++) v = (v << 8) | bytes[i];
    return v;
  }
  function latin1(bytes) {
    var s = "";
    for (var i = 0; i < bytes.length; i++) s += String.fromCharCode(bytes[i]);
    return s;
  }
  function decodeText(bytes, encoding) {
    try {
      if (encoding === 1 || encoding === 2) {
        var bom = bytes.length >= 2 && ((bytes[0] === 0xff && bytes[1] === 0xfe) || (bytes[0] === 0xfe && bytes[1] === 0xff));
        var little = !(bom && bytes[0] === 0xfe);
        var offset = bom ? 2 : 0;
        var units = [];
        for (var i = offset; i + 1 < bytes.length; i += 2) {
          units.push(little ? (bytes[i] | (bytes[i + 1] << 8)) : ((bytes[i] << 8) | bytes[i + 1]));
        }
        return String.fromCharCode.apply(null, units);
      }
      if (encoding === 3) {
        return new TextDecoder("utf-8").decode(bytes);
      }
    } catch (e) {}
    return latin1(bytes); // encoding 0 (Latin-1), or any decode failure
  }
  function findTerminator(bytes, start, wide) {
    var step = wide ? 2 : 1;
    for (var i = start; i <= bytes.length - step; i += step) {
      if (bytes[i] === 0 && (!wide || bytes[i + 1] === 0)) return i;
    }
    return -1;
  }
  function parseTextFrame(frame) {
    if (frame.length < 2) return "";
    return decodeText(frame.subarray(1), frame[0]).replace(/\u0000+$/, "").trim();

  }
  function parseApic(frame) {
    if (frame.length < 2) return null;
    var encoding = frame[0];
    var nullPos = frame.indexOf(0, 1);
    if (nullPos === -1) return null;
    var mime = latin1(frame.subarray(1, nullPos));
    var wide = encoding === 1 || encoding === 2;
    var descEnd = findTerminator(frame, nullPos + 2, wide);
    if (descEnd === -1 || !mime) return null;
    var dataStart = descEnd + (wide ? 2 : 1);
    return dataStart >= frame.length ? null : { mime: mime, bytes: frame.subarray(dataStart) };
  }
  function parsePicV2(frame) {
    if (frame.length < 5) return null;
    var mime = latin1(frame.subarray(1, 4)).toUpperCase() === "PNG" ? "image/png" : "image/jpeg";
    var wide = frame[0] === 1 || frame[0] === 2;
    var descEnd = findTerminator(frame, 5, wide);
    if (descEnd === -1) return null;
    var dataStart = descEnd + (wide ? 2 : 1);
    return dataStart >= frame.length ? null : { mime: mime, bytes: frame.subarray(dataStart) };
  }

  function parseId3(bytes) {
    if (bytes.length < 10 || bytes[0] !== 0x49 || bytes[1] !== 0x44 || bytes[2] !== 0x33) return null; // "ID3"
    var majorVersion = bytes[3];
    var flags = bytes[5];
    var tagSize = syncsafe(bytes.subarray(6, 10));
    var body = bytes.subarray(10, Math.min(10 + tagSize, bytes.length));

    var pos = 0;
    if (flags & 0x40) {
      var extSize = majorVersion >= 4 ? syncsafe(body.subarray(0, 4)) : 4 + uint(body.subarray(0, 4));
      pos += Math.max(4, extSize);
    }

    var headerLen = majorVersion === 2 ? 6 : 10;
    var idLen = majorVersion === 2 ? 3 : 4;
    var result = {};

    while (pos + headerLen <= body.length) {
      var id = latin1(body.subarray(pos, pos + idLen));
      if (!/^[A-Z0-9]+$/.test(id)) break; // padding, or something unparseable -- stop rather than guess

      var size = majorVersion === 2
        ? uint(body.subarray(pos + 3, pos + 6))
        : (majorVersion >= 4 ? syncsafe(body.subarray(pos + 4, pos + 8)) : uint(body.subarray(pos + 4, pos + 8)));
      var frameStart = pos + headerLen;
      if (size <= 0 || frameStart + size > body.length) break;
      var frame = body.subarray(frameStart, frameStart + size);

      if (id === "TIT2" || id === "TT2") result.title = parseTextFrame(frame);
      else if (id === "TPE1" || id === "TP1") result.artist = parseTextFrame(frame);
      else if (id === "TALB" || id === "TAL") result.album = parseTextFrame(frame);
      else if (id === "APIC" || id === "PIC") result.cover = majorVersion === 2 ? parsePicV2(frame) : parseApic(frame);

      pos = frameStart + size;
    }
    return result;
  }

  fileInput.addEventListener("change", function () {
    clearCoverPreview();
    var file = fileInput.files && fileInput.files[0];
    // Metadata only maps onto the single-track fields, same rule the upload
    // form already applies to Title for a multi-file batch.
    if (!file || fileInput.files.length !== 1 || !/\.mp3$/i.test(file.name)) return;

    file.slice(0, 10).arrayBuffer()
      .then(function (headBuf) {
        var head = new Uint8Array(headBuf);
        if (head.length < 10 || head[0] !== 0x49 || head[1] !== 0x44 || head[2] !== 0x33) return null;
        var tagSize = syncsafe(head.subarray(6, 10));
        return file.slice(0, 10 + tagSize).arrayBuffer();
      })
      .then(function (buf) {
        if (!buf) return;
        var tag = parseId3(new Uint8Array(buf));
        if (!tag) return;

        autofill(titleInput, tag.title);
        autofill(artistInput, tag.artist);
        autofill(albumInput, tag.album);

        if (tag.cover && coverInput && coverInput.dataset.manual !== "1") {
          try {
            var blob = new Blob([tag.cover.bytes], { type: tag.cover.mime });
            var ext = tag.cover.mime.indexOf("png") !== -1 ? "png" : "jpg";
            var coverFile = new File([blob], "embedded-cover." + ext, { type: tag.cover.mime });
            var dt = new DataTransfer();
            dt.items.add(coverFile);
            coverInput.files = dt.files;
            showCoverPreview(blob);
          } catch (e) {
            // Cover injection isn't supported here -- server-side extraction
            // (extract_mp3_cover) still applies this same tag after upload.
          }
        }
      })
      .catch(function () {
        // Not a readable ID3v2 tag -- leave every field exactly as it was.
      });
  });
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
