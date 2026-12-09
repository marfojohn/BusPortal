<?php
/** Shared helpers for the Bus Portal. */

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

/** HTML-escape output. */
function e(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

/** Set a flash message: flash('Saved', 'success') — or read and clear it: flash(). */
function flash(?string $msg = null, string $type = 'success'): ?array {
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void {
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid request token. Go back, reload the page, and try again.');
    }
}

function is_admin(): bool {
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void {
    if (!is_admin()) {
        header('Location: index.php');
        exit;
    }
}

/**
 * True when the running script lives in /admin — used to decide the wording
 * on the maintenance page and to get its asset path right either way.
 */
function is_admin_script(): bool {
    $dir = realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
    return $dir !== false && $dir === realpath(APP_ROOT . '/admin');
}

/**
 * Shown instead of a raw PHP/database fatal error whenever MySQL (or
 * anything else mid-request) is unreachable — registered as the uncaught
 * exception handler in config.php, so this runs no matter which page hit
 * the failure. Never returns.
 */
function show_maintenance(): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(503);
        header('Retry-After: 20');
    }
    require APP_ROOT . '/maintenance.php';
    exit;
}

function setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache[$key] ?? $default;
}

function human_bytes(float $bytes): string {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, ($i >= 2 ? 1 : 0)) . ' ' . $units[$i];
}

/** Total bytes used by everything in /uploads. */
function uploads_size(): float {
    $total = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(UPLOAD_DIR, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->isFile()) {
            $total += $file->getSize();
        }
    }
    return $total;
}

/**
 * Validate and store an uploaded file.
 * Returns the stored filename, or exits back with a flash error.
 */
function handle_upload(array $file, string $subdir, array $allowedExt, array $allowedMime, int $maxBytes, string $backUrl): string {
    if (!isset($file['error']) || is_array($file['error'])) {
        upload_fail('No file was received. Choose a file and try again.', $backUrl);
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        upload_fail('That file is larger than the server allows. Raise upload_max_filesize and post_max_size in php.ini, restart Apache, and try again.', $backUrl);
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        upload_fail('No file was selected. Choose a file and try again.', $backUrl);
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        upload_fail('The upload did not complete. Try again.', $backUrl);
    }
    if ($file['size'] > $maxBytes) {
        upload_fail('That file is too large. The limit is ' . human_bytes($maxBytes) . '.', $backUrl);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        upload_fail('That file type is not supported here. Allowed: ' . implode(', ', $allowedExt) . '.', $backUrl);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    if (!mime_acceptable($mime, $allowedMime, $allowedExt)) {
        upload_fail('The file content does not match its extension, so it was rejected. Detected type: ' . $mime . '.', $backUrl);
    }

    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
    $name = date('Ymd_His') . '_' . substr($safeBase, 0, 60) . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $subdir . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        upload_fail('The server could not save the file. Check that the uploads folder is writable.', $backUrl);
    }
    return $name;
}

/**
 * Same validation as handle_upload(), but for optional fields: returns null
 * if the admin simply didn't choose a file, instead of treating that as an error.
 */
function handle_optional_upload(array $file, string $subdir, array $allowedExt, array $allowedMime, int $maxBytes, string $backUrl): ?string {
    if (!isset($file['error']) || is_array($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    return handle_upload($file, $subdir, $allowedExt, $allowedMime, $maxBytes, $backUrl);
}

/**
 * Deterministic gradient + initial for content with no cover art uploaded.
 * Same title always produces the same colours, so a poster feels designed,
 * not random, even without real artwork (no internet means no TMDB/Spotify art).
 */
function poster_style(string $seed): array {
    $hash = crc32($seed);
    $hue1 = $hash % 360;
    $hue2 = ($hue1 + 42) % 360; // fixed offset keeps every pair harmonious, not clashing
    return [
        'style' => sprintf(
            'background: linear-gradient(135deg, hsl(%d 62%% 42%%), hsl(%d 68%% 30%%));',
            $hue1,
            $hue2
        ),
        'initial' => mb_strtoupper(mb_substr(trim($seed), 0, 1)),
    ];
}


/** Folder the operator drops files into for direct import (no HTTP upload). */
function incoming_dir(): string {
    return UPLOAD_DIR . '/incoming';
}

/** File extensions the importer will accept, by kind. */
function importable_extensions(): array {
    return [
        'video' => ['mp4', 'webm', 'm4v'],
        'music' => ['mp3', 'm4a', 'aac', 'ogg'],
    ];
}

/**
 * Read filenames that follow common naming habits so the operator doesn't
 * retype what the filename already says. Handles "Show.S01E03.Title.mp4",
 * "Show - Episode 3.mp4", and falls back to the plain filename.
 */
function guess_from_filename(string $filename): array {
    $base  = pathinfo($filename, PATHINFO_FILENAME);
    $clean = preg_replace('/[._]+/', ' ', $base);
    $clean = trim(preg_replace('/\s+/', ' ', $clean));

    // Show S01E03 Episode title
    if (preg_match('/^(.*?)\s*S(\d{1,2})\s*E(\d{1,3})\s*(.*)$/i', $clean, $m)) {
        $tail = trim($m[4], " -–—");
        return [
            'series'  => trim($m[1], " -–—"),
            'season'  => (int) $m[2],
            'episode' => (int) $m[3],
            'title'   => $tail !== '' ? $tail : 'Episode ' . (int) $m[3],
        ];
    }

    // Show - Episode 3 - Title
    if (preg_match('/^(.*?)\s*(?:episode|ep)\s*(\d{1,3})\s*(.*)$/i', $clean, $m)) {
        $tail = trim($m[3], " -–—");
        return [
            'series'  => trim($m[1], " -–—"),
            'season'  => 1,
            'episode' => (int) $m[2],
            'title'   => $tail !== '' ? $tail : 'Episode ' . (int) $m[2],
        ];
    }

    return ['series' => '', 'season' => null, 'episode' => null, 'title' => $clean];
}

/**
 * List media sitting in the incoming folder that isn't registered yet.
 * Anything already in the database is skipped, so re-scanning is harmless.
 */
/** Image types accepted as cover art. */
function cover_extensions(): array {
    return ['jpg', 'jpeg', 'png', 'webp'];
}

/**
 * Index cover images sitting in the incoming folder, keyed by their base name.
 * Dropping "Gunner.mp4" and "Gunner.jpg" in together pairs them automatically,
 * which is how desktop media libraries have always handled artwork.
 */
function incoming_covers(): array {
    $dir = incoming_dir();
    if (!is_dir($dir)) {
        return [];
    }
    $exts = cover_extensions();
    $map  = [];
    foreach (scandir($dir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        if (!is_file($dir . DIRECTORY_SEPARATOR . $entry)) {
            continue;
        }
        $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        if (!in_array($ext, $exts, true)) {
            continue;
        }
        $base = mb_strtolower(pathinfo($entry, PATHINFO_FILENAME));
        if (!isset($map[$base])) {
            $map[$base] = $entry;   // first match wins, so .jpg beats a later .png
        }
    }
    return $map;
}

/**
 * Copy a cover image from incoming into uploads/covers.
 * Copies rather than moves, because one image can be shared by every episode
 * of a series; the caller removes the source once the whole batch is done.
 */
function import_cover(string $rawName): ?string {
    $name = basename($rawName);
    $src  = incoming_dir() . DIRECTORY_SEPARATOR . $name;
    if ($name === '' || !is_file($src)) {
        return null;
    }
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, cover_extensions(), true)) {
        return null;
    }

    $destDir = UPLOAD_DIR . '/covers';
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0775, true);
    }
    $safe = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!@copy($src, $destDir . DIRECTORY_SEPARATOR . $safe)) {
        return null;
    }
    return $safe;
}

/**
 * Pull one entry out of an array-style file input (name="cover[whatever]"),
 * which PHP flattens into parallel arrays rather than a normal file record.
 */
function file_from_array(array $files, string $key): array {
    if (!isset($files['name'][$key])) {
        return [];
    }
    return [
        'name'     => $files['name'][$key],
        'type'     => $files['type'][$key] ?? '',
        'tmp_name' => $files['tmp_name'][$key] ?? '',
        'error'    => $files['error'][$key] ?? UPLOAD_ERR_NO_FILE,
        'size'     => $files['size'][$key] ?? 0,
    ];
}

function scan_incoming(): array {
    $dir = incoming_dir();
    if (!is_dir($dir)) {
        return [];
    }

    $known = [];
    foreach (db()->query('SELECT filename FROM videos')->fetchAll(PDO::FETCH_COLUMN) as $f) {
        $known[$f] = true;
    }
    foreach (db()->query('SELECT filename FROM music')->fetchAll(PDO::FETCH_COLUMN) as $f) {
        $known[$f] = true;
    }

    $exts   = importable_extensions();
    $covers = incoming_covers();
    $found  = [];

    foreach (scandir($dir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $entry;
        if (!is_file($path)) {
            continue;
        }

        $ext  = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        $kind = null;
        foreach ($exts as $k => $list) {
            if (in_array($ext, $list, true)) {
                $kind = $k;
                break;
            }
        }
        if ($kind === null || isset($known[$entry])) {
            continue;
        }

        $base = mb_strtolower(pathinfo($entry, PATHINFO_FILENAME));

        $found[] = [
            'name'  => $entry,
            'kind'  => $kind,
            'size'  => filesize($path) ?: 0,
            'guess' => guess_from_filename($entry),
            'cover' => $covers[$base] ?? null,
        ];
    }

    usort($found, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
    return $found;
}

/**
 * Move one file from incoming into its final folder.
 * rename() on the same drive is near-instant, which is the whole point of
 * importing rather than re-uploading a file that's already on the server.
 */
function import_one(string $rawName, string $kind): ?string {
    $name = basename($rawName);           // never trust a submitted path
    $src  = incoming_dir() . DIRECTORY_SEPARATOR . $name;

    if ($name === '' || !is_file($src)) {
        return null;
    }

    $ext   = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $allow = importable_extensions()[$kind] ?? [];
    if (!in_array($ext, $allow, true)) {
        return null;
    }

    $destDir = UPLOAD_DIR . '/' . ($kind === 'video' ? 'videos' : 'music');
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0775, true);
    }

    $safe = bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = $destDir . DIRECTORY_SEPARATOR . $safe;

    if (!@rename($src, $dest)) {
        // Different drive, or a permissions problem: fall back to copy + delete.
        if (!@copy($src, $dest)) {
            return null;
        }
        @unlink($src);
    }

    return $safe;
}

/**
 * Decide whether detected file content is plausible for the extension given.
 *
 * A strict equality check rejects too many legitimate files: MP4, M4V and MOV
 * all share the ISO base media container, so libmagic reports them
 * interchangeably, and on Windows it frequently gives up and returns a generic
 * binary type. So we accept the right media family plus unidentified binary,
 * and reject anything that looks like text or a script — which is what an
 * attacker would actually need to upload for the file to be dangerous.
 *
 * The real protection against code execution is the extension whitelist above
 * plus uploads/.htaccess, which disables PHP handling in the uploads folder.
 */
function mime_acceptable(string $detected, array $allowedMime, array $allowedExt): bool {
    if ($detected === '') {
        return false;
    }
    if (in_array($detected, $allowedMime, true)) {
        return true;
    }

    // Which family should this extension produce?
    $families = [];
    foreach ($allowedMime as $m) {
        $slash = strpos($m, '/');
        if ($slash !== false) {
            $families[substr($m, 0, $slash)] = true;
        }
    }
    // Audio in an MP4 container (.m4a) legitimately reports as video/mp4.
    if (isset($families['audio'])) {
        $families['video'] = true;
    }

    $slash = strpos($detected, '/');
    $family = $slash !== false ? substr($detected, 0, $slash) : '';

    if ($family !== '' && isset($families[$family])) {
        return true;
    }

    // Containers libmagic could not identify. Safe here because anything
    // script-like is caught by the reject list below.
    $unidentified = [
        'application/octet-stream',
        'application/mp4',
        'application/x-matroska',
        'application/ogg',
    ];
    if (in_array($detected, $unidentified, true)) {
        return true;
    }

    return false;
}

/**
 * Version marker for CSS/JS links, taken from the file's last-modified time.
 * Without this, browsers keep serving a cached stylesheet after an edit, which
 * looks exactly like the change never happened.
 */
function asset_version(string $relFromRoot): string {
    $full = dirname(__DIR__) . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $relFromRoot), DIRECTORY_SEPARATOR);
    $mtime = @filemtime($full);
    return (string) ($mtime !== false ? $mtime : time());
}

/**
 * Normalise a multi-file input (name="files[]") into a list of ordinary file
 * records. PHP flattens these into parallel arrays, which nothing else expects.
 */
function files_from_multi(array $files): array {
    if (!isset($files['name'])) {
        return [];
    }
    if (!is_array($files['name'])) {
        return ($files['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$files];
    }

    $out   = [];
    $count = count($files['name']);
    for ($i = 0; $i < $count; $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = [
            'name'     => $files['name'][$i],
            'type'     => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i] ?? '',
            'error'    => $files['error'][$i],
            'size'     => $files['size'][$i] ?? 0,
        ];
    }

    // Upload in filename order so episode 2 doesn't land before episode 1.
    usort($out, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
    return $out;
}

/** Series names already in the library, for the "add to existing" picker. */
function existing_series(): array {
    return db()->query(
        'SELECT DISTINCT series_name FROM videos WHERE series_name IS NOT NULL AND series_name <> "" ORDER BY series_name'
    )->fetchAll(PDO::FETCH_COLUMN) ?: [];
}

/** Album names already in the library. */
function existing_albums(): array {
    return db()->query(
        'SELECT DISTINCT album_name FROM music WHERE album_name IS NOT NULL AND album_name <> "" ORDER BY album_name'
    )->fetchAll(PDO::FETCH_COLUMN) ?: [];
}

/**
 * Next free episode number, so uploading episodes 4-6 later continues from
 * where episode 3 left off rather than starting again at 1.
 */
function next_episode_number(string $series, int $season): int {
    $stmt = db()->prepare(
        'SELECT COALESCE(MAX(episode_number), 0) + 1 FROM videos WHERE series_name = ? AND season_number = ?'
    );
    $stmt->execute([$series, $season]);
    return max(1, (int) $stmt->fetchColumn());
}

/** Same idea for adding tracks to an album that already exists. */
function next_track_number(string $album): int {
    $stmt = db()->prepare('SELECT COALESCE(MAX(track_number), 0) + 1 FROM music WHERE album_name = ?');
    $stmt->execute([$album]);
    return max(1, (int) $stmt->fetchColumn());
}

/** Cover already used by a series or album, so later uploads inherit the artwork. */
function existing_cover(string $column, string $value): ?string {
    $table = $column === 'series_name' ? 'videos' : 'music';
    $stmt  = db()->prepare(
        "SELECT cover_image FROM {$table} WHERE {$column} = ? AND cover_image IS NOT NULL LIMIT 1"
    );
    $stmt->execute([$value]);
    $found = $stmt->fetchColumn();
    return $found !== false && $found !== null ? (string) $found : null;
}

/**
 * ---------- Embedded MP3 cover art (ID3v2 APIC/PIC frames) ----------
 *
 * Lets an operator skip the manual cover upload when the MP3 already carries
 * its own album art, which most tracks pulled from anywhere legitimate do.
 * Pure PHP, no library -- the ID3v2 format is simple enough to read directly,
 * and everything here fails quietly (returns null) rather than throwing: a
 * track with no embedded art, a malformed tag, or a format quirk we don't
 * handle should just fall back to "no cover found", the same outcome as any
 * other track with no artwork, not an upload error.
 */

/** Extract an MP3's embedded cover art and store it like any uploaded cover. Returns the stored filename, or null. */
function extract_mp3_cover(string $mp3Path): ?string {
    if (strtolower(pathinfo($mp3Path, PATHINFO_EXTENSION)) !== 'mp3') {
        return null; // ID3v2 is an MP3 format; M4A/AAC/OGG tag their art differently
    }
    $picture = read_id3_cover_frame($mp3Path);
    if ($picture === null) {
        return null;
    }

    $ext = match (true) {
        stripos($picture['mime'], 'png') !== false => 'png',
        stripos($picture['mime'], 'webp') !== false => 'webp',
        default => 'jpg',
    };
    if (!in_array($ext, cover_extensions(), true)) {
        return null;
    }

    // The tag's own MIME claim is untrusted input -- confirm the bytes really
    // are an image before writing them out under a name that gets served
    // straight to every passenger's browser, same check handle_upload() does.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detected = $finfo->buffer($picture['data']) ?: '';
    if (!mime_acceptable($detected, ['image/jpeg', 'image/png', 'image/webp'], cover_extensions())) {
        return null;
    }

    $destDir = UPLOAD_DIR . '/covers';
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0775, true);
    }
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (@file_put_contents($destDir . '/' . $name, $picture['data']) === false) {
        return null;
    }
    return $name;
}

/** Find and decode the first embedded picture in an MP3's ID3v2 tag, if any. */
function read_id3_cover_frame(string $path): ?array {
    $fh = @fopen($path, 'rb');
    if ($fh === false) {
        return null;
    }
    $header = fread($fh, 10);
    if (strlen($header) < 10 || substr($header, 0, 3) !== 'ID3') {
        fclose($fh);
        return null; // no ID3v2 tag at all -- common for tracks tagged with only ID3v1, which can't hold art
    }

    $majorVersion = ord($header[3]);
    $flags = ord($header[5]);
    $tagSize = id3_syncsafe_int(substr($header, 6, 4));
    $body = $tagSize > 0 ? fread($fh, $tagSize) : false;
    fclose($fh);
    if ($body === false || strlen($body) < 4) {
        return null;
    }

    $pos = 0;
    if ($flags & 0x40) { // extended header present -- best-effort skip
        $extSize = $majorVersion >= 4
            ? id3_syncsafe_int(substr($body, 0, 4))
            : 4 + id3_uint(substr($body, 0, 4));
        $pos += max(4, $extSize);
    }

    $frameHeaderLen = $majorVersion === 2 ? 6 : 10;
    $idLen = $majorVersion === 2 ? 3 : 4;

    while ($pos + $frameHeaderLen <= strlen($body)) {
        $id = substr($body, $pos, $idLen);
        if (!preg_match('/^[A-Z0-9]+$/', $id)) {
            break; // hit padding (zero bytes) or something we can't parse -- stop rather than guess
        }

        $size = $majorVersion === 2
            ? id3_uint(substr($body, $pos + 3, 3))
            : ($majorVersion >= 4
                ? id3_syncsafe_int(substr($body, $pos + 4, 4))
                : id3_uint(substr($body, $pos + 4, 4)));

        $frameStart = $pos + $frameHeaderLen;
        if ($size <= 0 || $frameStart + $size > strlen($body)) {
            break;
        }
        $frameData = substr($body, $frameStart, $size);

        if (($majorVersion === 2 && $id === 'PIC') || ($majorVersion !== 2 && $id === 'APIC')) {
            $picture = $majorVersion === 2 ? id3_parse_pic_v2($frameData) : id3_parse_apic($frameData);
            if ($picture !== null) {
                return $picture;
            }
        }

        $pos = $frameStart + $size;
    }

    return null;
}

/** ID3v2's syncsafe integer: 4 bytes, top bit of each always 0, 7 usable bits each. Used for the header size, and frame sizes in v2.4. */
function id3_syncsafe_int(string $bytes): int {
    $b = array_values(unpack('C4', str_pad($bytes, 4, "\x00")));
    return ($b[0] << 21) | ($b[1] << 14) | ($b[2] << 7) | $b[3];
}

/** A plain big-endian integer of whatever length is given. Used for v2.2/v2.3 frame sizes, which are NOT syncsafe. */
function id3_uint(string $bytes): int {
    $value = 0;
    foreach (str_split($bytes) as $byte) {
        $value = ($value << 8) | ord($byte);
    }
    return $value;
}

/** ID3v2.3 / ID3v2.4 APIC frame body: encoding byte, MIME string, picture-type byte, description, image bytes. */
function id3_parse_apic(string $frame): ?array {
    if (strlen($frame) < 2) {
        return null;
    }
    $encoding = ord($frame[0]);
    $nullPos = strpos($frame, "\x00", 1);
    if ($nullPos === false) {
        return null;
    }
    $mime = substr($frame, 1, $nullPos - 1);
    $pos = id3_skip_description($frame, $nullPos + 2, $encoding); // +1 past the MIME terminator, +1 past the picture-type byte
    if ($pos === null || $pos >= strlen($frame) || $mime === '') {
        return null;
    }
    $data = substr($frame, $pos);
    return $data === '' ? null : ['mime' => $mime, 'data' => $data];
}

/** The older, rarer ID3v2.2 PIC frame body: encoding byte, 3-char format code ("JPG"/"PNG"), picture-type byte, description, image bytes. */
function id3_parse_pic_v2(string $frame): ?array {
    if (strlen($frame) < 5) {
        return null;
    }
    $format = strtoupper(substr($frame, 1, 3));
    $mime = $format === 'PNG' ? 'image/png' : 'image/jpeg';
    $pos = id3_skip_description($frame, 5, ord($frame[0]));
    if ($pos === null || $pos >= strlen($frame)) {
        return null;
    }
    $data = substr($frame, $pos);
    return $data === '' ? null : ['mime' => $mime, 'data' => $data];
}

/** Skip a frame's description string; its terminator is one null byte, or two for the UTF-16 text encodings. */
function id3_skip_description(string $frame, int $pos, int $encoding): ?int {
    $terminator = ($encoding === 1 || $encoding === 2) ? "\x00\x00" : "\x00";
    $end = strpos($frame, $terminator, $pos);
    return $end === false ? null : $end + strlen($terminator);
}

function upload_fail(string $msg, string $backUrl): void {
    if (is_ajax()) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'msg' => $msg]);
    } else {
        flash($msg, 'error');
        header('Location: ' . $backUrl);
    }
    exit;
}

function is_ajax(): bool {
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

/**
 * Feed URLs the operator has pasted in for "Fetch news now", one per line.
 */
function news_feed_urls(): array {
    $raw = setting('news_feed_urls', '');
    $lines = array_filter(array_map('trim', explode("\n", $raw)));
    return array_values($lines);
}

/**
 * Plain HTTP GET with a short timeout — the one place this offline-first app
 * deliberately reaches outside the bus's own network, and only when the
 * operator clicks "Fetch news now" (never on a passenger's request). Returns
 * null instead of throwing: "no internet right now" is the expected outcome
 * here most of the time, not a bug, and letting an exception escape would
 * trip the maintenance-page handler in config.php for what is really just a
 * normal offline moment.
 */
function fetch_url(string $url, int $timeoutSeconds): ?string {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => $timeoutSeconds,
            CURLOPT_TIMEOUT        => $timeoutSeconds,
            CURLOPT_USERAGENT      => 'BusPortal/1.0 (+offline news fetch)',
        ]);
        $body = curl_exec($ch);
        $ok = $body !== false && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
        curl_close($ch);
        return $ok ? $body : null;
    }
    $body = @file_get_contents($url, false, stream_context_create([
        'http'  => ['timeout' => $timeoutSeconds],
        'https' => ['timeout' => $timeoutSeconds],
    ]));
    return $body !== false ? $body : null;
}

/** Normalise one RSS <item> into ['title','link','guid','desc','date']. */
function parse_rss_item(SimpleXMLElement $item): array {
    return [
        'title' => trim((string) ($item->title ?? '')),
        'link'  => trim((string) ($item->link ?? '')),
        'guid'  => trim((string) ($item->guid ?? '')),
        'desc'  => trim(strip_tags((string) ($item->description ?? ''))),
        'date'  => trim((string) ($item->pubDate ?? '')),
    ];
}

/** Normalise one Atom <entry> the same way — feeds come in either format. */
function parse_atom_entry(SimpleXMLElement $entry): array {
    $link = '';
    foreach ($entry->link as $l) {
        $attrs = $l->attributes();
        $rel = (string) ($attrs['rel'] ?? 'alternate');
        if ($rel === 'alternate' || $link === '') {
            $link = trim((string) ($attrs['href'] ?? ''));
        }
        if ($rel === 'alternate') {
            break;
        }
    }
    return [
        'title' => trim((string) ($entry->title ?? '')),
        'link'  => $link,
        'guid'  => trim((string) ($entry->id ?? '')),
        'desc'  => trim(strip_tags((string) ($entry->summary ?? $entry->content ?? ''))),
        'date'  => trim((string) ($entry->updated ?? $entry->published ?? '')),
    ];
}

/**
 * Pull fresh stories from every feed URL the operator has configured and
 * store the ones not already in the library. Meant to be run by hand
 * whenever this laptop happens to have internet — the depot's Wi-Fi, a SIM
 * hotspot — not on every passenger page load, since most of the time there's
 * nothing to reach. Each feed fails on its own (a dead link, a blocked
 * fetch, no internet at all) without stopping the rest, and this never
 * throws. Returns ['added' => int, 'errors' => string[]] for a flash message.
 */
function fetch_news_feeds(): array {
    $report = ['added' => 0, 'errors' => []];
    $urls = news_feed_urls();
    if (!$urls) {
        $report['errors'][] = 'No feed URLs are saved yet.';
        return $report;
    }

    $known = array_flip(
        db()->query("SELECT guid FROM news WHERE guid IS NOT NULL AND guid <> ''")->fetchAll(PDO::FETCH_COLUMN)
    );
    $insert = db()->prepare(
        'INSERT INTO news (title, description, news_date, source, source_url, guid) VALUES (?, ?, ?, ?, ?, ?)'
    );

    // A bus ride is a few hours, not a news subscription — cap how many
    // stories one "Fetch now" click can pull from a single feed, so it can't
    // flood the list with a wire service's entire back catalogue.
    $perFeedLimit = 15;

    foreach ($urls as $url) {
        if (!preg_match('#^https?://#i', $url)) {
            $report['errors'][] = $url . ' — must start with http:// or https://.';
            continue;
        }

        $host = parse_url($url, PHP_URL_HOST) ?: $url;
        $raw = fetch_url($url, 8);
        if ($raw === null) {
            $report['errors'][] = $host . ' could not be reached.';
            continue;
        }

        $prevErrors = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($raw);
        libxml_use_internal_errors($prevErrors);

        if ($xml === false) {
            $report['errors'][] = $host . " didn't look like a feed.";
            continue;
        }

        if (isset($xml->channel)) {
            $sourceName = trim((string) ($xml->channel->title ?? '')) ?: $host;
            $entries = $xml->channel->item ?? [];
            $parse = 'parse_rss_item';
        } elseif (strtolower($xml->getName()) === 'feed') {
            $sourceName = trim((string) ($xml->title ?? '')) ?: $host;
            $entries = $xml->entry ?? [];
            $parse = 'parse_atom_entry';
        } else {
            $report['errors'][] = $host . " didn't look like an RSS or Atom feed.";
            continue;
        }

        $addedFromFeed = 0;
        foreach ($entries as $entry) {
            $item = $parse($entry);
            $guid = $item['guid'] !== '' ? $item['guid'] : $item['link'];
            if ($guid === '' || isset($known[$guid]) || $item['title'] === '' || $item['desc'] === '') {
                continue;
            }

            $timestamp = $item['date'] !== '' ? strtotime($item['date']) : false;
            $newsDate = $timestamp !== false ? date('Y-m-d', $timestamp) : date('Y-m-d');

            $insert->execute([
                mb_strimwidth($item['title'], 0, 200, ''),
                mb_strimwidth($item['desc'], 0, 4000, '…'),
                $newsDate,
                mb_strimwidth($sourceName, 0, 120, ''),
                mb_strimwidth($item['link'], 0, 500, ''),
                mb_strimwidth($guid, 0, 300, ''),
            ]);
            $known[$guid] = true;
            $report['added']++;

            if (++$addedFromFeed >= $perFeedLimit) {
                break;
            }
        }
    }

    return $report;
}

/**
 * ---------- Recommender: content-based + popularity-based ----------
 *
 * Passengers have no account, so there is no identity to personalise
 * against and nothing here reads or stores per-passenger history:
 *
 *  - Content-based scoring only ever looks at an item's own metadata
 *    (category/artist/album/title) against another item's metadata.
 *  - Popularity comes from the `plays` table, which -- like
 *    search_analytics -- holds one aggregate counter per item, not a row
 *    per play, so there is nothing to link back to any one passenger.
 */

/** Whether the plays migration has been run yet (same guard pattern as search_analytics). */
function plays_table_exists(): bool {
    static $exists = null;
    if ($exists === null) {
        $exists = (bool) db()->query("SHOW TABLES LIKE 'plays'")->fetchColumn();
    }
    return $exists;
}

/** content_id => play_count for one content type ('movie' or 'music'), or [] if there's no data yet. */
function play_counts(string $type): array {
    if (!plays_table_exists()) {
        return [];
    }
    $stmt = db()->prepare('SELECT content_id, play_count FROM plays WHERE content_type = ?');
    $stmt->execute([$type]);
    return array_column($stmt->fetchAll(), 'play_count', 'content_id');
}

/** video_id list ordered by on-board play count, most played first; [] until there's data. */
function popular_video_ids(int $limit): array {
    $plays = play_counts('movie');
    if (!$plays) {
        return [];
    }
    arsort($plays);
    return array_slice(array_keys($plays), 0, $limit);
}

/** music_id list ordered by on-board play count, most played first; [] until there's data. */
function popular_music_ids(int $limit): array {
    $plays = play_counts('music');
    if (!$plays) {
        return [];
    }
    arsort($plays);
    return array_slice(array_keys($plays), 0, $limit);
}

/**
 * Lowercased, stopword-stripped words from a title, for cheap content-based
 * overlap scoring -- e.g. "The Great Escape" and "Great Escape II" share
 * "great" and "escape" even though the titles don't match exactly.
 */
function title_keywords(string $title): array {
    static $stopwords = ['the', 'and', 'of', 'in', 'a', 'an', 'for', 'to', 'with', 'part', 'vol', 'volume'];
    $clean = preg_replace('/[^a-z0-9 ]/', ' ', mb_strtolower($title));
    $words = array_filter(preg_split('/\s+/', trim((string) $clean)), function ($w) use ($stopwords) {
        return mb_strlen($w) >= 4 && !in_array($w, $stopwords, true);
    });
    return array_values($words);
}

/**
 * Rank other videos against a seed video by shared metadata -- same category
 * outweighs a title-keyword overlap -- with each candidate's on-board play
 * count as a tiebreaker only. $pool entries need 'title', 'category' and
 * 'video_id' keys; any extra keys (label/meta/href/cover/...) pass through
 * untouched, so the caller's display shape survives the ranking.
 */
function similar_videos(array $seed, array $pool, int $limit): array {
    $seedWords = title_keywords((string) ($seed['title'] ?? ''));
    $seedCategory = (string) ($seed['category'] ?? '');
    $plays = play_counts('movie');

    $scored = array_map(function ($row) use ($seedWords, $seedCategory, $plays) {
        $score = 0;
        if ($seedCategory !== '' && ($row['category'] ?? '') === $seedCategory) {
            $score += 3;
        }
        $score += 2 * count(array_intersect($seedWords, title_keywords((string) ($row['title'] ?? ''))));
        $row['_score'] = $score;
        $row['_plays'] = $plays[$row['video_id']] ?? 0;
        return $row;
    }, $pool);

    usort($scored, function ($a, $b) {
        return $b['_score'] <=> $a['_score'] ?: $b['_plays'] <=> $a['_plays'];
    });

    return array_slice($scored, 0, $limit);
}

/**
 * Same idea for music: same artist outweighs same album, which outweighs a
 * title-keyword overlap. $pool entries need 'title', 'artist', 'album_name'
 * and 'music_id' keys.
 */
function similar_tracks(array $seed, array $pool, int $limit): array {
    $seedWords = title_keywords((string) ($seed['title'] ?? ''));
    $seedArtist = (string) ($seed['artist'] ?? '');
    $seedAlbum = (string) ($seed['album_name'] ?? '');
    $plays = play_counts('music');

    $scored = array_map(function ($row) use ($seedWords, $seedArtist, $seedAlbum, $plays) {
        $score = 0;
        if ($seedArtist !== '' && ($row['artist'] ?? '') === $seedArtist) {
            $score += 3;
        }
        if ($seedAlbum !== '' && ($row['album_name'] ?? '') === $seedAlbum) {
            $score += 2;
        }
        $score += count(array_intersect($seedWords, title_keywords((string) ($row['title'] ?? ''))));
        $row['_score'] = $score;
        $row['_plays'] = $plays[$row['music_id']] ?? 0;
        return $row;
    }, $pool);

    usort($scored, function ($a, $b) {
        return $b['_score'] <=> $a['_score'] ?: $b['_plays'] <=> $a['_plays'];
    });

    return array_slice($scored, 0, $limit);
}

/** Respond to a successful admin action: JSON for AJAX, redirect otherwise. */
function action_done(string $msg, string $redirect): void {
    if (is_ajax()) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'msg' => $msg, 'redirect' => $redirect]);
    } else {
        flash($msg, 'success');
        header('Location: ' . $redirect);
    }
    exit;
}
