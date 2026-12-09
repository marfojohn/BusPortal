# Bus Portal — internet-independent multimedia & passenger information system

A local web application that runs on a bus's on-board server (laptop, mini PC, or Raspberry Pi)
and serves movies, music, news, and travel information to passengers' phones over Wi-Fi,
with no internet connection required anywhere in the system. Passengers never need one; the
one optional exception is the operator's own "Fetch news now" button (see below), which is
never required and never runs on a passenger's request.

## What's inside

- **Passenger portal** — Home (journey strip + menu), Movies with a streaming player, Music with a sticky mini-player, News, and Travel info (route, safety, emergency contacts with one-tap calling, FAQ). Mobile-first, light and dark mode that follows the phone's own setting live unless the passenger overrides it with the toggle.
- **Admin module** — login, dashboard with storage usage, uploads with a progress bar (movies, music, adverts), media management, announcements (write your own, or pull in stories from an RSS/Atom feed whenever the server has internet), emergency contacts, and route editing.
- **Graceful outages** — if MySQL (or anything else) goes down mid-request, passengers see a themed "under maintenance" page instead of a raw PHP error, and it recovers on its own once the database is back (see below).
- **Stack** — PHP 8+, MySQL/MariaDB, Apache. No frameworks, no CDNs, no external requests of any kind except the one opt-in admin action above: the app is otherwise fully self-contained, which is the whole point.

## Setup (XAMPP on Windows — 10 minutes)

1. Install XAMPP and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy this whole `bus-portal` folder into `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin → **Import** tab → choose `setup/schema.sql` → **Import**. This creates the `busportal` database with sample data.
4. Visit **http://localhost/bus-portal/** — the passenger portal opens with seeded content.
5. Visit **http://localhost/bus-portal/admin/** — log in with:
   - Username: `admin`
   - Password: `admin123`
   - **Change this password after first login** (it upgrades itself to a secure hash the first time you log in).

### Uploading large videos

XAMPP's default PHP limits block big files. In `C:\xampp\php\php.ini`, set:

```
upload_max_filesize = 4G
post_max_size = 4G
max_execution_time = 600
memory_limit = 512M
```

Then restart Apache from the XAMPP Control Panel. The app's own ceiling (`MAX_VIDEO_BYTES` in `config.php`) is 4 GB by default — raise both together if you need larger files, since whichever limit is lower wins.

### Automatic cover art from MP3 tags

Uploading or importing a track normally means finding a square cover image too. To save that step, both `admin/upload.php` and `admin/import.php` now fall back to the MP3's own embedded cover art (the ID3v2 `APIC` frame most tracks already carry) whenever no cover is supplied any other way. The priority order, same in both places:

1. A cover image chosen by hand for this upload/row.
2. An existing cover already on that album/series (or the shared "cover for all selected" in Import).
3. **New:** the embedded art inside the MP3's own ID3v2 tag, read directly from the file (`extract_mp3_cover()` / `read_id3_cover_frame()` in `includes/functions.php` — pure PHP, no library, since the ID3v2 format is simple enough to parse directly).
4. Otherwise, the generated gradient-and-initial cover every track already falls back to.

This only reads the tag, never writes one, and it only ever runs against a file already on the server (an upload that's finished saving, or a file already sitting in the incoming folder) — nothing about it changes what gets accepted from the operator. It supports MP3 only (both the common ID3v2.3/2.4 `APIC` frame and the older, rarer ID3v2.2 `PIC` frame); M4A/AAC/OGG files store cover art in a completely different format and aren't covered by this yet. A track with no embedded art, or a tag this can't parse, just falls through to step 4 as before — nothing errors out over it. As with any uploaded image, the extracted bytes are verified against their real content (not just the tag's claimed type) before being saved, the same check `handle_upload()` already does.

**On the manual Upload form specifically** (`admin/upload.php?type=music`), this happens even earlier — in the browser, the moment a single MP3 is chosen, before anything is uploaded at all. An inline script re-reads the same ID3v2 tag client-side (a JS port of the same frame-parsing logic, not shared code, so the two are kept in sync by hand if the format handling ever changes) and:

- Fills in Title/Artist/Album from the tag, whenever the operator hasn't already typed something into that field. Editing a field by hand always wins, permanently for that field, even if a different file is picked afterward.
- Stages the embedded cover image directly into the Cover file input (via `DataTransfer`), with a small preview and a note that it was auto-detected, so it uploads along with the track exactly as if the operator had picked it themselves. Choosing an actual cover file always overrides this, immediately and for any file picked afterward, until the cover field is cleared.

This only ever affects a single-file selection (multi-file batches still name each track from its filename, same as before) and requires `DataTransfer`/`TextDecoder` support, which every current phone and desktop browser has; where either is missing, the field simply stays blank and the server-side fallback above still applies once the file finishes uploading. `admin/import.php` doesn't have this client-side step (its per-row title fields are prefilled from the filename, not the tag), so its embedded-art fallback is server-side only, per file, as described above.

### Already have a database running? (schema updates)

Fresh installs using `setup/schema.sql` already include everything below — these are only for a database you set up before a given update. Each is safe to run on an existing install; none touch your existing uploads or posts.

- `setup/migration_001_cover_art.sql` — cover-art support.
- `setup/migration_006_news_feed.sql` — adds `source` / `source_url` / `guid` to the `news` table, needed for "Fetch news now" (see below). Without it, the admin News page shows a notice instead of the fetch controls.
- `setup/migration_007_important_news.sql` — adds `is_important` to the `news` table, needed for the announcement popup (see below). Run 006 first; 007 adds its column after `guid`.
- `setup/migration_008_plays.sql` — adds the `plays` table (aggregate play counts), needed for the popularity half of the recommender (see below).
- `setup/migration_009_retire_search_analytics.sql` — **optional and destructive**: drops the old `search_analytics` table and whatever historical search terms it holds. Only run this if you want that history gone for good; the app works fine either way (see below).

Run whichever you need once in phpMyAdmin's SQL tab.

## Demo over Wi-Fi (the "bus" experience)

The bus has no cellular signal and no internet, so the hotspot must be one that
starts with nothing to connect to. Windows has two different features that can
do this, and which one works depends on your Wi-Fi adapter's driver — check
first rather than guessing.

### Step 0: check which path your laptop supports

Open Command Prompt and run:

```
netsh wlan show drivers
```

Look for the line **"Hosted network supported"**. If it says **Yes**, use
Path A below. If it says **No** (common on Windows 11 and newer Wi-Fi
adapters, which dropped driver support for this feature), use Path B instead.shu

### Path A — `netsh wlan hostednetwork` (if supported)

This creates a local access point directly and never touches internet
sharing, so it works with zero connectivity of any kind.

1. Open Command Prompt **as Administrator**.
2. Create the network once (only needed the first time, or after changing the name/password):
   ```
   netsh wlan set hostednetwork mode=allow ssid=Bus_Free_WiFi key=YourPasswordHere
   ```
3. Start it:
   ```
   netsh wlan start hostednetwork
   ```netsh wlan set hostednetwork mode=allow ssid=Bus_Free_WiFi key=Pema1109netsh wlan set hostednetwork mode=allow ssid=Bus_Free_WiFi key=Pema1109
4. To stop it later: `netsh wlan stop hostednetwork`

If step 3 fails with "The hosted network couldn't be started," your adapter's
driver doesn't actually support it despite what step 0 suggested — use Path B.

### Path B — force Mobile Hotspot to start with nothing to share

Windows' Mobile Hotspot (Settings → Network & internet → Mobile hotspot) uses
the same feature this script drives directly, except the Settings app insists
on an internet connection to share and refuses to start without one. This
script starts it from the loopback connection instead, so it works with no
internet at all:

1. Open PowerShell **as Administrator**.
2. Run:
   ```powershell
   $connProfile = [Windows.Networking.Connectivity.NetworkInformation,Windows.Networking.Connectivity,ContentType=WindowsRuntime]::GetConnectionProfiles() | Where-Object { $_.ProfileName -eq 'Loopback' }
   $tether = [Windows.Networking.NetworkOperators.NetworkOperatorTetheringManager,Windows.Networking.NetworkOperators,ContentType=WindowsRuntime]::CreateFromConnectionProfile($connProfile)
   $tether.StartTetheringAsync()
   ```
3. Set the SSID/password once beforehand in Settings → Mobile hotspot (Edit), so the script starts it under the name `Bus_Free_WiFi`.
4. To stop it: run the same first two lines, then `$tether.StopTetheringAsync()`.

### Both paths, once the hotspot is running

1. Find the laptop's hotspot IP: run `ipconfig` and note the IPv4 address of
   the hotspot adapter — for Path A this is usually `192.168.137.1`; for Path B
   check under "Local Area Connection\* N" or similar.
2. Allow Apache through Windows Firewall (Control Panel → Windows Defender
   Firewall → Allow an app; or allow it on private networks when prompted).
3. On any phone: connect to `Bus_Free_WiFi`, open the browser, and visit
   `http://<the IP from step 1>/bus-portal/`.
4. Multiple phones can connect and stream at the same time — this is your
   test setup for Chapter 4.

## Deploying to a Raspberry Pi (production path)

The code runs unchanged. Install Apache, PHP, and MariaDB on Raspberry Pi OS, copy the folder
to `/var/www/html/`, import the schema with `mysql -u root < setup/schema.sql`, and configure
the Pi as a Wi-Fi access point (hostapd + dnsmasq). Update the DB credentials in `config.php`
if your MariaDB root user has a password.

## Fetching news from the internet (optional)

The News section can be filled in two ways: the operator types announcements directly (Admin → News → "Write an announcement"), or pulls in real stories from any public RSS or Atom feed.

This is deliberately **manual and admin-only** — it never runs automatically and never touches a passenger's request, since the bus itself usually has no internet:

1. Admin → News → "Fetch from the internet" → paste one feed URL per line (e.g. a news outlet's official RSS feed) → **Save feed list**.
2. Whenever this laptop happens to have internet — depot Wi-Fi before departure, a SIM hotspot, home/office Wi-Fi overnight — click **Fetch news now**. New stories are added; anything already posted is skipped, so clicking it again later only brings in what's new.
3. Passengers then read those stories offline for the rest of the trip, same as any other announcement, with a small "via `<source>`" credit line.

If a feed can't be reached (no internet right now, or the site blocks automated fetches), that one feed is skipped and reported — it never breaks the page or the rest of your feed list. Requires `setup/migration_006_news_feed.sql` (see above).

## Important announcements (popup on every page)

Routine announcements just sit in the News list. For something a passenger needs to notice right away — a route change, a breakdown, a safety notice — Admin → News → "Write an announcement" has a checkbox: **"Show as a popup on every page until a passenger reads or dismisses it."**

Once posted, every passenger page (Home, Movies, Music, News, Info — not just News) shows it as a banner dropping from the top, with **Open** (jumps to the full announcement) and a close button — no page refresh needed, and it reaches a passenger no matter which page they're already sitting on (mid-video, mid-browse). If the passenger does neither, it dismisses itself after about 15 seconds. Either way, that browser won't be shown it again — dismissing and opening both count as "seen," remembered per-device the same way watched videos are (no passenger accounts to track it against otherwise). Posting a *new* important announcement pops up again regardless of what was dismissed before.

**Delivery is AJAX polling, deliberately not WebSockets/SSE:** `assets/js/announcement.js` runs on every passenger page and asks `announcement.php` "is there one?" every 5 seconds. On a full-blown push architecture that poll would be wasteful; here it's a handful of connected phones on the bus's own hotspot asking a tiny JSON question every few seconds, which costs nothing next to a single video stream — so it stays this simple rather than adding a persistent-connection server for marginal benefit. In practice a new announcement reaches every connected phone within about 5 seconds of the operator clicking Post.

Admin → News lists a "Popup" tag on anything currently pinned this way, with a button to unpin it once it's no longer relevant. Requires `setup/migration_007_important_news.sql` (see above).

## Recommendations, and why search queries are no longer stored

Earlier versions of this app logged every passenger search into a
`search_analytics` table — aggregate counts only (a query plus a running
total), never tied to a name or device. The reasoning at the time was that
this was harmless because passengers are anonymous: nobody could look at a
row and know *who* searched for it.

That reasoning missed the actual concern. A search log's whole value is that
it describes *intent* — what someone was looking for, right when they were
looking for it — and that's the part that's sensitive, independent of
whether a name is attached. So the app no longer stores search queries at
all: `track_search.php` has been removed, and `assets/js/search.js` no longer
calls it. `search.php` itself is untouched and still answers searches; it
just no longer reports back what was typed.

In its place, two recommendation approaches were built instead, chosen
specifically because neither one needs to know what any passenger searched
for or did — see `includes/functions.php` for both:

**Content-based** — needs no tracking data at all. It ranks other items by
how similar their own metadata is to whatever the passenger is currently
watching or hearing: same `category` and shared title keywords for movies,
same `artist`/`album_name` for music. `similar_videos()` and
`similar_tracks()` implement the scoring; `watch.php`'s "More to watch" strip
uses it (replacing what used to be a plain "most recently added" sort).
Because it only ever looks at the *item*, this works identically for the
very first passenger of the trip and the hundredth, and there is nothing
here to log, retain, or leak.

**Popularity-based** — a new `plays` table (`setup/migration_008_plays.sql`)
that counts how many times each movie or track has been played on this bus,
in the exact same shape `search_analytics` used for search terms: one row
per item holding a running counter, never a row per event. `track_play.php`
is the fire-and-forget endpoint that increments it (mirroring how
`track_search.php` used to work, minus the part that stored what a person
typed); `app.js` calls it once per genuine play start — a real click or
`next`/`previous`, not the silent auto-resume when a page loads. `popular_video_ids()`
/ `popular_music_ids()` read it back for the "Popular on this trip" rows on
`movies.php` and `music.php`. Because it stores only a per-item total, there
is no way to reconstruct who played what, or when any one person did
anything — the same property `search_analytics` already had, just applied to
"was this played" instead of "what did someone type."

A third option — session-based recommendations ("frequently played
together", built from what gets played back-to-back in the same browser
session) — was considered and deliberately left out. It's the one approach
of the three that actually would have reintroduced the original problem:
linking multiple actions together within a session is closer to a behavior
trail than either of the two above, even without a name on it.

`admin/analytics.php` — the page that used to show this — has been removed
entirely, nav link and all. `search_analytics` itself may still be sitting
in your database with old rows from before this change; run
`setup/migration_009_retire_search_analytics.sql` in phpMyAdmin's SQL tab to
drop it, or leave it alone — nothing in the app reads or writes it either way.

## If the server goes down (maintenance page)

If MySQL stops, or anything else fails mid-request, passengers see `maintenance.php` — a themed "We'll be back" page — instead of a raw PHP/database error, served with a proper `503` status. It polls quietly in the background and reloads itself automatically once the database is reachable again, so nobody has to know to refresh. The real error still goes to Apache's error log (`C:\xampp\apache\logs\error.log`) for whoever is fixing it. A logged-in admin who hits it also gets a short note that it's probably MySQL and how to restart it.

This only covers MySQL (or a PHP-level fatal error) while Apache keeps running — if Apache itself is stopped, nothing is listening on the port at all, so no page, from this app or any other, can be shown; the browser will show its own connection error until Apache is started again.

## Security notes (honest MVP scope)

- Passwords are bcrypt-hashed; forms carry CSRF tokens; all queries use prepared statements; all output is escaped; uploads are validated by extension, real MIME type, and size, and the uploads folder refuses to execute code.
- This is a trusted-LAN application by design: passengers are anonymous readers, and only the admin can write. For a real commercial deployment you would add HTTPS on the LAN, rate-limited login, and per-operator accounts.
- The only code path that ever makes an outbound HTTP request is "Fetch news now," and only an authenticated admin can set which URLs it's allowed to hit — treat feed URLs like any other admin-only input.

## Project structure

```
bus-portal/
├── index.php            Passenger home
├── movies.php           Movie grid
├── watch.php            Video player
├── music.php            Track list + mini player
├── news.php             Announcements list
├── article.php          Single announcement
├── announcement.php     JSON: latest "important" announcement, polled from every page
├── search.php           JSON: search API for the Movies/Music search boxes
├── track_play.php       JSON: fire-and-forget play counter (see Recommendations, above)
├── info.php             Route / Safety / Emergency / FAQ
├── config.php           DB credentials & limits
├── maintenance.php      Shown instead of a fatal error if MySQL/PHP fails mid-request
├── includes/            Shared header, footer, helpers
├── assets/              CSS design system + JS (no external deps)
├── admin/               Operator module (login required)
├── uploads/             Media storage (videos / music / adverts)
└── setup/               Database schema + seed data, plus migrations for existing installs
```

## Video encoding (important)

Passenger phones play video through the browser, so the file has to use codecs
browsers actually support. The container being `.mp4` is not enough.

**Use:** H.264 video (8-bit, yuv420p) + AAC audio, with faststart enabled.

**Avoid:** H.265/HEVC, 10-bit H.264 (High 10), AV1, MKV-sourced streams remuxed
without re-encoding. These produce a black picture with working sound, and the
browser hides the fullscreen button because it sees no decodable video track.

HandBrake (Windows, free): preset *Fast 1080p30*, video codec *H.264 (x264)*,
tick *Web Optimized*.

ffmpeg equivalent:

```
ffmpeg -i input.mp4 -c:v libx264 -profile:v high -pix_fmt yuv420p \
       -crf 23 -preset medium -c:a aac -b:a 128k \
       -movflags +faststart output.mp4
```

`-pix_fmt yuv420p` forces 8-bit. `-movflags +faststart` moves the index to the
start of the file so playback begins before the whole file has transferred,
which matters when several passengers stream at once over the hotspot.
