# Domain Knowledge

This document defines the canonical domain language and durable business invariants enforced by Ledger.

## Ubiquitous Language

| Term                | Canonical Definition                                                                                                                                                                                                                                  | Do Not Confuse With / Avoid Calling                                                                                                   |
| :------------------ | :---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------ |
| **Customer**        | An individual or entity (`customers`) identified by a unique `document` and `email` who owns one or more credit accounts and submits credit requests. Has status `active` or `blocked`.                                                               | Do not call `User` (a `User` is an authenticated internal operator or API client, not a banking customer).                            |
| **User**            | An authenticated operator or API actor (`users`) with a `UserRole` (`admin` or `analyst`). Signs into the dashboard via Fortify or authenticates to `/api/v1` via Sanctum tokens.                                                                     | Do not confuse with `Customer`.                                                                                                       |
| **Account**         | A credit-enabled ledger account (`accounts`) belonging to a `Customer`, identified by a generated `number` (`AC-XXXXXXXXXX`). Holds a `balance_cents`, `credit_limit_cents`, `currency` (default `BRL`), and `status` (`active`, `frozen`, `closed`). | Do not call `Wallet` or `Workspace`.                                                                                                  |
| **Balance**         | The current net monetary position of an account (`balance_cents`). May be negative when the account draws on its approved credit limit.                                                                                                               | Do not confuse with `Available Limit`.                                                                                                |
| **Credit Limit**    | The maximum negative balance (overdraft/credit line) an account is allowed to reach (`credit_limit_cents`, non-negative integer cents).                                                                                                               | Do not confuse with `Balance` or `Available Limit`.                                                                                   |
| **Available Limit** | The maximum amount an account can currently withdraw or transfer out: `max(0, balance_cents + credit_limit_cents)`.                                                                                                                                   | Do not equate to `credit_limit_cents` alone.                                                                                          |
| **Ledger Entry**    | An immutable, append-only financial record (`ledger_entries`) representing a single account movement (`deposit`, `withdrawal`, `transfer_in`, `transfer_out`, or `adjustment`). Stores signed `amount_cents` and the resulting `balance_after_cents`. | Never treat as mutable; ledger entries have no `updated_at` timestamp and must never be edited or deleted in place.                   |
| **Transfer**        | An atomic movement of funds between two distinct active accounts that creates a paired `transfer_out` (negative) and `transfer_in` (positive) ledger entry linked by a shared UUID `reference`.                                                       | Not a single ledger row; always two entries sharing one `reference`.                                                                  |
| **Idempotency Key** | An optional client-supplied string (up to 64 characters via the `Idempotency-Key` HTTP header) scoped per account to guarantee at-most-once execution of deposits, withdrawals, and transfers.                                                        | Not a global transaction ID; uniqueness is enforced on `(account_id, idempotency_key)`.                                               |
| **Credit Request**  | A customer's request (`credit_requests`) to increase their credit limit by `amount_cents` over `installments` periods. Transitions from `pending` to `approved` or `rejected`.                                                                        | Do not call `Loan` (approval increases the credit limit on an existing active account rather than disbursing a separate loan ledger). |
| **Admin / Analyst** | Internal `UserRole` values. `admin` can approve or reject pending credit requests; `analyst` is the default role and has read/operational access without credit-decision authority.                                                                   | Do not bypass `CreditRequestPolicy` with ad-hoc role checks in controllers.                                                           |

## Business Invariants & Rules

### Money & Ledger Integrity

1. **Integer cents only**: All monetary values are stored and calculated as signed/unsigned 64-bit integers (`*_cents`). Floating-point arithmetic is prohibited; decimal formatting for display uses `App\Support\Money::toDecimal()`.
2. **Strictly positive movement inputs**: Deposits, withdrawals, and transfers must have `amount_cents > 0`. The ledger stores signed amounts (`deposit` and `transfer_in` are positive; `withdrawal` and `transfer_out` are negative).
3. **Append-only ledger**: `LedgerEntry` disables `UPDATED_AT` (`public const UPDATED_AT = null`). Every balance mutation records `balance_after_cents` atomically in the same database transaction.
4. **Account status gate**: Deposits, withdrawals, and transfers require all participating accounts to have `status === AccountStatus::Active`. Frozen or closed accounts raise `AccountNotActiveException` (`409 Conflict` in JSON responses).
5. **Available limit gate**: Withdrawals and transfers require `availableLimitCents() >= amount_cents`. Exceeding it raises `InsufficientFundsException` (`409 Conflict`).
6. **Distinct transfer accounts**: Source and destination accounts in a transfer must not be the same account; otherwise `TransferNotAllowedException` (`422 Unprocessable Entity`) is raised.

### Concurrency & Idempotency

7. **Pessimistic locking**: All balance mutations (`RecordDeposit`, `RecordWithdrawal`, `TransferFunds`) and credit decisions (`DecideCreditRequest`) run inside `DB::transaction()` with `lockForUpdate()`.
8. **Deadlock prevention on transfers**: `TransferFunds` locks both accounts in deterministic ascending primary-key order (`orderBy('id')->lockForUpdate()`).
9. **Idempotent replay**: When an `Idempotency-Key` matches an existing ledger entry on the target (or source, for transfers) account, the action replays the original entry/entries without mutating balances again. API endpoints return `201 Created` on initial execution and `200 OK` on replay.

### Credit Requests & Automated Scoring

10. **Single-transition lifecycle**: A `CreditRequest` starts as `pending` and can transition once to `approved` or `rejected` (recording `reason` and `decided_at`). Attempting to decide an already-decided request raises `CreditRequestAlreadyDecidedException` (`409 Conflict`).
11. **Asynchronous evaluation**: Submitting a `CreditRequest` returns `202 Accepted` on the API and dispatches `EvaluateCreditRequest`. If the request was already decided before the job runs, the job exits without changes.
12. **Deterministic scoring rules (`CreditScoring`)**:
    - Customer must have `status === CustomerStatus::Active` (blocked customers are rejected).
    - `installments` must be `<= 12` (`CreditScoring::MaxInstallments`).
    - `amount_cents` must be `<=` the sum of `availableLimitCents()` across all of the customer's active accounts.
    - Requests passing all three checks are approved automatically.
13. **Approval side effect**: Approving a credit request (whether automated or manual) adds `creditRequest.amount_cents` to `credit_limit_cents` on the customer's first active account ordered by `id` (locked with `lockForUpdate()`).
14. **Decision authorization**: Manual credit decisions require `CreditRequestPolicy::decide()`, which permits only users with `UserRole::Admin` acting on a `pending` request (`403 Forbidden` otherwise).
