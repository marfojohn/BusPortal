<?php
/**
 * Bus Portal configuration.
 * XAMPP defaults: user "root" with an empty password.
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'bus_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

/** Upload limits (also raise upload_max_filesize / post_max_size in php.ini — see README). */
/** Bump when files are replaced — shown in the admin footer so you can confirm
 *  the copy on disk is the one you meant to install. */
define('APP_BUILD', '2026-07-23-g');

define('MAX_VIDEO_BYTES', 4 * 1024 * 1024 * 1024); // 4 GB
define('MAX_MUSIC_BYTES', 100 * 1024 * 1024);      // 100 MB
define('MAX_IMAGE_BYTES', 8 * 1024 * 1024);        // 8 MB
define('MAX_COVER_BYTES', 5 * 1024 * 1024);        // 5 MB — movie/track cover art

define('APP_ROOT', __DIR__);
define('UPLOAD_DIR', APP_ROOT . '/uploads');

if (session_status() === PHP_SESSION_NONE) {
    // Passengers and the operator share the same Wi-Fi network, so the admin
    // session cookie gets the same hardening it would need on the open
    // internet: JS can't read it (httponly), and it's never sent on a
    // cross-site request (samesite=Strict) — not that a fully offline app
    // has a "cross-site" in the normal sense, but it costs nothing here and
    // closes off session-fixation-style tricks from another device on the
    // same hotspot.
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

require_once APP_ROOT . '/includes/functions.php';

// If MySQL is stopped (or anything else fails uncaught), passengers would
// otherwise see a raw PHP/PDO fatal error — a stack trace, and on some setups
// the DB credentials in it. Show the maintenance page instead; the real error
// still goes to Apache's error log for whoever is fixing it.
set_exception_handler(function (Throwable $e): void {
    error_log('[bus-portal] uncaught ' . get_class($e) . ': ' . $e->getMessage());
    show_maintenance();
});
