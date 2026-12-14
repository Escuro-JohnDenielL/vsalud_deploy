# Deployment notes — Villa Salud

This file lists only configuration **names** and manual steps. It contains no
secrets and no values. Read it before pointing a fresh environment at the app.

## Environment variable names

### Application

- `APP_NAME`
- `APP_ENV`
- `APP_KEY`
- `APP_DEBUG`
- `APP_URL`
- `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL`
- `MFA_SHOW_CODE_DEV` — must stay false in production. It only takes effect when `APP_DEBUG=true`.

### Database

- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`

### Mail — the delivery path the whole patron journey depends on

- `MAIL_MAILER` — `resend` in production. `smtp` is only a fallback.
- `RESEND_KEY` — API key from the Resend dashboard (Sending access).
- `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` — the sender every message uses. Use a
  `noreply@` mailbox on a domain **verified in Resend** (for example
  `noreply@villasalud.online`). Resend refuses to send from a mailbox whose
  domain is not verified, and it cannot send from a free mailbox such as
  `@gmail.com`.
- `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION` —
  only used when `MAIL_MAILER=smtp`.

If `MAIL_MAILER` is unset the mailer falls back to `log`: messages are written
to the log instead of delivered, and the UI still reports success.

A `noreply@` sender is not monitored, so every Mailable in `app/Mail` sets a
`replyTo` of `events@villasalud.online`; patrons who reply reach a staffed
inbox. Keep that reply-to on any new Mailable.

### Cache, session, queue

- `CACHE_STORE` — use `database` or `redis` in production. The `file` store works
  on a single instance but is lost on redeploy, and its `Cache::add` is not
  atomic across processes.
- `SESSION_DRIVER` — `file` sessions are lost on redeploy; `database` keeps admins signed in.
- `SESSION_LIFETIME`
- `ADMIN_IDLE_MINUTES` — minutes of admin inactivity before the session is ended (default 30; `0` disables the extra check).
- `QUEUE_CONNECTION`

### File storage

- `FILESYSTEM_DISK`
- `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_URL`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT`
- `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET`, `R2_ENDPOINT`

### Business rules

- `PAYMENT_DOWNPAYMENT_PERCENT` — share of the reservation total that a "half" receipt represents (default 25).
- `AVAILABILITY_MAX_EVENTS_PER_DAY` — per-day event cap behind the calendar states (default 4).
- `REMINDERS_SINCE` — remind only reservations created on or after this date (set it to the deployment date).
- `REMINDERS_LAZY_ENABLED` — when true, the reminder commands are attempted from calendar and dashboard traffic, at most once per hour (default false).

### AI assistant

- `GEMINI_API_KEY`, `GEMINI_MODEL`

### Footer and contact details

- None. Contact, social and venue details are literal values in `config/villasalud.php`
  (`contact.*`, `social.*`, `venues`). There are no `VILLASALUD_*` environment
  variables. Edit the config file and redeploy to change them.

## What the deploy does NOT automate

- **Scheduler.** `Procfile`, `railway.json` and `Docker` start only the web server.
  Nothing runs `php artisan schedule:work`, so `routes/console.php` schedules are
  not executed by a worker.
  - Waitlist expiry is swept lazily from `/calendar/availability`.
  - `app:send-event-reminders` and `app:send-payment-reminders` are attempted at
    most once per hour from `/calendar/availability` and the admin dashboard,
    guarded by `Cache::add` and run after the response is sent.
  - A real scheduler process is still required for reliable daily mail.
- **Backups.** The weekly dump runs from a Railway cron service, not from the web
  process and not from `routes/console.php`:
  - Cron expression `0 3 * * 0` — every Sunday at 03:00 UTC (11:00 Asia/Manila).
  - Command `php artisan backup:database`.
  - The command (`app/Console/Commands/DatabaseBackup.php`) gzips a `mysqldump`
    and uploads it to the `r2` disk under `database-backups/`.
  - The cron service needs its own copies of `DB_*` and `R2_*`. Railway services
    do not share variables, so a missing value there fails the job silently
    unless the run log is read.
  - Because the schedule lives outside the repository, nothing in the application
    code records it. Check the Railway cron service to confirm it is still
    enabled before claiming backups are running.
- **PHP patch level.** `Docker` pins the PHP line (`php:8.3-cli`), not the patch
  release, and the image rebuilds only when a watched path changes. The container
  can therefore lag behind PHP security releases. Rebuild the service after a PHP
  security announcement to pick up the current patch level.
- **Seeding.** The deploy only runs `VenueSeeder`; no other seeder runs
  automatically.
- **Migrations.** The start command (`railway.json` and `Procfile`) runs a
  hardcoded list of migration paths, not `migrate --force`. **Every new
  migration must be appended to both files**, otherwise it never runs in
  production: leaving out `2026_11_26_000001_create_reviews_table.php` made the
  landing page (`/`) return HTTP 500 while every other page stayed up. Older
  migrations not named there (including the three `2026_09_30_*` migrations)
  still do not run automatically.

## Fresh database — manual steps

1. Apply every migration:
   `php artisan migrate --force`
2. Create the first super admin (values are placeholders, use real ones locally):
   `php artisan tinker`
   then `App\Models\Admin::create(['f_name' => '<first-name>', 'l_name' => '<last-name>', 'email' => '<admin-email>', 'password' => Illuminate\Support\Facades\Hash::make('<password>'), 'role' => 'super_admin']);`
3. Publish the reservation form:
   `php artisan db:seed --class=ReservationFormSeeder`
   Without it the patron reservation form answers "currently unavailable".
4. Seed payment settings:
   `php artisan db:seed --class=PaymentSettingsSeeder`
   or fill them in the admin Payment Settings page. The patron payment page has no
   hardcoded fallback.
5. In the admin Payment Settings page, upload the GCash and bank QR images if the
   deployment needs them.
6. Make sure `php artisan storage:link` has run once (the start command attempts it).
7. Sign in as the super admin, complete MFA setup, then create any other admin
   accounts and page permissions through IT Management.

## Loading patron records from the PDF

`Copy of VS - Patron DB.pdf` is transcribed into `database/seeders/PatronDbSeeder.php`
and, for pasting without a CLI, into `database/patron_db_import.sql`. Each entry
creates the same three rows a real booking creates — patron, then inquiry, then
reservation — so the records show up in Inquiries, Reservation Logs, the calendar
and the reports like any other booking. Both routes are idempotent: a booking is
skipped when that patron already has an inquiry for the same venue and date, so
they are safe to run more than once.

Option A — Railway CLI, from the project folder, linked to the web service:

```
railway link
railway run php artisan db:seed --class=PatronDbSeeder --force
```

`railway run` runs the command on this machine with the service's variables, so
the MySQL service needs its public network (TCP proxy) enabled for the local
`DB_HOST`/`DB_PORT` to be reachable. If it is not, run the same command inside
the container instead:

```
railway ssh php artisan db:seed --class=PatronDbSeeder --force
```

Option B — no CLI: open the MySQL service in Railway, go to the **Data** tab, open
the query editor, and run the whole of `database/patron_db_import.sql` as one
paste. That file is generated next to the seeder and is deliberately not
committed (`.gitignore` keeps `/database/*.sql` out of the repo), so it only
exists on a machine that has it; recreate it from the seeder if it is missing.
It starts with a comment-only pre-flight query — run that once first and confirm
`inquiry.venue` is `varchar(255)` rather than an enum.

Do not add the seeder to the `Procfile` or `railway.json` start command — the
deploy runs that command on every restart, and seeding is a one-off step.

Notes on the transcribed data:

- `VenueSeeder` must have run first, otherwise no venue rate exists and
  `total_amount` stays empty. Private Pool has no rates in
  `config/venue_pricing.php`, so those five bookings intentionally store no
  estimate.
- The PDF has no submission timestamps, so `created_at` is set to one month
  before the event and never later than yesterday.
- Event and theme values outside the form's option list (for example "Corporate
  Thanksgiving Party", "Denim Theme") are stored as `Others` plus the `other_*`
  column, exactly as the reservation form does.
- The PDF lists Marc Rivera's event as 2 January 2026, which is already in the
  past, so that booking is seeded with status `completed`. Change the date in
  the seeder if it was meant to be 2027.
- The deployed schema mixes `utf8mb4_unicode_ci` columns (from the original
  import) with `utf8mb4_0900_ai_ci` ones (added later on MySQL 8+). Comparing a
  user variable against both raises "Illegal mix of collations", so the SQL
  script compares emails with `BINARY`. Keep that if you edit the script.

## Verification after a deploy

- Sign in, complete MFA, and open Packages, Inquiries, Reservation Logs and Reports.
- Submit a patron inquiry and confirm the tracking code appears once on screen and
  arrives by email.
- Upload a receipt, approve it, and confirm the patron email is sent.
- Cancel an inquiry and confirm the patron email is sent.
- Load `/calendar/availability` and the admin dashboard without errors.
- Confirm the response headers `X-Content-Type-Options`, `Referrer-Policy`,
  `Content-Security-Policy` and (over HTTPS) `Strict-Transport-Security` are
  present — including on a 404 page such as `/this-page-does-not-exist`.
- Confirm `X-Frame-Options: SAMEORIGIN` is still returned for `/admin/login`
  (the admin area must not be frameable) and that `/` returns no
  `X-Frame-Options` but a `Content-Security-Policy` containing
  `frame-ancestors 'self' https://sites.google.com ...` — that is what lets the
  Google Sites page embed the landing page. Override the embed hosts with the
  comma-separated `EMBED_ALLOWED_ANCESTORS` variable if the embed lives
  somewhere other than Google Sites. Framing depends only on the method and
  path, so the answer is the same whether or not the browser holds an admin
  session.
- If Google Sites still reports "refused to connect" while the console shows
  `Framing 'https://www.villasalud.online/' violates the following Content
  Security Policy directive: "frame-ancestors …"`, set the Railway variable
  `EMBED_ALLOWED_ANCESTORS=*` and restart. That omits `frame-ancestors` on public
  pages (Google's embed wrapper runs in an `about:blank` frame whose ancestor
  origin never matches a host list). `/admin` keeps
  `X-Frame-Options: SAMEORIGIN` and `frame-ancestors 'self'` regardless.
- Confirm `/.htaccess` returns 404 in the deployed container.
- Leave an admin tab idle past `ADMIN_IDLE_MINUTES` and confirm the next click
  lands on the login page with the inactivity message.
- Confirm the Railway cron service for `backup:database` is still enabled and
  that the newest object in the `database-backups/` R2 prefix is from last Sunday.
