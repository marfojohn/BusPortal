<?php
/**
 * Rendered by show_maintenance() (includes/functions.php) whenever an
 * uncaught error — almost always MySQL being stopped — hits the exception
 * handler in config.php. Must not call db() or setting(): if the database is
 * the thing that's down, this is the one page in the app that has to work
 * without it. Config/session state (APP_ROOT, e(), is_admin_script(),
 * asset_version()) is all filesystem/session based, so it's safe here.
 */
$assetBase = is_admin_script() ? '../' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Bus Portal · Under maintenance</title>
<link rel="stylesheet" href="<?= e($assetBase) ?>assets/css/app.css?v=<?= e(asset_version('assets/css/app.css')) ?>">
<script>
(function () {
  var t = null;
  try { t = localStorage.getItem("busportal-theme"); } catch (e) {}
  if (!t) t = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
  document.documentElement.setAttribute("data-theme", t);

  try {
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", function (e) {
      var stored = null;
      try { stored = localStorage.getItem("busportal-theme"); } catch (_) {}
      if (!stored) document.documentElement.setAttribute("data-theme", e.matches ? "dark" : "light");
    });
  } catch (e) {}
})();
</script>
<style>
  .maint-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
  .maint-card { max-width: 420px; width: 100%; padding: 40px 28px; text-align: center; }
  .maint-icon {
    width: 64px; height: 64px; margin: 0 auto 20px;
    border-radius: 50%; background: var(--surface-2); color: var(--gold-deep);
    display: grid; place-items: center;
  }
  [data-theme="dark"] .maint-icon { color: var(--gold); }
  .maint-icon svg { width: 30px; height: 30px; }
  .maint-title { font-size: 22px; font-weight: 800; letter-spacing: -0.02em; margin: 0 0 8px; }
  .maint-body { color: var(--muted); margin: 0; }
  .maint-status {
    display: inline-flex; align-items: center; gap: 8px;
    margin-top: 24px; color: var(--muted); font-size: 13px;
  }
  .maint-dot {
    width: 8px; height: 8px; border-radius: 50%; background: var(--gold);
    animation: bus-pulse 1.8s ease-in-out infinite;
  }
  .maint-hint {
    margin-top: 22px; padding-top: 18px; border-top: 1px solid var(--line);
    font-size: 13px; color: var(--muted); text-align: left;
  }
</style>
</head>
<body>

<div class="maint-wrap">
  <div class="card maint-card">
    <div class="maint-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M4 15.5V8a3 3 0 0 1 3-3h10a3 3 0 0 1 3 3v7.5a1 1 0 0 1-1 1h-1a2 2 0 1 1-4 0H9a2 2 0 1 1-4 0H5a1 1 0 0 1-1-1Z"/></svg>
    </div>
    <div class="eyebrow">Bus Portal</div>
    <h1 class="maint-title">We'll be back</h1>
    <p class="maint-body">The portal is under maintenance. Your movies, music and travel info will be back shortly &mdash; no need to do anything, this page will refresh itself.</p>

    <div class="maint-status">
      <span class="maint-dot" aria-hidden="true"></span>
      <span>Checking connection&hellip;</span>
    </div>

    <?php if (is_admin_script() && is_admin()): ?>
    <div class="maint-hint">
      <strong>Operator:</strong> this usually means MySQL has stopped. Open the XAMPP Control Panel and start MySQL (and Apache, if that's stopped too), then this page will recover on its own.
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
// Poll this same URL until it stops failing, then reload for real — the
// passenger never has to know to refresh manually.
(function poll() {
  setTimeout(function () {
    fetch(location.href, { cache: 'no-store' })
      .then(function (r) { if (r.ok) { location.reload(); } else { poll(); } })
      .catch(poll);
  }, 8000);
})();
</script>

</body>
</html>
