<?php $f = flash(); ?>
</main>

<nav class="tabbar" aria-label="Main navigation">
  <div class="tabbar-inner">
    <a class="tab-brand" href="index.php">
      <span class="brand-mark">B</span>
      <span>Bus Portal</span>
    </a>
    <a class="tab <?= $activeTab === 'home' ? 'active' : '' ?>" href="index.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>
      Home
    </a>
    <a class="tab <?= $activeTab === 'movies' ? 'active' : '' ?>" href="movies.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M10 9.5v5l4.5-2.5Z"/></svg>
      Movies
    </a>
    <a class="tab <?= $activeTab === 'music' ? 'active' : '' ?>" href="music.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V6l10-2v11.5"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="15.5" r="2.5"/></svg>
      Music
    </a>
    <a class="tab <?= $activeTab === 'news' ? 'active' : '' ?>" href="news.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h13v14H6a2 2 0 0 1-2-2Z"/><path d="M17 8h3v9a2 2 0 0 1-2 2"/><path d="M7.5 9h6M7.5 12.5h6M7.5 16h4"/></svg>
      News
    </a>
    <a class="tab <?= $activeTab === 'info' ? 'active' : '' ?>" href="info.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/></svg>
      Info
    </a>
  </div>

  <?php
    // Only meaningful once the rail exists (900px+, see the media query in
    // app.css) — sits outside .tabbar-inner on purpose, since the router
    // only ever replaces .tabbar-inner's contents on navigation (to carry
    // the active tab across pages), and this has nothing page-specific to
    // update on every swap.
    $railBusName = setting('bus_name', '');
    $railRoute   = setting('route_label', '');
  ?>
  <div class="rail-footer">
    <div class="rail-footer-status"><span class="rail-footer-dot" aria-hidden="true"></span>Offline · on board</div>
    <?php if ($railBusName !== '' || $railRoute !== ''): ?>
      <div class="rail-footer-route"><?= e(trim($railBusName . ($railBusName !== '' && $railRoute !== '' ? ' · ' : '') . $railRoute)) ?></div>
    <?php endif; ?>
    <button type="button" class="rail-footer-shortcuts" id="shortcutsOpen">
      <kbd>?</kbd> Keyboard shortcuts
    </button>
  </div>
</nav>

<!-- Mini bar: art, track, play, dismiss. Full controls live in the sheet below. -->
<div class="miniplayer" id="miniplayer">
  <div class="miniplayer-inner">
    <div class="miniplayer-card">
      <button class="mp-open" id="mpOpen" type="button" aria-label="Open the full player">
        <span class="mp-art" data-mp="art"></span>
        <span class="mp-main">
          <span class="mp-title" data-mp="title"></span>
          <span class="mp-artist" data-mp="artist"></span>
        </span>
      </button>
      <button class="mp-btn" data-mp="play" type="button" aria-label="Play or pause">
        <svg data-mp="icon-play" viewBox="0 0 24 24" fill="currentColor" style="display:none;"><path d="M8 5.5v13l11-6.5Z"/></svg>
        <svg data-mp="icon-pause" viewBox="0 0 24 24" fill="currentColor"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
      </button>
      <button class="mp-btn mp-btn-sm mp-dismiss" id="mpClose" type="button" aria-label="Stop and close the player">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>
    <div class="mp-line"><div class="mp-line-fill" data-mp="fill"></div></div>
  </div>
</div>

<!-- Expanded now-playing sheet -->
<div class="nowplaying" id="nowPlaying" role="dialog" aria-label="Now playing" aria-hidden="true">
  <div class="np-head">
    <button class="np-icon" id="npCollapse" type="button" aria-label="Close the full player">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
    </button>
    <span class="np-heading">Now playing</span>
    <span class="np-icon" aria-hidden="true"></span>
  </div>

  <div class="np-art-wrap">
    <div class="np-art" data-mp="art"></div>
  </div>

  <div class="np-meta">
    <div class="np-title" data-mp="title"></div>
    <div class="np-artist" data-mp="artist"></div>
  </div>

  <div class="np-seek" data-mp="seek" role="slider" aria-label="Seek" tabindex="0">
    <div class="np-seek-fill" data-mp="fill"></div>
  </div>
  <div class="np-times">
    <span data-mp="now">0:00</span>
    <span data-mp="dur">0:00</span>
  </div>

  <div class="np-controls">
    <button class="np-btn np-btn-sm" data-mp="shuffle" type="button" aria-label="Shuffle" aria-pressed="false">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 3h5v5M4 20l16-16M16 21h5v-5M4 4l5 5M15 15l6 6"/></svg>
    </button>
    <button class="np-btn" data-mp="prev" type="button" aria-label="Previous track">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M7 6h2.5v12H7zM20 6v12l-9.5-6Z"/></svg>
    </button>
    <button class="np-btn np-btn-lg" data-mp="play" type="button" aria-label="Play or pause">
      <svg data-mp="icon-play" viewBox="0 0 24 24" fill="currentColor" style="display:none;"><path d="M8 5.5v13l11-6.5Z"/></svg>
      <svg data-mp="icon-pause" viewBox="0 0 24 24" fill="currentColor"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
    </button>
    <button class="np-btn" data-mp="next" type="button" aria-label="Next track">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M14.5 6H17v12h-2.5zM4 6l9.5 6L4 18Z"/></svg>
    </button>
    <button class="np-btn np-btn-sm" data-mp="repeat" type="button" aria-label="Repeat" data-mode="off">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 2l4 4-4 4"/><path d="M3 12v-1a4 4 0 0 1 4-4h14"/><path d="M7 22l-4-4 4-4"/><path d="M21 12v1a4 4 0 0 1-4 4H3"/></svg>
      <span class="mp-badge" data-mp="repeat-one" hidden>1</span>
    </button>
  </div>
</div>

<audio id="audioEl"></audio>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
<?php if ($f): ?>
<div id="flashData" data-msg="<?= e($f['msg']) ?>" data-type="<?= e($f['type']) ?>" hidden></div>
<?php endif; ?>

<!-- Important-announcement popup: polled for from every passenger page, not
     just News (assets/js/announcement.js). Lives outside <main> so the
     router's page swaps never tear it down mid-countdown. -->
<div class="announce-pop" id="announcePop" role="alertdialog" aria-live="assertive" aria-hidden="true">
  <div class="announce-pop-card">
    <div class="announce-pop-head">
      <span class="announce-pop-badge">Announcement</span>
      <button class="announce-pop-close" id="announceClose" type="button" aria-label="Dismiss">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>
    <div class="announce-pop-title" id="announceTitle"></div>
    <div class="announce-pop-excerpt" id="announceExcerpt"></div>
    <div class="announce-pop-actions">
      <a class="btn btn-primary btn-sm" id="announceOpen" href="news.php">Open</a>
      <button class="btn btn-quiet btn-sm" id="announceDismiss" type="button">Dismiss</button>
    </div>
  </div>
</div>

<!-- Keyboard shortcuts help, opened with "?" or the rail button (assets/js/app.js).
     Lives outside <main> like the other overlays so it survives router page swaps. -->
<div class="shortcuts-help" id="shortcutsHelp" role="dialog" aria-label="Keyboard shortcuts" aria-hidden="true">
  <div class="shortcuts-card">
    <div class="shortcuts-head">
      <strong>Keyboard shortcuts</strong>
      <button class="announce-pop-close" id="shortcutsClose" type="button" aria-label="Close">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>
    <p class="muted small" style="margin:0 0 12px;">Work anywhere a movie or track is playing.</p>
    <div class="shortcuts-list">
      <div><kbd>Space</kbd><span>Play / pause</span></div>
      <div><kbd>&larr;</kbd><kbd>&rarr;</kbd><span>Seek 10 seconds back / forward</span></div>
      <div><kbd>N</kbd><span>Next episode, or next track</span></div>
      <div><kbd>P</kbd><span>Previous track</span></div>
      <div><kbd>M</kbd><span>Mute / unmute</span></div>
      <div><kbd>F</kbd><span>Rotate / fullscreen the video</span></div>
      <div><kbd>/</kbd><span>Jump to the search box</span></div>
      <div><kbd>Esc</kbd><span>Close the player sheet or this panel</span></div>
      <div><kbd>?</kbd><span>Show this panel</span></div>
    </div>
  </div>
</div>

<script src="assets/js/app.js?v=<?= asset_version('assets/js/app.js') ?>"></script>
<script src="assets/js/announcement.js?v=<?= asset_version('assets/js/announcement.js') ?>"></script>
</body>
</html>
