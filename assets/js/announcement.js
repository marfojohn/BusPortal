(function () {
  "use strict";

  // Short interval on purpose: this is AJAX polling rather than a
  // WebSocket/SSE push, chosen deliberately for how plain and dependable it
  // is on a bus's small local hotspot. The traffic is one tiny same-network
  // JSON request every few seconds — negligible next to a single passenger's
  // video stream — so it's fine to poll often enough that an important
  // announcement reaches everyone in a few seconds, not half a minute.
  var POLL_MS = 5000;
  var AUTO_DISMISS_MS = 15000;
  var dismissTimer = null;
  var currentId = null;

  // A single global poller, loaded once from includes/footer.php on every
  // passenger page — not re-bound per page like the router-swapped <main>
  // content, so it keeps checking no matter what the passenger is doing
  // (watching a movie, browsing music) and survives in-app navigation for free.

  function getDismissedId() {
    try {
      var raw = localStorage.getItem("busportal:announcement-dismissed");
      return raw ? parseInt(raw, 10) : null;
    } catch (e) { return null; }
  }

  function setDismissedId(id) {
    try { localStorage.setItem("busportal:announcement-dismissed", String(id)); } catch (e) {}
  }

  function hide() {
    var pop = document.getElementById("announcePop");
    if (!pop) return;
    pop.classList.remove("show");
    pop.setAttribute("aria-hidden", "true");
    clearTimeout(dismissTimer);
  }

  function dismiss() {
    if (currentId !== null) setDismissedId(currentId);
    hide();
  }

  function show(item) {
    var pop = document.getElementById("announcePop");
    if (!pop) return;

    currentId = item.id;
    document.getElementById("announceTitle").textContent = item.title;
    document.getElementById("announceExcerpt").textContent = item.excerpt;
    document.getElementById("announceOpen").href = "article.php?id=" + item.id;

    pop.classList.add("show");
    pop.setAttribute("aria-hidden", "false");

    // Read or dismissed, or ignored — either way it stops interrupting the
    // passenger on its own after a short wait.
    clearTimeout(dismissTimer);
    dismissTimer = setTimeout(dismiss, AUTO_DISMISS_MS);
  }

  function tick() {
    fetch("announcement.php", { cache: "no-store" })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data || !data.id) { hide(); return; }
        if (data.id === getDismissedId()) return; // already read or dismissed
        show(data);
      })
      .catch(function () {
        // Miss this tick silently (offline moment, MySQL restarting) — the
        // next poll tries again.
      });
  }

  function bind() {
    var pop = document.getElementById("announcePop");
    if (!pop) return;

    document.getElementById("announceClose").addEventListener("click", dismiss);
    document.getElementById("announceDismiss").addEventListener("click", dismiss);

    // "Open" is a real link to article.php — app.js's own router picks up
    // the actual in-app navigation from here; this only has to mark it read
    // first so the popup doesn't come back once they return to the list.
    document.getElementById("announceOpen").addEventListener("click", function () {
      if (currentId !== null) setDismissedId(currentId);
      clearTimeout(dismissTimer);
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", bind);
  } else {
    bind();
  }

  tick(); // pick up an existing important announcement immediately, don't wait a full interval
  setInterval(tick, POLL_MS);
})();
