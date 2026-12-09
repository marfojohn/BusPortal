(function () {
  "use strict";

  var POLL_MS = 20000;

  function computePercent(ids, currentStopId, status) {
    var idx = ids.indexOf(currentStopId);
    if (idx === -1) return null;
    if (status === "in_transit" && idx < ids.length - 1) idx += 0.5;
    if (ids.length < 2) return 50;
    var pct = (idx / (ids.length - 1)) * 100;
    return Math.max(0, Math.min(100, pct));
  }

  // A single global poller rather than something bound per-page: it just
  // checks whether a journey line + marker exist in the current DOM each
  // tick, so it keeps working across router (SPA) navigations for free,
  // and costs nothing on pages that don't have one.
  function tick() {
    var line = document.getElementById("journeyLine");
    var marker = document.getElementById("busMarker");
    if (!line || !marker) return;

    var idsAttr = line.getAttribute("data-stop-ids") || "";
    if (!idsAttr) return;
    var ids = idsAttr.split(",").map(function (s) { return parseInt(s, 10); });

    fetch("bus_position.php")
      .then(function (r) { return r.json(); })
      .then(function (data) {
        // Re-query: the passenger may have navigated away while this was in flight.
        line = document.getElementById("journeyLine");
        marker = document.getElementById("busMarker");
        if (!line || !marker) return;

        var pct = computePercent(ids, data.stop_id, data.status);
        if (pct === null) return;

        marker.style.left = pct + "%";
        marker.classList.toggle("in-transit", data.status === "in_transit");
        marker.classList.toggle("at-stop", data.status !== "in_transit");
      })
      .catch(function () {
        // Miss this tick silently — the next poll tries again in 20s.
      });
  }

  tick(); // pick up the latest position immediately, don't wait a full interval
  setInterval(tick, POLL_MS);
})();
