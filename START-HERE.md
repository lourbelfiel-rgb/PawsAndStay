# Start here

Contains the current Paws & Stay source, images, compiled frontend assets, dependency lockfiles, migrations, tests, and documentation, including the latest Visits tab styling.

## Requirements

PHP 8.5 with PDO SQLite and Laravel's required extensions, Composer 2, and Bun 1.4.3 or newer. See README.md for extension requirements and deployment options.

## Local setup

From the extracted paws-and-stay folder:

```sh
composer install
bun install --frozen-lockfile
cp .env.example .env
php artisan key:generate
php -r "file_put_contents('src/backend/database/database.sqlite', '');"
php artisan migrate
bun run build
php artisan serve --host=127.0.0.1 --port=8000
```

On Windows, copy `.env.example` to `.env` using File Explorer or your shell instead of `cp`.

Open http://127.0.0.1:8000. Register a new customer account. Migrations populate the service catalog. Create an administrator with `php artisan app:admin staff@example.com`.

The database creation command above is for a fresh installation only; do not run it on an existing database. The archive excludes live users, bookings, receipts, credentials, sessions, logs, installed dependencies, and the temporary tunnel runtime. Dependencies are installed from the included lockfiles. Writable Laravel directories are included as empty directories.

Addresses use OpenStreetMap/Leaflet. Online payments remain UI only until a payment provider is connected; cash booking is available. Set APP_URL to your own origin when deploying behind an HTTPS tunnel.

Admin dashboard (2026-10-14): `/admin` is now a sidebar dashboard (Overview, Bookings, Schedule, Refunds, Services, Clients, Staff). Overview has sales/status/payment statistics, today's agenda, the next seven days and an embedded Leaflet map of upcoming visits. Schedule has a month calendar plus a horizontal weekly time-slot table. `/admin/bookings/{id}` shows full booking detail with an embedded map, timeline, client and payment info. Staff can start a refund for any paid visit (`POST /admin/bookings/{id}/refunds`, migration `add_refund_initiator`), then move it Accepted → Processing → Refunded. Run `php artisan migrate` and `bun run build`. PHP tests in tests/Feature/AdminDashboardTest.php were written but not run here (PHP 8.3 sandbox); frontend build and svelte-check pass.

Support chat (2026-10-14): the chat button appears only for signed-in clients. Keyword questions (services, rates, payments, hours, refunds, booking, greetings) get automated replies from the server; anything unmatched, or the phrase "Get me through support", hands the thread to staff. Staff answer under Admin → Support (polling every few seconds, badge for waiting chats) and can close a chat; the client's next message starts a fresh one. Run `php artisan migrate` (new chat_threads/chat_messages tables). Tests: tests/Feature/SupportChatTest.php (not run here, PHP 8.3 sandbox).

Services admin (2026-10-24): Admin → Services can add services (image from library or upload) and remove them. Services with past bookings are hidden from clients instead of deleted and can be restored. Run `php artisan migrate` (adds services.active) and `bun run build`.

Vercel (2026-10-24): drag the extracted folder into vercel.com/new, or run `vercel`. It uses the community `vercel-php@0.9.0` runtime (PHP 8.5), `api/index.php` and `vercel.json`. Default admin login is `admin@pawsandstay.test` / `PawsAdmin#2026`; override with `ADMIN_EMAIL` and `ADMIN_PASSWORD` environment variables. Optionally set, and `APP_KEY` (optional; a stable key is derived from the project if omitted). The default database is SQLite in `/tmp`, which resets when the function restarts, so bookings are not kept. For real use, set `DB_CONNECTION=pgsql` with `DB_URL` pointing at a hosted Postgres (Neon, Supabase) and `AUTO_MIGRATE=1`. Image upload is disabled on Vercel because the filesystem is read-only; pick from the image library.

Overtime, payments and chat files (2026-11-30): each service now has included minutes and an overtime price per extra 30 minutes (Admin → Services; also shown on the service page). Both are copied onto each booked service. When staff complete a service, every started 30 minutes past the included time is added to `payments.extra_amount`; the base payment is never changed. Staff mark it collected on the visit page. Admin → Payments lists every payment with totals, filters and receipts. The chat (client and staff) has an attach button for JPG, PNG, WebP or PDF up to 5 MB; files are stored privately and served only to the thread owner and staff. Run `php artisan migrate` and `bun run build`. Tests: tests/Feature/OvertimePaymentsChatFilesTest.php (not run here: Composer could not reach GitHub in the sandbox). Frontend build and svelte-check pass.

Vercel deploy note (2026-12-05): the compiled frontend in `public/assets/` is now committed (it is no longer git-ignored) because Vercel does not run Bun. After changing anything in `src/frontend`, run `bun run build` and commit the new `public/assets` files before pushing. `installCommand` and `buildCommand` are empty in `vercel.json`; the PHP runtime runs `composer install` itself. Run migrations are automatic on the default SQLite database.
