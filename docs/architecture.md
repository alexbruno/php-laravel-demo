# System Architecture

Ledger is a monolithic Laravel 13 credit and ledger platform that serves two first-class clients—a versioned REST JSON API (`/api/v1`) and a server-driven React 19 operations dashboard (Inertia 3)—from a single, shared domain layer.

## 1. High-Level Topology

```mermaid
flowchart LR
    API["API Clients (Bearer Token)"] -->|"JSON /api/v1/*"| Sanctum["Sanctum Auth + Form Requests"]
    Web["Operations Dashboard (Inertia 3 + React 19)"] -->|"Session + CSRF"| Fortify["Fortify Auth (2FA / Passkeys)"]

    Sanctum --> ApiCtrl["API V1 Controllers"]
    Fortify --> WebCtrl["Web Inertia Controllers"]

    ApiCtrl --> Actions["Domain Actions (app/Actions/)"]
    WebCtrl --> Actions

    Actions --> Models["Eloquent Models & Enums"]
    Actions --> Queue["Database Queue (EvaluateCreditRequest)"]
    Queue --> Scoring["CreditScoring Service"]
    Scoring --> Actions

    Models --> DB[("SQLite (default) / RDBMS")]
```

## 2. Technology Stack

| Layer                   | Technology                                                                   | Notes                                                            |
| :---------------------- | :--------------------------------------------------------------------------- | :--------------------------------------------------------------- |
| **Backend**             | PHP 8.3+ (CI: 8.5), Laravel 13                                               | Streamlined `bootstrap/app.php` configuration                    |
| **Frontend**            | Inertia 3, React 19, TypeScript 5, Tailwind CSS 4                            | Radix UI primitives + Wayfinder typed route helpers              |
| **Build Tooling**       | Vite+ (`vp`), `@inertiajs/vite`, `@laravel/vite-plugin-wayfinder`            | Single toolchain for bundling, linting, and formatting           |
| **Authentication**      | Laravel Fortify (web sessions, 2FA, passkeys) + Laravel Sanctum (API tokens) | Role column (`admin` / `analyst`) on `users`                     |
| **Persistence & Queue** | SQLite (default), `database` driver for queue, cache, and sessions           | Zero external daemon requirements for local demos                |
| **Quality & Tests**     | Pest 5, PHPStan / Larastan, Laravel Pint, `tsc --noEmit`                     | Unified in `composer ci:check` and `.github/workflows/tests.yml` |

## 3. Codebase Organization

### Backend (`app/`)

- **`app/Actions/Accounts/`** — Core financial use cases with transaction and lock boundaries:
    - `OpenAccount`: Creates an active account with a unique `AC-` number and optionally delegates initial funding to `RecordDeposit`.
    - `RecordDeposit`: Locks account, replays on matching `idempotency_key`, enforces active status, increments balance, appends `deposit` ledger entry.
    - `RecordWithdrawal`: Locks account, replays on matching `idempotency_key`, enforces active status and `availableLimitCents()`, decrements balance, appends negative `withdrawal` ledger entry.
    - `TransferFunds`: Rejects same-account transfers, locks both accounts ordered by `id`, replays via source `idempotency_key` + `reference`, validates both accounts and funds, updates both balances, and appends paired `transfer_out` / `transfer_in` entries sharing a UUID `reference`.
- **`app/Actions/CreditRequests/`**:
    - `SubmitCreditRequest`: Creates a `pending` request and dispatches `EvaluateCreditRequest`.
    - `DecideCreditRequest`: Locks the request, enforces pending status, increments the first active account's `credit_limit_cents` when approved, and persists `status`, `reason`, and `decided_at`.
- **`app/Services/CreditScoring.php`** — Pure, deterministic evaluation service (customer status, installment cap `<= 12`, total active available limit check).
- **`app/Jobs/EvaluateCreditRequest.php`** — Queued job (`ShouldQueue`) that reloads a fresh `CreditRequest`, skips if no longer pending, calls `CreditScoring`, and delegates persistence to `DecideCreditRequest`.
- **`app/Models/` & `app/Enums/`** — Eloquent models (`User`, `Customer`, `Account`, `LedgerEntry`, `CreditRequest`) using PHP 8 attributes (`#[Fillable]`, `#[Scope]`) and backed string enums (`UserRole`, `CustomerStatus`, `AccountStatus`, `LedgerEntryType`, `CreditRequestStatus`).
- **`app/Policies/CreditRequestPolicy.php`** — Enforces that only `admin` users can decide `pending` credit requests.
- **`app/Exceptions/`** — Domain exceptions (`InsufficientFundsException`, `AccountNotActiveException`, `TransferNotAllowedException`, `CreditRequestAlreadyDecidedException`) mapped centrally to HTTP JSON status codes (`409` / `422`) in `bootstrap/app.php`.
- **`app/Http/Controllers/`**:
    - `Api/V1/*`: Thin JSON controllers validating via `App\Http\Requests\Api\V1\*` and serializing via `App\Http\Resources\*`.
    - Root controllers (`DashboardController`, `AccountController`, `CreditRequestController`, `Settings/*`): Inertia controllers rendering React pages under `resources/js/pages/`.
- **`app/Support/Money.php`** — Float-free integer-cent to decimal string formatter (`toDecimal()`).

### Frontend (`resources/js/`)

- **`pages/`** — Inertia page components:
    - `dashboard.tsx`: KPI totals, top accounts, recent ledger activity.
    - `accounts/index.tsx` & `accounts/show.tsx`: Paginated account search, account summary, statement table, deposit/withdrawal forms.
    - `credit-requests/index.tsx`: Credit request submission, status tracking, and admin-only approve/reject actions.
    - `auth/*` & `settings/*`: Fortify authentication, profile, appearance, 2FA, and passkey management.
- **`components/`** — Reusable UI primitives (`components/ui/*` based on Radix UI) and domain components (`status-badge.tsx`, `pagination.tsx`, `app-sidebar.tsx`).
- **`types/domain.ts`** — TypeScript contracts mirroring Laravel API Resources (`Customer`, `Account`, `LedgerEntry`, `CreditRequest`, `Paginated<T>`).
- **`lib/format.ts`** — Client-side currency (`BRL`) and date formatting helpers.

## 4. Data Model

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        string role "admin | analyst"
    }
    CUSTOMERS {
        bigint id PK
        string name
        string document UK
        string email UK
        string status "active | blocked"
    }
    ACCOUNTS {
        bigint id PK
        bigint customer_id FK
        string number UK
        string currency "default BRL"
        bigint balance_cents
        bigint credit_limit_cents
        string status "active | frozen | closed"
    }
    LEDGER_ENTRIES {
        bigint id PK
        bigint account_id FK
        string type "deposit|withdrawal|transfer_in|transfer_out|adjustment"
        bigint amount_cents
        bigint balance_after_cents
        string description
        string reference "UUID for transfer pairs"
        string idempotency_key "UK with account_id"
        timestamp created_at "append-only"
    }
    CREDIT_REQUESTS {
        bigint id PK
        bigint customer_id FK
        bigint amount_cents
        tinyint installments
        string status "pending | approved | rejected"
        string reason
        timestamp decided_at
    }

    CUSTOMERS ||--o{ ACCOUNTS : owns
    ACCOUNTS ||--o{ LEDGER_ENTRIES : records
    CUSTOMERS ||--o{ CREDIT_REQUESTS : submits
```

### Key Indexes & Constraints

- `customers`: unique `document`, unique `email`.
- `accounts`: unique `number`, composite index `(customer_id, status)`.
- `ledger_entries`: unique `(account_id, idempotency_key)`, composite index `(account_id, created_at)`, index `reference`.
- `credit_requests`: composite index `(status, created_at)`.

## 5. Request Lifecycle & Error Mapping

### API (`/api/v1`)

- Defined in `routes/api.php`; all routes except `POST /api/v1/auth/tokens` (rate-limited at `throttle:5,1`) require `auth:sanctum`.
- `MergesIdempotencyKey` trait extracts the `Idempotency-Key` header into validated request data (`max:64`).
- `ResolvesPerPage` clamps pagination to a safe maximum (`100`).
- `bootstrap/app.php` forces JSON rendering for `api/*` and maps domain exceptions consistently:
    - `InsufficientFundsException` -> `409 Conflict`
    - `AccountNotActiveException` -> `409 Conflict`
    - `CreditRequestAlreadyDecidedException` -> `409 Conflict`
    - `TransferNotAllowedException` -> `422 Unprocessable Entity`

### Web Operations Dashboard

- Defined in `routes/web.php` and `routes/settings.php`, protected by `['auth', 'verified']`.
- `HandleInertiaRequests` shares authenticated user state, flash messages, and sidebar state.
- Controllers catch domain exceptions where appropriate or delegate to Laravel validation/authorization so operators receive immediate inline feedback via Inertia.

## 6. Testing & Verification Strategy

- **Feature tests (`tests/Feature/Api/*`, `tests/Feature/OperationsPagesTest.php`, `tests/Feature/Auth/*`, `tests/Feature/Settings/*`)**: Exercise full HTTP cycles, Sanctum token auth, idempotency replay (`201` -> `200`), transfer rollback behavior, statement filtering, queued credit evaluation, policy enforcement, and Inertia page props/forms.
- **Unit tests (`tests/Unit/Support/MoneyTest.php`)**: Verify float-free decimal formatting edge cases.
- **Static & style gates**: Pint (`lint:check`), Larastan/PHPStan (`types:check`), TypeScript (`npm run types:check`), and Vite+ (`npm run check`), wired into `composer ci:check` and GitHub Actions (`.github/workflows/tests.yml`).
