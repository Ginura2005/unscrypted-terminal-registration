# UNSCRYPTED

A terminal-only registration funnel and event-day control system for UNSCRYPTED, a one-day hackathon.

## Context

UNSCRYPTED was a hackathon run by Generation Alpha Platform (GAP) on 24 May 2026 in Colombo. It had 25 seats. It was open to undergraduates and school leavers aged 18 to 30, solo or in teams of up to five. The theme was a post-collapse bunker in 2035, and the tooling played along with it.

There was no web form. To register you copied one command from the landing page into a terminal. The script printed a Base64 "intercepted broadcast". You decoded it yourself to find an access code, and only then did the registration prompts appear. After registration closed, the same command printed a "blast doors sealed" message.

On the day, the same codebase ran check-in (a phone QR scanner) and the venue screens (a projector page driven from a phone).

Hosting was a cheap shared PHP plan. The data lived in a Google Sheet behind Google Apps Script.

## Design decisions

**The terminal is the front door.** The landing page only shows a `curl ... | bash` or `iex(iwr ...)` one-liner. It filters for people who are comfortable in a shell, and it was the marketing hook. The cost is real: you are asking people to pipe a remote script into their shell. Windows needs an execution-policy bypass, and some antivirus tools flag the pattern. Some people will not run it, and they are right to be careful.

**The server writes the terminal UI.** `uplink.php` does not serve a fixed script. For PowerShell it returns a JSON list of steps (`print` with colour, typing speed and delay, `clear`, `beep`). The small client in `u.ps1` plays them back. For macOS and Linux it generates a full bash script from the same list (`includes/payload.php`), then appends the registration code. The registration code is also generated per request (`includes/mac_register.php`, `includes/win_register.ps1.php`). Copy, validation rules and the deadline could change without anyone downloading anything again. The trade-off is that the client runs whatever the server sends. That is the same trust as `curl | bash`, just more of it.

**The Base64 "cipher" is a gate for the theme, not for security.** `validate.php` checks the code (20 tries per hour per IP, 2 second delay on a miss). But it hands back nothing, so nothing downstream checks that the gate was passed. Anyone can call `uplink.php` directly. The user-agent checks that block browsers can be faked just as easily. The real protection is per-IP rate limiting plus email verification.

**PHP is a thin proxy in front of Apps Script.** The terminal never talks to Google directly. PHP validates input (`lib/validation.php`), rate limits by IP using small JSON files (`lib/rate_limit.php`), and forwards to Apps Script with a shared secret (`lib/apps_script.php`). This keeps the Apps Script URL and the secret off the client. Apps Script answers a POST with a 302 redirect, and following that redirect turns the request into a GET. The fallback path for hosts without php-curl handles this in two steps: POST and read the `Location` header, then GET that URL.

**Google Sheets is the database and Apps Script is the mailer.** It costs nothing. The organisers could watch registrations come in and fix rows by hand, and MailApp sends the OTP and confirmation emails. The trade-offs are full-sheet scans on every request, no locking, and MailApp's daily quota. None of that matters at 25 seats. It would need rework for a large event.

**Verify by OTP or magic link, whichever comes first.** One email carries a 6-digit OTP and a link. The terminal waits at a prompt for the OTP, and the link finishes verification in a browser. The OTP is stored only as a SHA-256 hash. It expires after 20 minutes, allows 3 attempts, and resends have a 60 second cooldown. All of these are config values.

**The completion code is derived, not stored.** It is the first 8 hex characters of `SHA-256(registration_id + secret)` (`generateCompletionCode_` in `Code.gs`). Nothing extra goes in the sheet, and any code holding the secret can recompute it. The downside is that rotating the secret changes every code.

**Each person gets their own pass.** After verification, every team member receives an email with a QR code. The QR points at `/clearance/<code>?id=<registration_id>&name=<name>`. The pass page (`clearance/index.php`) renders straight from the URL with no lookup, so it is cheap and cannot fall over under load. It also cannot tell a real pass from a hand-typed URL. The real check happens at the door.

**Check-in is a phone page.** `scanner/index.html` uses `html5-qrcode` to read passes with the phone camera. It accepts both the URL format and an older `ID:...,Name:...` format. `scanner/process.php` asks Apps Script to mark attendance. It marks every row with that `registration_id`, so a team is checked in together, and a second scan shows "already attended".

**The venue screens ran on a JSON file and polling.** `overlord/` is a projector page (`screen.php`) and a phone remote (`control.php`). The shared state is one JSON file, written under `flock` by `sync.php`. There were no websockets because shared hosting does not run long-lived processes. A few details make polling good enough:
- The projector polls every 400 ms and the phone every second. Each request carries the last `update_timestamp`. If nothing changed, the server replies `{"status":"unchanged"}` instead of the full state.
- The timer is stored as a start time plus elapsed seconds, so each screen counts down locally every 200 ms without hitting the network.
- One state file drives several screens (`screen.php?id=main` and `?id=overlord` for the leaders' room).
- Briefing decks are plain HTML in iframes, and the remote changes slides through `postMessage`.
- The siren is generated with the Web Audio API, so there are no audio files. The projector needs one click on load to unlock audio.
- The control page notes a fallback for venue Wi-Fi failure. Run `php -S 0.0.0.0:8000` on the projector laptop and point the phone at it over a hotspot.

**Closing registration was a file swap.** `closed-mode/` has the post-deadline `index.html`, `u.sh`, `u.ps1` and `uplink.php`. They replace the live ones and print a themed "enrollment expired" screen. `REGISTRATION_DEADLINE` is also enforced in `register.php`, and the terminal shows a countdown to it before the prompts.

**Was it frontend-only?** No. Most of my projects keep the server out of the picture, but this one needed a secret held somewhere other than the client, so it has a small PHP layer. That layer is close to stateless. The only state on the host is rate-limit files and the overlord JSON. The data, email and heavy lifting sit on Google's side.

## How it works

1. The landing page (`web/index.html`) detects the OS and shows the matching one-liner.
2. `u.sh` or `u.ps1` prints the Base64 broadcast and asks for the access code, then posts it to `validate.php`.
3. On `VALID`, the launcher fetches `uplink.php`. Its URL is Base64-encoded in the launcher, which only obscures it. `uplink.php` streams the intro, then the registration script.
4. The script collects lead details, student type, institute and team members. It validates each field as you type, shows a summary, and posts JSON to `register.php`.
5. `register.php` checks the deadline, rate limit and fields, then calls Apps Script `submit_registration`. Apps Script writes one row per person and emails the lead an OTP and a link.
6. You type the OTP into the terminal (`verify.php`, POST) or click the link (`verify.php?token=`, GET). Apps Script marks the team verified and emails each member a pass.
7. The terminal prints the completion code and draws the pass QR in ASCII (via qrenco.de).
8. On the day, staff scan passes with `/scanner/` and run the screens from `/overlord/control.php`.

## Stack

- PHP 8 on shared hosting (Apache, `.htaccess` for routing and blocking `lib/`, `includes/`, `data/`, `config.php`)
- Bash and PowerShell launchers
- Google Apps Script web app, Google Sheets, MailApp
- Plain HTML, CSS and JavaScript. No build step and no framework.
- `html5-qrcode` (CDN) for the scanner
- Third-party QR images: qrenco.de (terminal), api.qrserver.com (emails and pass page)

## Run locally

You need PHP 8 with the curl extension.

1. Set up the Apps Script backend as described in `google-apps-script/README.md`.
2. Copy `web/config.example.php` to `web/config.php`. Fill it in, or export the variables listed in `.env.example`:
   `APPS_SCRIPT_URL`, `REGISTRATION_SECRET`, `SITE_BASE`, `ACCESS_CODE`, `OVERLORD_PIN`, `OVERLORD_MASTER_PASSWORD`, `SCANNER_PIN`, `SUPPORT_EMAIL`, `SUPPORT_WHATSAPP`, `OTP_EXPIRY_MINUTES`, `OTP_MAX_ATTEMPTS`, `RESEND_COOLDOWN_SECONDS`, `RATE_LIMIT_PER_IP_PER_HOUR`, `REGISTRATION_DEADLINE`.
3. Start a server: `php -S localhost:8000 -t web` and set `SITE_BASE=http://localhost:8000`.
4. Skip the gate and run the macOS/Linux flow against it:
   `curl -s -A curl "http://localhost:8000/uplink.php?os=mac" | bash`
5. Overlord: open `http://localhost:8000/overlord/screen.php` and `http://localhost:8000/overlord/control.php`.

A few notes for local runs:
- The launchers (`u.sh`, `u.ps1`) and `index.html` have the production domain hard-coded, partly in Base64. Change those for your own deployment.
- `ACCESS_CODE` must match the text encoded in the launchers and `signal.php`.
- The built-in PHP server ignores `.htaccess`. Use `clearance/index.php?code=...` instead of `/clearance/<code>`.
- Magic links in emails point at `SITE_BASE`, so they will not reach `localhost` from another device. Use a tunnel if you need that.

Tests: `php tests/validate_registration_test.php` covers server-side validation, and `tests/test-birthday.ps1` covers the PowerShell age check.

## Structure

```
web/                       document root
  index.html               landing page with the copy-paste command
  u.sh, u.ps1              launchers: Base64 gate, then fetch uplink.php
  uplink.php               intro sequence and generated registration script
  validate.php             access code check
  register.php, verify.php registration and OTP / magic link endpoints
  signal.php               standalone "decrypt" page from an earlier QR-based flow (no longer linked)
  lib/                     config loader, validation, rate limiting, Apps Script client
  includes/                intro payload and the bash / PowerShell registration generators
  clearance/               participant pass page
  scanner/                 check-in scanner and its proxy
  overlord/                projector screen, phone control panel, state sync
  unscrypted_*_briefing.html  slide decks shown on the projector
  config.example.php
closed-mode/               launchers and landing page used after the deadline
google-apps-script/        Code.gs and setup notes
tests/
```

## Status

This ran once, for the May 2026 event, and registration is closed. The code is kept close to what ran, with the changes listed below. It is a record of the event, not a maintained product.

Known issues, found by reading the code. None of these has been fixed here unless noted.

- **Resend breaks OTP verification.** A resend marks older Verification rows as used and appends a new row. `handleConfirm` picks the first (oldest) row for the registration. So after any resend, any OTP returns "Already verified" with a completion code, without marking the team verified or sending the pass emails. An old magic link behaves the same way. Fix: use the newest row, and base "already verified" on the Registrations sheet.
- The access-code gate and the user-agent checks are client-side theatre, as described above.
- `lib/rate_limit.php` trusts `CF-Connecting-IP` from any client. Off Cloudflare, that header can be spoofed to dodge the limit. The read-modify-write on the limit file is also not locked.
- If `REGISTRATION_SECRET` is not set in Script Properties, `assertSecretPayload` lets every request through.
- Apps Script does not use `LockService`, so two submissions at the same moment can both pass the duplicate-email check.
- `mark_attendance` does not check that the registration was verified.
- The pass page does not check the completion code against the ID. It also builds its QR URL from the `Host` header.
- Names and registration IDs are sent to third-party QR services.
- Overlord login lockout is stored in the session, so clearing cookies resets it.
- The overlord timer start time comes from the phone's clock, but screens count against their own clock. Clock drift between devices shows up as a wrong timer.
- The projector's auto-alarm write to `sync.php` is rejected unless that browser is also logged in to the control panel. The alarm still shows locally.
- Phone validation in the terminal accepts Sri Lankan numbers only, while the server accepts any international number.
- The OTP comes from `Math.random`, and its hash is unsalted SHA-256 over a 6-digit space.

## Credits

Built by Ginura2005 for Generation Alpha Platform (GAP) and the UNSCRYPTED organising team.

## About this copy

This is a cleaned copy of the working folder. Removed: live config files and secrets, rate-limit logs, saved AI chat transcripts and agent notes, budget and agenda sheet links, internal planning docs, and the Dev/Production staging folders. The staging folders used `*-test*` filenames so the live files were never overwritten during testing.

Changed:
- Hard-coded values now come from config: the Apps Script URL, the shared secret, the access code, the overlord PIN and master password, and support contacts. Apps Script reads the support contacts and site URL from Script Properties.
- The scanner PIN used to be checked in browser JavaScript, and `scanner/process.php` had no auth at all. It is now checked server-side (`SCANNER_PIN`).
- Scanned names are escaped before going into the scan history.
