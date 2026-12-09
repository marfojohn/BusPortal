(function () {
  "use strict";

  function escapeHtml(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  // Deterministic hash -> HSL gradient, so a title with no cover art still
  // gets a stable, distinguishable tile colour. This mirrors what the
  // server-side poster_style() helper does for the default lists, just
  // computed client-side since search results are rendered in the browser.
  function colorFor(str) {
    var hash = 0;
    for (var i = 0; i < str.length; i++) {
      hash = (hash << 5) - hash + str.charCodeAt(i);
      hash |= 0;
    }
    var hue = Math.abs(hash) % 360;
    return "background: linear-gradient(135deg, hsl(" + hue + ", 62%, 45%), hsl(" + ((hue + 40) % 360) + ", 62%, 32%));";
  }

  function renderMovies(items) {
    if (!items.length) return "";
    var html = '<div class="media-grid">';
    items.forEach(function (m) {
      var initial = escapeHtml((m.title || "?").charAt(0).toUpperCase());
      var badge = '<span class="watched-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>Watched</span>';
      var thumb;
      if (m.cover) {
        thumb = '<div class="media-thumb"><img src="uploads/covers/' + escapeHtml(m.cover) + '" alt="" loading="lazy">' + badge
          + '<span class="play-badge"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg></span></div>';
      } else {
        thumb = '<div class="media-thumb is-generated" style="' + colorFor(m.title || "") + '"><span class="poster-initial">' + initial + '</span>' + badge
          + '<span class="play-badge"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5Z"/></svg></span></div>';
      }
      html += '<a class="media-card" data-video-id="' + (m.id || "") + '" href="' + escapeHtml(m.href) + '">' + thumb
        + '<div class="title">' + escapeHtml(m.title) + '</div>'
        + '<div class="meta">' + escapeHtml(m.meta || "") + '</div></a>';
    });
    html += "</div>";
    return html;
  }

  function renderMusic(items) {
    if (!items.length) return "";
    var html = '<div class="card rowlist" role="list">';
    items.forEach(function (t) {
      var initial = escapeHtml((t.title || "?").charAt(0).toUpperCase());
      var subLine = t.artist + (t.album ? " · " + t.album : "");
      var icon = t.cover
        ? '<span class="row-icon"><img src="uploads/covers/' + escapeHtml(t.cover) + '" alt="" loading="lazy"></span>'
        : '<span class="row-icon is-generated" style="' + colorFor(t.title + "|" + t.artist) + '">' + initial + '</span>';
      // data-src / data-title / data-artist / data-cover match exactly what
      // app.js's bindTrackRows() reads from server-rendered .track rows, so
      // these behave identically once the queue is rebuilt around them.
      html += '<button type="button" class="rowitem track" role="listitem"'
        + ' data-src="' + escapeHtml(t.src) + '"'
        + ' data-title="' + escapeHtml(t.title) + '"'
        + ' data-artist="' + escapeHtml(subLine) + '"'
        + ' data-cover="' + (t.cover ? "uploads/covers/" + escapeHtml(t.cover) : "") + '"'
        + ' data-id="' + (t.id || "") + '">'
        + icon
        + '<span class="row-main"><span class="row-title" style="display:block;">' + escapeHtml(t.title) + '</span>'
        + '<span class="row-sub" style="display:block;">' + escapeHtml(subLine) + '</span></span>'
        + '</button>';
    });
    html += "</div>";
    return html;
  }

  // Tells app.js's music player to re-scan the page for .track rows. Needed
  // every time search results are shown or hidden, since that changes which
  // rows are visible (and app.js filters out anything under a [hidden]
  // ancestor when it rebuilds the playback queue).
  function refreshPlayerQueue() {
    if (window.BusPortalPlayer && typeof window.BusPortalPlayer.refreshTracks === "function") {
      window.BusPortalPlayer.refreshTracks();
    }
  }

  function bindOne(input) {
    // Router swaps replace #searchInput with a fresh element each time, so
    // this flag only ever guards against binding the *same* element twice
    // (e.g. the immediate call below plus app.js's initPage() hook, both
    // firing on the very first hard page load).
    if (input.dataset.searchBound === "1") return;
    input.dataset.searchBound = "1";

    var type = input.getAttribute("data-search-type") || "all";
    var resultsBox = document.getElementById("searchResults");
    var emptyBox = document.getElementById("searchEmpty");
    var defaultBox = document.getElementById("defaultContent");
    var timer = null;

    function showDefault() {
      if (resultsBox) { resultsBox.hidden = true; resultsBox.innerHTML = ""; }
      if (emptyBox) emptyBox.hidden = true;
      if (defaultBox) defaultBox.hidden = false;
      refreshPlayerQueue();
    }

    function runSearch(query) {
      fetch("search.php?q=" + encodeURIComponent(query) + "&type=" + encodeURIComponent(type))
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (input.value.trim() !== query) return; // stale response, passenger kept typing

          if (!data.has_results) {
            if (resultsBox) { resultsBox.hidden = true; resultsBox.innerHTML = ""; }
            if (emptyBox) emptyBox.hidden = false;
          } else {
            var html = "";
            if (type !== "music") html += renderMovies(data.movies || []);
            if (type !== "movies") html += renderMusic(data.music || []);
            if (emptyBox) emptyBox.hidden = true;
            if (resultsBox) { resultsBox.innerHTML = html; resultsBox.hidden = false; }
            if (window.BusPortalPlayer && typeof window.BusPortalPlayer.markWatched === "function") {
              window.BusPortalPlayer.markWatched();
            }
          }
          if (defaultBox) defaultBox.hidden = true;

          refreshPlayerQueue();
        })
        .catch(function () {
          // Leave whatever was last on screen rather than showing an error state.
        });
    }

    input.addEventListener("input", function () {
      var query = input.value.trim();
      clearTimeout(timer);

      if (query.length < 2) {
        showDefault();
        return;
      }

      timer = setTimeout(function () { runSearch(query); }, 300);
    });
  }

  function init() {
    var input = document.getElementById("searchInput");
    if (!input) return; // this page has no search box — nothing to do
    bindOne(input);
  }

  // Exposed so app.js can re-run this after every router swap, and so a
  // page can load search.js once and have it "just work" on later
  // in-app navigations to movies.php / music.php without reloading it.
  window.BusPortalSearch = { init: init };

  // Elements before this <script> tag in the document are already parsed
  // and in the DOM even though DOMContentLoaded hasn't fired yet, so it's
  // safe to bind immediately rather than waiting for that event.
  init();
})();
