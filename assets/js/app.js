/* Bus Portal client behaviour. No frameworks, no network dependencies.
 *
 * Pages are swapped with fetch() rather than full navigation, so the <audio>
 * element in the footer is never destroyed and music keeps playing while the
 * passenger browses. If anything here fails, links fall back to normal loads.
 */

(function () {
  "use strict";

  /* ---------- Small storage helper ----------
     Wrapped in try/catch because private-browsing modes can throw on write. */
  var Store = {
    get: function (key, fallback) {
      try {
        var raw = localStorage.getItem("busportal:" + key);
        return raw ? JSON.parse(raw) : fallback;
      } catch (e) { return fallback; }
    },
    set: function (key, value) {
      try { localStorage.setItem("busportal:" + key, JSON.stringify(value)); } catch (e) {}
    },
    del: function (key) {
      try { localStorage.removeItem("busportal:" + key); } catch (e) {}
    }
  };

  /* ---------- Play tracking ----------
     Fire-and-forget, aggregate-only (see track_play.php / includes/functions.php
     plays table) -- powers the popularity half of the recommender. Never lets
     a failure touch actual playback. */
  function trackPlay(type, id) {
    if (!id) return;
    try {
      fetch("track_play.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ type: type, id: id })
      });
    } catch (e) {}
  }

  /* ---------- Toast ---------- */
  var toastTimer = null;
  window.showToast = function (msg, type) {
    var el = document.getElementById("toast");
    if (!el) return;
    el.textContent = msg;
    el.className = "toast show" + (type === "error" ? " error" : "");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.className = "toast"; }, 3200);
  };

  /* ================================================================
     MUSIC PLAYER
     State lives at module scope so it survives page swaps. The queue is
     captured when the music page is seen and kept afterwards, which is
     what lets next/previous work from any page.
     ================================================================ */
  var audio, mini, sheet;
  var dismissed = false;   // player hidden by the close button until a new track starts

  /* Controls exist twice — mini bar and expanded sheet — so everything is
     addressed by data-mp attribute and updated as a group. */
  function mp(name) {
    return Array.prototype.slice.call(document.querySelectorAll('[data-mp="' + name + '"]'));
  }
  function mpEach(name, fn) { mp(name).forEach(fn); }
  function mpText(name, value) {
    mpEach(name, function (el) { el.textContent = value; });
  }

  var queue = [];
  var current = -1;
  var shuffle = false;
  var repeatMode = "off";
  var order = [];
  var lastSave = 0;

  function buildOrder() {
    order = queue.map(function (_, i) { return i; });
    if (shuffle) {
      for (var i = order.length - 1; i > 0; i--) {
        var j = Math.floor(Math.random() * (i + 1));
        var t = order[i]; order[i] = order[j]; order[j] = t;
      }
      if (current >= 0) {
        var at = order.indexOf(current);
        if (at > 0) { order.splice(at, 1); order.unshift(current); }
      }
    }
  }

  function setIcons(playing) {
    mpEach("icon-play", function (el) { el.style.display = playing ? "none" : "block"; });
    mpEach("icon-pause", function (el) { el.style.display = playing ? "block" : "none"; });
  }

  /* Cover art, or the same generated poster the track list falls back to. */
  function setArt(item) {
    mpEach("art", function (el) {
      el.innerHTML = "";
      if (item.cover) {
        el.removeAttribute("style");
        var img = document.createElement("img");
        img.src = item.cover;
        img.alt = "";
        el.appendChild(img);
      } else {
        el.setAttribute("style", item.posterBg || "");
        var span = document.createElement("span");
        span.className = "art-initial";
        span.textContent = item.initial || "";
        el.appendChild(span);
      }
    });
  }

  function showPlayer() {
    dismissed = false;
    if (mini) mini.classList.add("active");
  }

  function hidePlayer() {
    if (mini) mini.classList.remove("active");
    collapseSheet();
  }

  function expandSheet() {
    if (!sheet || !mini || !mini.classList.contains("active")) return;
    sheet.classList.add("open");
    sheet.setAttribute("aria-hidden", "false");
    document.body.classList.add("np-open");
  }

  function collapseSheet() {
    if (!sheet) return;
    sheet.classList.remove("open");
    sheet.setAttribute("aria-hidden", "true");
    document.body.classList.remove("np-open");
  }

  function fmt(sec) {
    if (!isFinite(sec) || sec < 0) return "0:00";
    var m = Math.floor(sec / 60), s = Math.floor(sec % 60);
    return m + ":" + (s < 10 ? "0" : "") + s;
  }

  function indexOfSrc(src) {
    for (var i = 0; i < queue.length; i++) {
      if (queue[i].src === src) return i;
    }
    return -1;
  }

  function saveMusic() {
    if (current < 0 || !queue[current]) return;
    Store.set("music", {
      src: queue[current].src,
      title: queue[current].title,
      artist: queue[current].artist,
      cover: queue[current].cover,
      posterBg: queue[current].posterBg,
      initial: queue[current].initial,
      time: audio ? audio.currentTime || 0 : 0,
      playing: audio ? !audio.paused : false,
      shuffle: shuffle,
      repeat: repeatMode
    });
  }

  function highlightRows() {
    var rows = document.querySelectorAll(".track[data-src]");
    var playingSrc = current >= 0 && queue[current] ? queue[current].src : null;
    Array.prototype.forEach.call(rows, function (r) {
      r.classList.toggle("playing", playingSrc !== null && r.getAttribute("data-src") === playingSrc);
    });
  }

  function playIndex(i, startAt, autoplay) {
    if (!audio || i < 0 || i >= queue.length) return;
    current = i;
    var item = queue[i];

    audio.src = item.src;
    mpText("title", item.title);
    mpText("artist", item.artist);
    setArt(item);
    showPlayer();     // clears the dismissed flag: a new track means a new session
    highlightRows();

    if (startAt > 0) {
      audio.addEventListener("loadedmetadata", function once() {
        audio.removeEventListener("loadedmetadata", once);
        try { audio.currentTime = startAt; } catch (e) {}
      });
    }

    if (autoplay !== false) {
      var p = audio.play();
      // Browsers block autoplay until the visitor interacts with the page;
      // a rejection just means it stays paused, which is acceptable.
      if (p && p.catch) { p.catch(function () {}); }
      trackPlay("music", item.id);   // only a real new play, never the silent resume-on-load
    }
    saveMusic();
  }

  function step(delta) {
    if (!queue.length) return;
    var pos = order.indexOf(current);
    if (pos === -1) { playIndex(order[0]); return; }

    var next = pos + delta;
    if (next >= order.length) {
      if (repeatMode === "all") { next = 0; }
      else { if (audio) audio.pause(); return; }
    }
    if (next < 0) { next = repeatMode === "all" ? order.length - 1 : 0; }
    playIndex(order[next]);
  }

  function restoreMusic() {
    var saved = Store.get("music", null);
    if (!saved) return;

    shuffle = !!saved.shuffle;
    repeatMode = saved.repeat || "off";
    mpEach("shuffle", function (b) {
      b.classList.toggle("is-on", shuffle);
      b.setAttribute("aria-pressed", shuffle ? "true" : "false");
    });
    applyRepeatUI();
    if (!saved.src) return;

    // The full queue is only known once the music page has been visited.
    // Until then, hold the saved track alone so it can resume from anywhere.
    if (!queue.length) {
      queue = [{
        src: saved.src,
        title: saved.title || "Resume",
        artist: saved.artist || "",
        cover: saved.cover || "",
        posterBg: saved.posterBg || "",
        initial: saved.initial || ""
      }];
    }
    var idx = indexOfSrc(saved.src);
    if (idx === -1) { Store.del("music"); return; }

    buildOrder();
    playIndex(idx, saved.time || 0, false);   // never autoplay on a fresh load
    setIcons(false);
    if (dismissed) hidePlayer();
  }

  /* Bound once: these controls live in the footer and are never replaced. */
  function initPlayer() {
    audio = document.getElementById("audioEl");
    mini = document.getElementById("miniplayer");
    sheet = document.getElementById("nowPlaying");
    if (!audio || !mini) return;

    mpEach("play", function (btn) {
      btn.addEventListener("click", function () {
        if (current === -1) { playIndex(order.length ? order[0] : 0); return; }
        if (audio.paused) { audio.play(); } else { audio.pause(); }
      });
    });

    mpEach("next", function (btn) {
      btn.addEventListener("click", function () { step(1); });
    });

    // Familiar behaviour: back once restarts, twice goes to the previous track.
    mpEach("prev", function (btn) {
      btn.addEventListener("click", function () {
        if (audio.currentTime > 3) { audio.currentTime = 0; return; }
        step(-1);
      });
    });

    mpEach("shuffle", function (btn) {
      btn.addEventListener("click", function () {
        shuffle = !shuffle;
        mpEach("shuffle", function (b) {
          b.classList.toggle("is-on", shuffle);
          b.setAttribute("aria-pressed", shuffle ? "true" : "false");
        });
        buildOrder();
        saveMusic();
        window.showToast(shuffle ? "Shuffle on" : "Shuffle off");
      });
    });

    mpEach("repeat", function (btn) {
      btn.addEventListener("click", function () {
        repeatMode = repeatMode === "off" ? "all" : (repeatMode === "all" ? "one" : "off");
        applyRepeatUI();
        saveMusic();
        window.showToast(
          repeatMode === "off" ? "Repeat off" : (repeatMode === "one" ? "Repeat this track" : "Repeat all")
        );
      });
    });

    // Expand / collapse the full sheet.
    var openBtn = document.getElementById("mpOpen");
    if (openBtn) openBtn.addEventListener("click", expandSheet);
    var collapseBtn = document.getElementById("npCollapse");
    if (collapseBtn) collapseBtn.addEventListener("click", collapseSheet);
    document.addEventListener("keydown", function (ev) {
      if (ev.key === "Escape") collapseSheet();
    });

    /* Explicit exit: stops playback, forgets the position, hides the player.
       Nielsen's "user control and freedom" — always a clear way out. */
    var closeBtn = document.getElementById("mpClose");
    if (closeBtn) {
      closeBtn.addEventListener("click", function () {
        audio.pause();
        try { audio.removeAttribute("src"); audio.load(); } catch (e) {}
        current = -1;
        dismissed = true;
        Store.del("music");
        highlightRows();
        hidePlayer();
        window.showToast("Player closed");
      });
    }

    audio.addEventListener("play", function () { setIcons(true); saveMusic(); });
    audio.addEventListener("pause", function () { setIcons(false); saveMusic(); });

    audio.addEventListener("ended", function () {
      if (repeatMode === "one") { audio.currentTime = 0; audio.play(); return; }
      step(1);
    });

    audio.addEventListener("timeupdate", function () {
      if (audio.duration) {
        var pct = (audio.currentTime / audio.duration) * 100;
        mpEach("fill", function (el) { el.style.width = pct + "%"; });
        mpText("now", fmt(audio.currentTime));
      }
      var now = Date.now();
      if (now - lastSave > 3000) { lastSave = now; saveMusic(); }
    });

    audio.addEventListener("loadedmetadata", function () {
      mpText("dur", fmt(audio.duration));
    });

    mpEach("seek", function (bar) {
      bar.addEventListener("click", function (ev) {
        if (!audio.duration) return;
        var r = bar.getBoundingClientRect();
        audio.currentTime = ((ev.clientX - r.left) / r.width) * audio.duration;
      });
      bar.addEventListener("keydown", function (ev) {
        if (!audio.duration) return;
        if (ev.key === "ArrowRight") { audio.currentTime = Math.min(audio.duration, audio.currentTime + 5); }
        else if (ev.key === "ArrowLeft") { audio.currentTime = Math.max(0, audio.currentTime - 5); }
      });
    });

    window.addEventListener("pagehide", saveMusic);
    restoreMusic();
  }

  function applyRepeatUI() {
    mpEach("repeat", function (b) {
      b.setAttribute("data-mode", repeatMode);
      b.classList.toggle("is-on", repeatMode !== "off");
    });
    mpEach("repeat-one", function (el) { el.hidden = repeatMode !== "one"; });
  }

  /* Runs whenever the music list appears: first load, after a router swap, or
     after search.js injects/hides result rows. Safe to call as often as
     needed — it only rebuilds the queue and never attaches listeners, so
     calling it repeatedly on the same DOM never stacks up duplicate binds.
     Rows inside a hidden ancestor (e.g. the default track list while search
     results are showing) are excluded so the queue always matches what the
     passenger can actually see and tap. */
  function bindTrackRows() {
    var rows = Array.prototype.slice.call(document.querySelectorAll(".track[data-src]"))
      .filter(function (r) { return !r.closest("[hidden]"); });
    if (!rows.length) { queue = []; current = -1; highlightRows(); return; }

    var playingSrc = current >= 0 && queue[current] ? queue[current].src : null;

    queue = rows.map(function (r) {
      return {
        src: r.getAttribute("data-src"),
        title: r.getAttribute("data-title"),
        artist: r.getAttribute("data-artist"),
        cover: r.getAttribute("data-cover") || "",
        posterBg: r.getAttribute("data-poster-bg") || "",
        initial: r.getAttribute("data-poster-initial") || "",
        id: r.getAttribute("data-id") || ""
      };
    });

    // Keep pointing at the same track after the list is rebuilt.
    current = playingSrc ? indexOfSrc(playingSrc) : -1;
    buildOrder();
    highlightRows();
  }

  /* Bound once, independent of whether the mini-player elements exist, so a
     track row works the same way whether it came from the server-rendered
     list or was injected later (search results). Looks the row up in the
     current queue by its src rather than a closure-captured index, which is
     what makes it safe against the list being rebuilt underneath it. */
  function bindTrackClickDelegate() {
    document.addEventListener("click", function (ev) {
      var row = ev.target.closest ? ev.target.closest(".track[data-src]") : null;
      if (!row || row.closest("[hidden]")) return;
      var i = indexOfSrc(row.getAttribute("data-src"));
      if (i === -1) return;
      if (current === i && audio) {
        if (audio.paused) { audio.play(); } else { audio.pause(); }
      } else {
        playIndex(i);
      }
    });
  }

  /* Small public hook so other scripts (search.js) can ask the player to
     re-scan the page for track rows after they change what's visible. */
  window.BusPortalPlayer = { refreshTracks: bindTrackRows, markWatched: markWatchedItems };

  /* ================================================================
     PAGE-SCOPED BEHAVIOUR — re-run after every swap
     ================================================================ */
  function bindFlash() {
    var flashEl = document.getElementById("flashData");
    if (flashEl) {
      window.showToast(flashEl.getAttribute("data-msg"), flashEl.getAttribute("data-type"));
    }
  }

  function bindTabs() {
    var seg = document.querySelector("[data-tabs]");
    if (!seg) return;
    var buttons = seg.querySelectorAll("button[data-pane]");
    Array.prototype.forEach.call(buttons, function (btn) {
      btn.addEventListener("click", function () {
        Array.prototype.forEach.call(buttons, function (b) { b.classList.remove("active"); });
        document.querySelectorAll(".pane").forEach(function (p) { p.classList.remove("active"); });
        btn.classList.add("active");
        var pane = document.getElementById(btn.getAttribute("data-pane"));
        if (pane) pane.classList.add("active");
      });
    });
    if (location.hash) {
      var target = seg.querySelector('button[data-pane="pane-' + location.hash.slice(1) + '"]');
      if (target) target.click();
    }
  }

  /* ---------- Category filter pills (movies.php) ----------
     Lives entirely inside <main>, so — like bindTabs() above — this is
     safe to rebind on every initPage() call without a "was this already
     bound" guard: the router replaces <main>'s innerHTML wholesale on
     every navigation, so any old listeners went with it. Only ever
     touches #defaultContent — the plain browse/grid view — and leaves the
     live-search results (#searchResults) alone, since those are already
     scoped to whatever the passenger typed. */
  function bindCategoryFilter() {
    var pills = document.getElementById("categoryPills");
    if (!pills) return;
    var buttons = pills.querySelectorAll(".pill");
    var defaultBox = document.getElementById("defaultContent");
    if (!defaultBox) return;

    function applyFilter(filter) {
      var cards = defaultBox.querySelectorAll("[data-category]");
      cards.forEach(function (card) {
        var match = filter === "all" || card.getAttribute("data-category") === filter;
        card.classList.toggle("pill-hidden", !match);
      });
      // A section (e.g. the whole "Series" block) with nothing left
      // visible in it would otherwise leave a stray heading over an empty
      // grid — hide the section itself in that case.
      defaultBox.querySelectorAll("[data-filter-section]").forEach(function (section) {
        var anyVisible = section.querySelector("[data-category]:not(.pill-hidden)");
        section.classList.toggle("pill-hidden", !anyVisible);
      });
    }

    buttons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        if (btn.classList.contains("active")) return;
        buttons.forEach(function (b) {
          b.classList.remove("active");
          b.setAttribute("aria-selected", "false");
        });
        btn.classList.add("active");
        btn.setAttribute("aria-selected", "true");
        applyFilter(btn.getAttribute("data-filter"));
      });
    });
  }

  /* ---------- Custom video controls ----------
     Replaces the browser's own video controls with a tap-to-reveal bar:
     rewind/forward 10s, a scrubber, elapsed + remaining time, and a speed
     menu — the same shape as the on-screen controls people already know
     from Netflix and YouTube, working the same way regardless of which
     browser happens to be on whatever phone is on board. */
  function bindVideoControls() {
    var shell = document.querySelector("[data-video-id]");
    if (!shell) return;
    var vidEl = shell.querySelector("video");
    var bar = shell.querySelector("[data-vp='controls']");
    if (!vidEl || !bar) return;

    function q(name) { return bar.querySelector("[data-vp='" + name + "']"); }
    var seek = q("seek"), fill = q("fill"), handle = q("handle");
    var elapsedEl = q("elapsed"), remainingEl = q("remaining");
    var playBtn = q("play"), iconPlay = q("icon-play"), iconPause = q("icon-pause");
    var speedToggle = q("speed-toggle"), speedLabel = q("speed-label"), speedMenu = q("speed-menu");

    var hideTimer = null;
    function showControls() {
      shell.classList.add("controls-visible");
      clearTimeout(hideTimer);
      if (!vidEl.paused) {
        hideTimer = setTimeout(function () { shell.classList.remove("controls-visible"); }, 3000);
      }
    }

    function syncPlayIcon() {
      var playing = !vidEl.paused && !vidEl.ended;
      iconPlay.style.display = playing ? "none" : "";
      iconPause.style.display = playing ? "" : "none";
      shell.classList.toggle("is-paused", !playing);
    }

    function togglePlay() {
      if (vidEl.paused) { vidEl.play().catch(function () {}); } else { vidEl.pause(); }
    }

    // Tapping the video itself is how every passenger already expects to
    // pause a video and bring the controls back — the buttons are for
    // precision, the tap is for "just let me see the controls again".
    vidEl.addEventListener("click", function () {
      if (shell.classList.contains("controls-visible")) { togglePlay(); }
      showControls();
    });
    playBtn.addEventListener("click", function () { togglePlay(); showControls(); });
    vidEl.addEventListener("play", syncPlayIcon);
    vidEl.addEventListener("pause", function () { syncPlayIcon(); showControls(); });
    vidEl.addEventListener("ended", syncPlayIcon);

    q("back10").addEventListener("click", function () {
      vidEl.currentTime = Math.max(0, vidEl.currentTime - 10);
      showControls();
    });
    q("fwd10").addEventListener("click", function () {
      vidEl.currentTime = Math.min(vidEl.duration || vidEl.currentTime + 10, vidEl.currentTime + 10);
      showControls();
    });

    // Double-tap-to-seek — tapping twice on the left/right half of the
    // video jumps 10s back/forward, same gesture as Netflix/YouTube on
    // mobile. A single tap in either zone still toggles play + reveals the
    // controls bar, just held for one "is a second tap coming?" window
    // (TAP_WINDOW) so it isn't mistaken for the first half of a double-tap.
    // Tapping the same side again inside that window while a streak is
    // already running keeps stacking (2nd tap = 10s, 3rd = 20s, ...), which
    // is why the flash label always shows the accumulated amount, not a
    // flat "10".
    var TAP_WINDOW = 280;
    var tapState = { side: null, streak: 0, timer: null };
    var backZone = shell.querySelector("[data-vp='tapback']");
    var fwdZone = shell.querySelector("[data-vp='tapfwd']");
    var backFlash = shell.querySelector("[data-vp='flash-back']");
    var fwdFlash = shell.querySelector("[data-vp='flash-fwd']");

    function flashSeek(side, seconds) {
      var flash = side === "back" ? backFlash : fwdFlash;
      if (!flash) return;
      flash.querySelector("[data-vp='flash-n']").textContent = seconds;
      flash.classList.remove("flash-play");
      // Force a reflow so re-adding the class restarts the CSS animation
      // even if this flash is already mid-fade from the previous tap.
      void flash.offsetWidth;
      flash.classList.add("flash-play");
    }

    function seekBy(side, delta) {
      var dur = vidEl.duration || Infinity;
      vidEl.currentTime = Math.min(dur, Math.max(0, vidEl.currentTime + delta));
    }

    function handleZoneTap(side) {
      clearTimeout(tapState.timer);
      if (tapState.side === side && tapState.streak > 0) {
        tapState.streak++;
      } else {
        tapState.side = side;
        tapState.streak = 1;
      }

      if (tapState.streak === 1) {
        // Could still turn into a double-tap — wait before treating it as
        // a plain single tap.
        tapState.timer = setTimeout(function () {
          tapState.streak = 0;
          tapState.side = null;
          if (shell.classList.contains("controls-visible")) { togglePlay(); }
          showControls();
        }, TAP_WINDOW);
        return;
      }

      seekBy(side, side === "back" ? -10 : 10);
      flashSeek(side, tapState.streak * 10);
      showControls();
      tapState.timer = setTimeout(function () {
        tapState.streak = 0;
        tapState.side = null;
      }, TAP_WINDOW);
    }

    if (backZone) backZone.addEventListener("click", function () { handleZoneTap("back"); });
    if (fwdZone) fwdZone.addEventListener("click", function () { handleZoneTap("fwd"); });

    function updateSeekUI() {
      if (!vidEl.duration) return;
      var pct = Math.min(100, Math.max(0, (vidEl.currentTime / vidEl.duration) * 100));
      fill.style.width = pct + "%";
      handle.style.left = pct + "%";
      seek.setAttribute("aria-valuenow", Math.round(pct));
      elapsedEl.textContent = fmt(vidEl.currentTime);
      remainingEl.textContent = "-" + fmt(vidEl.duration - vidEl.currentTime);
    }
    vidEl.addEventListener("timeupdate", updateSeekUI);
    vidEl.addEventListener("loadedmetadata", updateSeekUI);

    var dragging = false;
    function seekFromEvent(ev) {
      var rect = seek.getBoundingClientRect();
      var x = (ev.touches ? ev.touches[0].clientX : ev.clientX) - rect.left;
      var pct = Math.min(1, Math.max(0, x / rect.width));
      if (vidEl.duration) vidEl.currentTime = pct * vidEl.duration;
      fill.style.width = (pct * 100) + "%";
      handle.style.left = (pct * 100) + "%";
    }
    seek.addEventListener("pointerdown", function (ev) {
      dragging = true;
      seek.setPointerCapture(ev.pointerId);
      seekFromEvent(ev);
      showControls();
    });
    seek.addEventListener("pointermove", function (ev) { if (dragging) seekFromEvent(ev); });
    seek.addEventListener("pointerup", function () { dragging = false; });
    seek.addEventListener("keydown", function (ev) {
      if (ev.key === "ArrowRight") { vidEl.currentTime = Math.min(vidEl.duration, vidEl.currentTime + 5); showControls(); }
      if (ev.key === "ArrowLeft") { vidEl.currentTime = Math.max(0, vidEl.currentTime - 5); showControls(); }
    });

    speedToggle.addEventListener("click", function (ev) {
      ev.stopPropagation();
      speedMenu.classList.toggle("open");
      showControls();
    });
    speedMenu.querySelectorAll("button").forEach(function (btn) {
      btn.addEventListener("click", function (ev) {
        ev.stopPropagation();
        var rate = parseFloat(btn.getAttribute("data-speed"));
        vidEl.playbackRate = rate;
        speedLabel.textContent = rate === 1 ? "1x" : rate + "x";
        speedMenu.querySelectorAll("button").forEach(function (b) { b.classList.remove("active"); });
        btn.classList.add("active");
        speedMenu.classList.remove("open");
      });
    });
    document.addEventListener("click", function (ev) {
      if (!shell.contains(ev.target)) return;
      if (!speedToggle.contains(ev.target)) speedMenu.classList.remove("open");
    });

    syncPlayIcon();
    showControls();
  }

  function bindVideoResume() {
    var shell = document.querySelector("[data-video-id]");
    if (!shell) return;
    var vidEl = shell.querySelector("video");
    if (!vidEl) return;

    var videoId = shell.getAttribute("data-video-id");
    var vKey = "video:" + videoId;
    var watchedKey = "watched:" + videoId;

    vidEl.addEventListener("loadedmetadata", function () {
      var saved = Store.get(vKey, null);
      if (!saved || !saved.time) return;
      // Ignore a position at the very start or effectively at the end.
      if (saved.time < 10 || saved.time > vidEl.duration - 15) { Store.del(vKey); return; }
      try {
        vidEl.currentTime = saved.time;
        window.showToast("Resumed from " + fmt(saved.time));
      } catch (e) {}
    });

    var lastVSave = 0;
    vidEl.addEventListener("timeupdate", function () {
      var now = Date.now();
      if (now - lastVSave < 5000) return;
      lastVSave = now;
      Store.set(vKey, { time: vidEl.currentTime });

      // A passenger who bails out with the credits rolling has still
      // watched it — mark it done once there's well under a minute left,
      // rather than only ever trusting the "ended" event to fire.
      if (vidEl.duration && vidEl.duration - vidEl.currentTime < 45) {
        Store.set(watchedKey, true);
      }
    });

    vidEl.addEventListener("ended", function () {
      Store.del(vKey);
      Store.set(watchedKey, true);
    });

    /* Video and music at once would fight over the speaker, so starting a
       film pauses the track and tucks the bar away. It returns on pause, so
       the passenger never loses their place — and the close button is still
       there if they want it gone for good. */
    var playLogged = false;
    vidEl.addEventListener("play", function () {
      if (audio && !audio.paused) { audio.pause(); }
      document.body.classList.add("video-active");
      // Once per page view, not on every pause/resume toggle.
      if (!playLogged) { playLogged = true; trackPlay("movie", videoId); }
    });
    vidEl.addEventListener("pause", function () {
      document.body.classList.remove("video-active");
    });
    vidEl.addEventListener("ended", function () {
      document.body.classList.remove("video-active");
    });

    /* ---------- Buffering spinner ----------
       "waiting" fires the instant playback stalls for lack of data — the
       exact moment several phones pulling from one laptop over Wi-Fi need
       a sign that it's still working, not stuck. "playing" and "canplay"
       both mean data is flowing again, so either clears it. */
    var spinner = shell.querySelector(".player-spinner");
    if (spinner) {
      vidEl.addEventListener("waiting", function () { spinner.classList.add("active"); });
      vidEl.addEventListener("playing", function () { spinner.classList.remove("active"); });
      vidEl.addEventListener("canplay", function () { spinner.classList.remove("active"); });
      vidEl.addEventListener("pause", function () { spinner.classList.remove("active"); });
    }

    /* ---------- Rotate to landscape ----------
       Chrome on Android supports locking the screen orientation, but only
       from inside a fullscreen element, and only where the browser thinks
       the OS will allow it — so this always tries fullscreen first. Safari
       on iPhone has never implemented the Orientation Lock API at all, so
       when that call is missing or rejected, the fallback rotates the
       video itself with CSS instead of asking the OS to rotate the screen. */
    var rotateBtn = shell.querySelector(".player-rotate");
    if (rotateBtn) {
      rotateBtn.addEventListener("click", function () {
        if (shell.classList.contains("is-faux-landscape")) {
          shell.classList.remove("is-faux-landscape");
          document.body.classList.remove("player-locked");
          if (document.fullscreenElement) {
            try { document.exitFullscreen(); } catch (e) {}
          }
          try { if (screen.orientation && screen.orientation.unlock) screen.orientation.unlock(); } catch (e) {}
          return;
        }

        var goFaux = function () {
          shell.classList.add("is-faux-landscape");
          document.body.classList.add("player-locked");
        };

        var requestFs = shell.requestFullscreen || shell.webkitRequestFullscreen;
        if (!requestFs) { goFaux(); return; }

        Promise.resolve(requestFs.call(shell)).then(function () {
          if (screen.orientation && screen.orientation.lock) {
            screen.orientation.lock("landscape").catch(goFaux);
          } else {
            goFaux();
          }
        }).catch(goFaux);
      });

      // The system back gesture / status bar swipe can drop fullscreen
      // without touching the button, so the fake-landscape state has to
      // follow that or the video is left rotated with no way back.
      document.addEventListener("fullscreenchange", function () {
        if (!document.fullscreenElement) {
          shell.classList.remove("is-faux-landscape");
          document.body.classList.remove("player-locked");
        }
      });
    }
  }

  /* ---------- "Watched" marking ----------
     Passengers have no account for the server to track progress against,
     so this reads the same localStorage flag bindVideoResume() writes on
     the watch page, and reflects it back wherever that movie appears —
     the browse grid and a series' episode list — the moment either one
     is opened. */
  function markWatchedItems() {
    document.querySelectorAll("[data-video-id]").forEach(function (el) {
      var watched = Store.get("watched:" + el.getAttribute("data-video-id"), false);
      if (!watched) return;
      if (el.classList.contains("media-card")) {
        el.classList.add("is-watched");
      }
      var flag = el.querySelector(".watched-flag");
      if (flag) flag.textContent = "Watched";
    });
  }

  /** Same data-confirm attribute works on a delete form or a plain link. */
  function bindConfirmPrompts() {
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
      form.addEventListener("submit", function (ev) {
        if (!window.confirm(form.getAttribute("data-confirm"))) {
          ev.preventDefault();
        }
      });
    });
    document.querySelectorAll("a[data-confirm]").forEach(function (a) {
      a.addEventListener("click", function (ev) {
        if (!window.confirm(a.getAttribute("data-confirm"))) {
          ev.preventDefault();
        }
      });
    });
  }

  function bindUploadForm() {
    var uploadForm = document.getElementById("uploadForm");
    if (!uploadForm) return;

    uploadForm.addEventListener("submit", function (ev) {
      if (!window.XMLHttpRequest || !window.FormData) return; // fall back to normal POST
      ev.preventDefault();

      var bar = document.getElementById("progressBar");
      var wrap = document.getElementById("progress");
      var label = document.getElementById("progressLabel");
      var submit = uploadForm.querySelector('button[type="submit"]');

      var xhr = new XMLHttpRequest();
      xhr.open("POST", uploadForm.getAttribute("action"), true);
      xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");

      wrap.classList.add("active");
      label.classList.add("active");
      label.textContent = "Uploading, please keep this page open";
      if (submit) submit.disabled = true;

      xhr.upload.addEventListener("progress", function (e) {
        if (e.lengthComputable) {
          var pct = Math.round((e.loaded / e.total) * 100);
          bar.style.width = pct + "%";
          label.textContent = "Uploading " + pct + "%";
        }
      });

      xhr.addEventListener("load", function () {
        if (submit) submit.disabled = false;
        var res = null;
        try { res = JSON.parse(xhr.responseText); } catch (e) {}
        if (res && res.ok) {
          bar.style.width = "100%";
          label.textContent = "Upload complete";
          window.location.href = res.redirect;
        } else {
          wrap.classList.remove("active");
          bar.style.width = "0%";
          window.showToast(res && res.msg ? res.msg : "The upload failed. Try again.", "error");
          label.classList.remove("active");
        }
      });

      xhr.addEventListener("error", function () {
        if (submit) submit.disabled = false;
        wrap.classList.remove("active");
        label.classList.remove("active");
        window.showToast("The upload failed. Check the connection to the server and try again.", "error");
      });

      xhr.send(new FormData(uploadForm));
    });
  }

  function initPage() {
    document.body.classList.remove("video-active");
    collapseSheet();
    bindFlash();
    bindTabs();
    bindCategoryFilter();
    bindTrackRows();
    bindVideoResume();
    bindVideoControls();
    markWatchedItems();
    bindConfirmPrompts();
    bindUploadForm();
    // search.js defines this if it has loaded at least once this session.
    // Re-running it here is what makes the search box work again after an
    // in-app (router) navigation, not just on a hard page load.
    if (window.BusPortalSearch && typeof window.BusPortalSearch.init === "function") {
      window.BusPortalSearch.init();
    }
  }

  /* ================================================================
     ROUTER — swap <main> instead of loading a new document, so the
     audio element in the footer keeps playing across navigation.
     ================================================================ */
  function routableLink(a) {
    if (!a || !a.getAttribute("href")) return false;
    if (a.target || a.hasAttribute("download") || a.hasAttribute("data-no-router")) return false;
    if (a.getAttribute("href").charAt(0) === "#") return false;

    var url;
    try { url = new URL(a.href, location.href); } catch (e) { return false; }
    if (url.origin !== location.origin) return false;
    if (url.pathname.indexOf("/admin/") !== -1) return false;    // admin loads normally
    if (url.pathname.indexOf("/uploads/") !== -1) return false;  // media files
    if (!/\.php$/.test(url.pathname) && !/\/$/.test(url.pathname)) return false;
    return true;
  }

  function swapTo(href, push) {
    var main = document.querySelector("main");
    if (!main) { location.href = href; return; }

    main.classList.add("is-loading");

    fetch(href, { credentials: "same-origin", headers: { "X-Requested-With": "fetch" } })
      .then(function (r) {
        if (!r.ok) throw new Error("bad response");
        return r.text();
      })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, "text/html");
        var newMain = doc.querySelector("main");
        if (!newMain) throw new Error("no main element");

        main.innerHTML = newMain.innerHTML;
        document.title = doc.title;

        // The tab bar sits outside <main>, so carry its active state across.
        var newTabs = doc.querySelector(".tabbar-inner");
        var curTabs = document.querySelector(".tabbar-inner");
        if (newTabs && curTabs) curTabs.innerHTML = newTabs.innerHTML;

        if (push) history.pushState({ url: href }, "", href);
        window.scrollTo(0, 0);
        main.classList.remove("is-loading");
        initPage();
      })
      .catch(function () {
        location.href = href;   // anything unexpected: normal page load
      });
  }

  function initRouter() {
    if (!window.fetch || !window.history || !history.pushState || !window.DOMParser) return;

    document.addEventListener("click", function (ev) {
      if (ev.defaultPrevented || ev.button !== 0) return;
      if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
      var a = ev.target.closest ? ev.target.closest("a") : null;
      if (!routableLink(a)) return;
      ev.preventDefault();
      if (a.href === location.href) return;
      swapTo(a.href, true);
    });

    window.addEventListener("popstate", function () { swapTo(location.href, false); });
    history.replaceState({ url: location.href }, "", location.href);
  }

  /* ---------- Theme toggle (header persists, so bind once) ---------- */
  function initTheme() {
    var toggle = document.getElementById("themeToggle");
    if (!toggle) return;
    toggle.addEventListener("click", function () {
      var root = document.documentElement;
      var next = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
      root.setAttribute("data-theme", next);
      try { localStorage.setItem("busportal-theme", next); } catch (e) {}
    });
  }

  /* ---------- Sidebar collapse toggle (header persists, so bind once) ----------
     Below the 900px rail breakpoint this button is hidden by CSS and the
     attribute it toggles has no effect, so there's nothing to guard here
     for phones — it just quietly does nothing until there's a rail. */
  function initSidebarToggle() {
    var toggle = document.getElementById("sidebarToggle");
    if (!toggle) return;
    var root = document.documentElement;

    function syncPressed() {
      toggle.setAttribute("aria-pressed", root.getAttribute("data-sidebar") === "collapsed" ? "true" : "false");
    }
    syncPressed();

    toggle.addEventListener("click", function () {
      var collapsed = root.getAttribute("data-sidebar") === "collapsed";
      if (collapsed) {
        root.removeAttribute("data-sidebar");
      } else {
        root.setAttribute("data-sidebar", "collapsed");
      }
      try { localStorage.setItem("busportal-sidebar", collapsed ? "expanded" : "collapsed"); } catch (e) {}
      syncPressed();
    });
  }

  /* ================================================================
     KEYBOARD SHORTCUTS
     Bound once at the document level, not inside initPage() -- document
     itself survives every router swap, so a single delegated listener
     keeps working across navigation without rebinding. A desktop/laptop
     convenience on an otherwise mobile-first, touch-first site (a phone
     has no keyboard to shortcut), and a no-op wherever there's nothing
     playing to control: it never hijacks Space/arrow-key page scrolling
     unless a video or the music player is actually active.
     ================================================================ */
  function isTypingTarget(el) {
    if (!el) return false;
    if (el.isContentEditable) return true;
    var tag = el.tagName;
    return tag === "INPUT" || tag === "TEXTAREA" || tag === "SELECT" || tag === "BUTTON";
  }

  function activeVideoEl() {
    var el = document.querySelector("[data-video-id] video");
    return el || null;
  }

  function click(selector) {
    var el = document.querySelector(selector);
    if (el) el.click();
  }

  function toggleShortcutsHelp(show) {
    var panel = document.getElementById("shortcutsHelp");
    if (!panel) return;
    var willShow = show !== undefined ? show : !panel.classList.contains("show");
    panel.classList.toggle("show", willShow);
    panel.setAttribute("aria-hidden", willShow ? "false" : "true");
  }

  function bindShortcutsHelp() {
    var panel = document.getElementById("shortcutsHelp");
    if (!panel) return;
    var closeBtn = document.getElementById("shortcutsClose");
    if (closeBtn) closeBtn.addEventListener("click", function () { toggleShortcutsHelp(false); });
    panel.addEventListener("click", function (ev) {
      if (ev.target === panel) toggleShortcutsHelp(false); // click on the dimmed backdrop, not the card
    });
    // Only meaningful once the rail exists (900px+) -- see the rail-footer
    // comment above -- a phone has no keyboard, so nothing links to this
    // panel below that breakpoint.
    var opener = document.getElementById("shortcutsOpen");
    if (opener) opener.addEventListener("click", function () { toggleShortcutsHelp(true); });
  }

  function bindKeyboardShortcuts() {
    document.addEventListener("keydown", function (ev) {
      if (ev.defaultPrevented || ev.metaKey || ev.ctrlKey || ev.altKey) return;
      if (isTypingTarget(document.activeElement)) return;

      var key = ev.key;

      if (key === "?") {
        ev.preventDefault();
        toggleShortcutsHelp();
        return;
      }

      if (key === "Escape") {
        var panel = document.getElementById("shortcutsHelp");
        if (panel && panel.classList.contains("show")) { toggleShortcutsHelp(false); return; }
        if (sheet && sheet.classList.contains("open")) { collapseSheet(); return; }
        var landscape = document.querySelector(".player-shell.is-faux-landscape .player-rotate");
        if (landscape) landscape.click();
        return;
      }

      if (key === "/") {
        var search = document.getElementById("searchInput");
        if (search) {
          ev.preventDefault();
          search.focus();
        }
        return;
      }

      var video = activeVideoEl();
      var musicActive = !!(mini && mini.classList.contains("active"));
      if (!video && !musicActive) return; // nothing playable on screen -- leave scrolling and every other default alone

      switch (key) {
        case " ":
          ev.preventDefault();
          if (video) { click('[data-vp="play"]'); } else { click('[data-mp="play"]'); }
          break;
        case "ArrowLeft":
          ev.preventDefault();
          if (video) { click('[data-vp="back10"]'); }
          else if (audio) { audio.currentTime = Math.max(0, audio.currentTime - 10); }
          break;
        case "ArrowRight":
          ev.preventDefault();
          if (video) { click('[data-vp="fwd10"]'); }
          else if (audio) { audio.currentTime = Math.min(audio.duration || Infinity, audio.currentTime + 10); }
          break;
        case "m": case "M":
          if (video) { video.muted = !video.muted; }
          else if (audio) { audio.muted = !audio.muted; }
          break;
        case "f": case "F":
          if (video) { click(".player-rotate"); }
          break;
        case "n": case "N":
          if (video) { click('[data-vp="next-episode"]'); }
          else { click('[data-mp="next"]'); }
          break;
        case "p": case "P":
          if (!video) { click('[data-mp="prev"]'); }
          break;
        default:
          return;
      }
    });
  }

  /* ---------- Boot ---------- */
  initTheme();
  initSidebarToggle();
  initPlayer();
  bindTrackClickDelegate();
  bindShortcutsHelp();
  bindKeyboardShortcuts();
  initPage();
  initRouter();
})();
