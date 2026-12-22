# Ledger — Laravel API & React Dashboard Demo

A small credit and ledger platform built with Laravel 13, Inertia 3 + React 19, TypeScript, Sanctum, and Pest. It was built as a hands-on demonstration of Laravel application architecture for a software engineering role.

The application exposes a versioned JSON API (`/api/v1`) for customers, credit accounts, ledger transactions, and credit requests. The same domain actions are used by a server-rendered React dashboard for day-to-day operations.

## Features

- **Customers and credit accounts** with an approved credit limit, balance, and available limit.
- **Immutable ledger** storing every deposit, withdrawal, and transfer as an append-only entry with the resulting balance.
- **Atomic transfers** between accounts inside a database transaction with row-level locking and ordered locking to avoid deadlocks.
- **Idempotency** on deposits, withdrawals, and transfers via the `Idempotency-Key` header.
- **Credit requests** submitted through a queued job (`EvaluateCreditRequest`) and decided automatically by a deterministic scoring service.
- **Role-based decisions**: only administrators can approve or reject pending credit requests; analysts have read-only access to decisions.
- **Token authentication** with Laravel Sanctum.
- **Domain exceptions** mapped to consistent JSON error responses for API clients.
- **Operations dashboard** with metrics, account search, statements, deposit/withdrawal forms, and credit request management.

## Stack

- PHP 8.5, Laravel 13
- Inertia 3, React 19, TypeScript, Tailwind CSS 4
- Laravel Fortify (session authentication), Laravel Sanctum (API tokens)
- SQLite by default, database queue driver
- Pest 5, PHPStan (Larastan), Laravel Pint, Laravel Wayfinder, Laravel Boost

## Getting Started

Requirements: PHP 8.3+ (8.5 used here), Composer, Node.js 22+ and npm, SQLite.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
npm install
npm run build
```

Or use the shortcut script and then seed the demo data:

```bash
composer setup
php artisan db:seed
```

Start the development environment (web server, queue worker, log viewer, and Vite):

```bash
composer run dev
```

The application is available at [http://localhost:8000](http://localhost:8000).

### Demo credentials

| Role    | Email                 | Password   |
| ------- | --------------------- | ---------- |
| Admin   | `admin@ledger.test`   | `password` |
| Analyst | `analyst@ledger.test` | `password` |

The seed creates six customers with accounts and ledger activity, a transfer between two accounts, and credit requests in different states. Two requests are queued for asynchronous evaluation when the queue worker is running.

## Dashboard

After signing in at `/login`, the sidebar provides:

- **Dashboard** — totals for balances, approved credit limit, customers, pending credit requests, top accounts, and recent ledger activity.
- **Accounts** — searchable paginated list; open an account to see its balance, limits, statement, and record deposits or withdrawals.
- **Credit requests** — submit a new request, track statuses, and (as an admin) approve or reject pending requests.

## API

Base URL: `http://localhost:8000/api/v1`

All endpoints except `POST /auth/tokens` require `Authorization: Bearer <token>` and return JSON. List endpoints accept `page` and `per_page` (capped at 100).

### Authentication

| Method   | Endpoint               | Description                          |
| -------- | ---------------------- | ------------------------------------ |
| `POST`   | `/auth/tokens`         | Issue a token from email/password    |
| `DELETE` | `/auth/tokens/current` | Revoke the token used in the request |
| `GET`    | `/me`                  | Authenticated user profile           |

```bash
TOKEN=$(curl -s -X POST http://localhost:8000/api/v1/auth/tokens \
  -H 'Content-Type: application/json' \
  -d '{"email":"admin@ledger.test","password":"password","device_name":"curl"}' \
  | php -r 'echo json_decode(stream_get_contents(STDIN), true)["token"];')
```

### Customers and accounts

| Method | Endpoint           | Description                                                                             |
| ------ | ------------------ | --------------------------------------------------------------------------------------- |
| `GET`  | `/customers?q=...` | List/search customers                                                                   |
| `POST` | `/customers`       | Create a customer (`name`, `document`, `email`)                                         |
| `GET`  | `/customers/{id}`  | Show a customer with accounts                                                           |
| `GET`  | `/accounts`        | List accounts (`customer_id` filter)                                                    |
| `POST` | `/accounts`        | Open an account (`customer_id`, optional `credit_limit_cents`, `initial_deposit_cents`) |
| `GET`  | `/accounts/{id}`   | Show an account                                                                         |

```bash
curl -s -X POST http://localhost:8000/api/v1/accounts \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"customer_id":1,"credit_limit_cents":200000,"initial_deposit_cents":50000}'
```

### Money movements

All amounts are integer cents. `amount_cents` is always positive in the request; ledger entries are signed (credits positive, debits negative). Send `Idempotency-Key: <unique-key>` to make a retry return the original result (`200`) instead of creating a duplicate (`201` on first call).

| Method | Endpoint                     | Description                                  |
| ------ | ---------------------------- | -------------------------------------------- |
| `POST` | `/accounts/{id}/deposits`    | Record a deposit                             |
| `POST` | `/accounts/{id}/withdrawals` | Record a withdrawal                          |
| `POST` | `/transfers`                 | Transfer between two accounts                |
| `GET`  | `/accounts/{id}/statement`   | Paginated statement + summary (`from`, `to`) |

```bash
curl -s -X POST http://localhost:8000/api/v1/accounts/1/deposits \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -H 'Idempotency-Key: deposit-001' \
  -d '{"amount_cents":15000,"description":"Payroll"}'

curl -s -X POST http://localhost:8000/api/v1/accounts/1/withdrawals \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"amount_cents":5000,"description":"Card purchase"}'

curl -s -X POST http://localhost:8000/api/v1/transfers \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"source_account_id":1,"destination_account_id":2,"amount_cents":2500,"description":"Split bill"}'

curl -s "http://localhost:8000/api/v1/accounts/1/statement?from=2026-01-01&to=2026-12-31" \
  -H "Authorization: Bearer $TOKEN"
```

A withdrawal or transfer that exceeds `balance + credit limit` returns `409`. A withdrawal on a frozen account also returns `409`. Transfers to the same account return `422`.

### Credit requests

| Method | Endpoint                         | Description                                                                          |
| ------ | -------------------------------- | ------------------------------------------------------------------------------------ |
| `GET`  | `/credit-requests`               | List requests (`status`, `customer_id`)                                              |
| `POST` | `/credit-requests`               | Submit a request (`customer_id`, `amount_cents`, `installments`)                     |
| `GET`  | `/credit-requests/{id}`          | Show a request                                                                       |
| `POST` | `/credit-requests/{id}/decision` | Approve/reject (`decision`: `approve` or `reject`, `reason` required when rejecting) |

Submitting a request returns `202` and dispatches `EvaluateCreditRequest`. The automated analysis rejects blocked customers, more than 12 installments, or requests above the sum of the customer's available limits; otherwise it approves the request and raises the credit limit of the customer's first active account. Decisions require the `admin` role and a `pending` request; otherwise the API returns `403`.

```bash
curl -s -X POST http://localhost:8000/api/v1/credit-requests \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"customer_id":1,"amount_cents":50000,"installments":6}'

curl -s -X POST http://localhost:8000/api/v1/credit-requests/1/decision \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"decision":"reject","reason":"Manual review"}'
```

### Error responses

| Status | When                                                              |
| ------ | ----------------------------------------------------------------- |
| `401`  | Missing or invalid token                                          |
| `403`  | Policy failure (e.g. non-admin deciding a credit request)         |
| `404`  | Unknown resource                                                  |
| `409`  | Insufficient funds, inactive account, or already-decided request  |
| `422`  | Validation error, same-account transfer, invalid decision payload |

## Architecture Notes

- **Money** is stored as integer cents (`*_cents`) to avoid floating-point errors; `App\Support\Money::toDecimal()` formats values for API display.
- **Domain actions** live in `app/Actions/Accounts` and `app/Actions/CreditRequests`. Controllers validate input and delegate to these actions, so the API and Inertia forms share identical business rules.
- **Ledger entries** are append-only (`UPDATED_AT = null`) and carry `balance_after_cents` for auditability.
- **Idempotency** is enforced per account via a unique `(account_id, idempotency_key)` constraint and replayed by the actions.
- **Credit scoring** is isolated in `App\Services\CreditScoring`, with rules expressed as pure checks over the customer and accounts.
- **Authorization** is enforced with `App\Policies\CreditRequestPolicy` and `Gate::authorize`.
- **JSON error mapping** is configured in `bootstrap/app.php` for API and JSON requests.

## Testing and Quality

```bash
php artisan test --compact     # Pest feature + unit tests
vendor/bin/pint --dirty        # Code style
composer types:check           # PHPStan / Larastan
npm run types:check            # TypeScript
npm run build                  # Production frontend build
```

The suite covers token auth, customer/account endpoints, deposits, withdrawals, idempotency, transfers and rollback paths, statement filtering/summary, credit request queueing and decisions, web form flows, and money formatting.

## Deployment

When you are ready to share the application, you can deploy it to [Laravel Cloud](https://cloud.laravel.com) for a managed production environment. The Laravel Cloud CLI is installed locally (`cloud`) and the deployment skill is available in `.agents/skills/deploying-to-cloud`.
