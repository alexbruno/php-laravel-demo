# Local Development & Demo Reset

## When to Use / Preconditions

Use this runbook when setting up Ledger on a fresh machine, resetting the local SQLite database before a live demonstration, or running the full quality check suite.

- **Required runtimes**: PHP 8.3+ (with `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `curl`, `xml`, `bcmath`, `fileinfo`), Composer 2, Node.js 22+, and npm.
- **No external services required**: Uses SQLite (`database/database.sqlite`) and the `database` queue/cache/session drivers by default.

## Steps

### 1. First-Time Bootstrap

```bash
composer setup
php artisan db:seed
```

`composer setup` installs PHP/JS dependencies, copies `.env.example` to `.env` if absent, generates `APP_KEY`, runs migrations, and builds the frontend bundle.

### 2. Reset & Reseed Demo Data (Manual / Destructive to Local DB)

> **Manual / confirm before running**: Drops and recreates all tables in the local SQLite database.

```bash
php artisan migrate:fresh --seed
```

This creates the seeded admin and analyst users (defined in `database/seeders/DatabaseSeeder.php`), six customers with accounts and ledger activity, a sample transfer, and credit requests in multiple states (including queued jobs for asynchronous evaluation).

### 3. Start the Local Development Stack

```bash
composer run dev
```

Starts the HTTP server (`http://localhost:8000`), queue worker, log viewer, and Vite dev server concurrently.

### 4. Run Quality & Test Gates

Run the full CI check suite (formatting, ESLint, TypeScript, Pint, PHPStan, and Pest):

```bash
composer ci:check
```

Or run individual checks:

```bash
php artisan test --compact
vendor/bin/pint --parallel --test
composer types:check
npm run types:check
npm run check
```

## Verification

- **Web dashboard**: Open `http://localhost:8000/login` and sign in with the seeded credentials from `database/seeders/DatabaseSeeder.php`.
- **Health endpoint**: `curl -i http://localhost:8000/up` returns `200 OK`.
- **Queue processing**: Submit a credit request while `composer run dev` is running and confirm its status transitions from `pending` to `approved` or `rejected`.
- **Test suite**: `php artisan test --compact` reports all tests passing.

## Rollback / Gotchas

- **PHPStan 128M OOM crash**: Running `composer types:check` (`phpstan analyse`) under PHP's default `128M` memory limit crashes the parallel worker. Run `vendor/bin/phpstan analyse --memory-limit=512M` (or increase `memory_limit` in `php.ini`).
- **Vite+ formatting failures (`vp check`)**: If `composer ci:check` stops at `npm run check`, run `npm run check:fix` to auto-format reported files before re-running CI checks.
- **Queued credit requests not evaluating**: `QUEUE_CONNECTION=database` requires an active worker. Either run `composer run dev` or start a standalone worker with `php artisan queue:work`.
- **Stale frontend assets (`Unable to locate file in Vite manifest`)**: Run `npm run build` or keep `composer run dev` running.
- **Laravel Cloud CLI (`cloud`) not on `PATH`**: When deploying via the Laravel Cloud CLI, ensure Composer's global `vendor/bin` directory is included in your shell `PATH`.
- **Recovering a corrupted local SQLite file**: Delete `database/database.sqlite`, run `touch database/database.sqlite`, and re-run `php artisan migrate:fresh --seed`.
