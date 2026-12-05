# Paws & Stay

Laravel 13 owns HTTP, SQLite, authentication, sessions, CSRF, validation, rate limiting, bookings, payments, refunds and receipt storage. Inertia 3 connects Svelte 5 with TypeScript. Bun 1.4.3 builds JavaScript and separate Sass/CSS using `Bun.build`, `bun-plugin-svelte` and a Sass plugin. Bootstrap is pinned to `6.0.0-alpha.1`; only root, reboot, forms and buttons are imported with `@use`. Fraunces and Work Sans are served locally. GSAP and Lenis run only on the homepage and respect reduced motion.

Requires PHP 8.5 NTS, Composer 2 and Bun 1.4.3. Enable PHP extensions `curl`, `openssl`, `fileinfo`, `mbstring`, `pdo_sqlite`, `sockets`, `zip` and the standard Laravel extensions. SQLite data belongs outside `public/`. Serve only `public/` as the document root.

```sh
composer install
bun install --frozen-lockfile
cp .env.example .env
php artisan key:generate
```

For a fresh installation, create an empty `src/backend/database/database.sqlite`, then run `php artisan migrate`. To import existing data, leave that destination absent or empty and run the following command instead. Stop the old server first so it cannot accept writes after the snapshot. The command snapshots SQLite with `VACUUM INTO`, preserving committed WAL data and the source database, runs additive migrations, copies and verifies receipts, then removes public receipt copies. An existing populated destination is never overwritten. Keep the original database and a backup of `public/uploads/` until import succeeds. Missing receipts or duplicate active time slots fail visibly and require fixing before cutover; restore the destination snapshot before retrying an interrupted import.

```sh
php artisan app:import-legacy .runtime/pawsandstay.sqlite
```

Set `DB_DATABASE` to an absolute path when using a custom database location. Existing customer and administrator password hashes remain valid; users must log in again. Create staff accounts with `php artisan app:admin staff@example.com`; the password prompt is hidden. Additional administrators can be added through `/admin`. No default administrator password exists.

```sh
bun run dev
```

Development opens Laravel at `http://127.0.0.1:8000`, builds with Bun, watches resources/routes/controllers, and reloads the entire page over a local WebSocket. No HMR. To run without the watcher, use `bun run build` followed by `php artisan serve`. `bun start` also starts the plain PHP development server after assets have been built.

```sh
bun run check
bun run test
php artisan test
composer check
bun run format:check
```

Frontend tests use happy-dom and Testing Library; the test script runs `bun --conditions=browser --conditions=svelte test` to select Svelte's client runtime and Inertia's Svelte entry point. Pest tests run against isolated in-memory SQLite. Larastan 3 / PHPStan 2 checks application code. Production builds emit hashed JavaScript and CSS plus an asset manifest; retain older hashed assets during deployment so open sessions can finish loading.

```sh
php vendor/bin/rr get-binary
bun run build
php artisan optimize
php artisan octane:start --server=roadrunner --host=127.0.0.1 --port=8000
```

Use Linux with PHP's `pcntl` extension for Octane hosting. Windows PHP cannot run Octane's Unix signal handlers; use `php artisan serve` locally. Octane's RoadRunner installer also assumes an executable named `rr`, while the Windows download is `rr.exe`. The Octane configuration and `.rr.yaml` are already included. Set `APP_ENV=production`, `APP_DEBUG=false`, a real `APP_URL`, and `SESSION_SECURE_COOKIE=true` behind HTTPS. Keep PHP execution, SQLite, private receipts and writable Laravel storage on the server. Reload Octane workers after deployment. Receipt downloads require the booking owner or an authenticated administrator; files are never served directly. Refund statuses record manual GCash processing; the site does not transfer money.

MySQL/PostgreSQL use Laravel's standard `DB_*` settings and the matching PDO extension. Migrations use Laravel's schema builder and queries use the database abstraction layer. Moving existing data to another engine requires a separate data export/import; changing `.env` alone does not copy records.

```text
src/backend/app/                  PHP controllers, authentication models, import command
src/backend/config/               Laravel configuration
src/backend/database/migrations/  Portable schema and additive legacy adoption
src/backend/routes/               Laravel web and console routes
src/backend/views/                Inertia Blade shell
src/frontend/                     Svelte pages, shared controls and TypeScript
src/frontend/styles/              Bootstrap imports and separate site styles
bootstrap/                        Laravel startup and package discovery cache
scripts/                          Bun bundler, Sass plugin, development watcher
storage/app/private/              Receipts
tests/                            Pest and Bun regression tests
public/                           PHP entry point, photos, generated assets
```

Run `bun run format` to format TypeScript/Svelte with Oxfmt and PHP with Laravel Pint. `bun run format:check` verifies formatting without changing files. Existing installations can retain their SQLite file location through `DB_DATABASE`.

## Demo administrator

`php artisan migrate` creates a demo admin automatically outside production: `admin@pawsandstay.test` / `PawsAdmin#2026`, sign in at `/admin/login`. Set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` before migrating to use your own; in production no admin is created unless both are set. Change or remove the demo account before going live.
