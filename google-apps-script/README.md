# Google Apps Script backend

1. Create a Google Sheet for registrations.
2. Extensions > Apps Script, paste `Code.gs`.
3. Project Settings > Script properties. Add:
   - `REGISTRATION_SECRET` (same value as `web/config.php`)
   - `SITE_BASE` (public site URL, used in the QR codes)
   - `SUPPORT_EMAIL`, `SUPPORT_WHATSAPP` (shown in confirmation emails)
4. Run `doGet` once from the editor to authorise MailApp and Spreadsheet access.
5. Deploy > New deployment > Web app. Execute as: Me. Who has access: Anyone.
6. Put the `/exec` URL in `web/config.php` as `APPS_SCRIPT_URL`.

If `REGISTRATION_SECRET` is not set, `assertSecretPayload` lets every request
through. Always set it.

## Sheet tabs (created on first use)

**Registrations:** registration_id, team_id, role, name, email, phone, birthday,
student_type, institute_or_school, team_mode, verified, verified_at, created_at,
source, attended, attended_at

One row per person. The lead and members of a team share a `registration_id`.

**Verification:** registration_id, email, token, otp_hash, expires_at, attempts,
used, last_sent_at

One row per OTP email sent. A resend marks older rows as used and appends a new one.
