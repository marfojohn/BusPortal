<?php
/**
 * Admin page header.
 * Expects: $pageTitle (string), $activeNav (dashboard|upload|import|media|news|contacts|route)
 */
$pageTitle = $pageTitle ?? 'Admin';
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($pageTitle) ?> · Admin · Bus Portal</title>
<link rel="stylesheet" href="../assets/css/app.css?v=<?= asset_version('assets/css/app.css') ?>">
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
</head>
<body>

<header class="topbar admin-topbar">
  <div class="topbar-inner">
    <a class="brand" href="dashboard.php">
      <span class="brand-mark">B</span>
      <span>Admin</span>
    </a>
    <div style="display:flex; gap:8px; align-items:center;">
      <button class="icon-btn" id="themeToggle" type="button" aria-label="Switch between light and dark mode">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 12.8A8.5 8.5 0 1 1 11.2 3a6.6 6.6 0 0 0 9.8 9.8Z"/></svg>
      </button>
      <a class="btn btn-quiet btn-sm" href="logout.php">Log out</a>
    </div>
  </div>
</header>

<main class="wrap" style="padding-bottom:40px;">

<nav class="seg" style="margin-top:16px;" aria-label="Admin sections">
  <a class="btn btn-sm <?= $activeNav === 'dashboard' ? 'btn-primary' : 'btn-quiet' ?>" href="dashboard.php">Dashboard</a>
  <a class="btn btn-sm <?= $activeNav === 'upload' ? 'btn-primary' : 'btn-quiet' ?>" href="upload.php">Upload</a>
  <a class="btn btn-sm <?= $activeNav === 'import' ? 'btn-primary' : 'btn-quiet' ?>" href="import.php">Import</a>
  <a class="btn btn-sm <?= $activeNav === 'media' ? 'btn-primary' : 'btn-quiet' ?>" href="media.php">Media</a>
  <a class="btn btn-sm <?= $activeNav === 'news' ? 'btn-primary' : 'btn-quiet' ?>" href="news.php">News</a>
  <a class="btn btn-sm <?= $activeNav === 'contacts' ? 'btn-primary' : 'btn-quiet' ?>" href="contacts.php">Contacts</a>
  <a class="btn btn-sm <?= $activeNav === 'route' ? 'btn-primary' : 'btn-quiet' ?>" href="route.php">Route</a>
</nav>
