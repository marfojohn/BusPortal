<?php
/**
 * Passenger page header.
 * Expects: $pageTitle (string), $activeTab (home|movies|music|news|info)
 */
$pageTitle = $pageTitle ?? 'Bus Portal';
$activeTab = $activeTab ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($pageTitle) ?> · <?= e(setting('bus_name', 'Bus Portal')) ?></title>
<link rel="stylesheet" href="assets/css/app.css?v=<?= asset_version('assets/css/app.css') ?>">
<script>
/* Apply saved theme + sidebar (expanded/collapsed) state before paint, so
   neither flashes to its default and then jumps once app.js runs. */
(function () {
  var t = null;
  try { t = localStorage.getItem("busportal-theme"); } catch (e) {}
  if (!t) t = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
  document.documentElement.setAttribute("data-theme", t);

  // No explicit toggle yet, so keep following the device's setting live —
  // pages here swap via fetch rather than a full reload, so without this a
  // phone that flips to dark mode at sunset wouldn't be noticed until the
  // passenger happened to reload.
  try {
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", function (e) {
      var stored = null;
      try { stored = localStorage.getItem("busportal-theme"); } catch (_) {}
      if (!stored) document.documentElement.setAttribute("data-theme", e.matches ? "dark" : "light");
    });
  } catch (e) {}

  var s = null;
  try { s = localStorage.getItem("busportal-sidebar"); } catch (e) {}
  if (s === "collapsed") document.documentElement.setAttribute("data-sidebar", "collapsed");
})();
</script>
</head>
<body class="has-sidebar<?= $activeTab === 'home' ? ' is-home' : '' ?>">

<header class="topbar">
  <div class="topbar-inner">
    <button class="icon-btn sidebar-toggle" id="sidebarToggle" type="button" aria-label="Expand or collapse the sidebar" aria-pressed="false">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <a class="brand" href="index.php">
      <span class="brand-mark">B</span>
      <span>Bus Portal</span>
    </a>
    <button class="icon-btn" id="themeToggle" type="button" aria-label="Switch between light and dark mode">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        <path d="M21 12.8A8.5 8.5 0 1 1 11.2 3a6.6 6.6 0 0 0 9.8 9.8Z"/>
      </svg>
    </button>
  </div>
</header>

<main class="wrap">
