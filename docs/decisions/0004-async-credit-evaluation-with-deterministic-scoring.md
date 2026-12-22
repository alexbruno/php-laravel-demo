# ADR-0004: Asynchronous Credit Evaluation with Deterministic Scoring and Admin RBAC

- **Status**: Accepted
- **Date**: 2026-12-21
- **References**: [Architecture Guide](../architecture.md), [Domain Knowledge](../domain.md)

## Context

Credit limit requests should not block API callers while scoring runs, must remain auditable and predictable, and must allow administrators (but not analysts) to manually approve or reject pending requests without double-deciding a request.

## Decision

1. Submitting a credit request (`SubmitCreditRequest`) persists it in `pending` status, dispatches the queued job `EvaluateCreditRequest`, and returns `202 Accepted` on `/api/v1`.
2. Isolate automated underwriting rules in `App\Services\CreditScoring` as pure, deterministic checks (customer must be `active`, `installments <= 12`, `amount_cents <=` sum of active accounts' available limits).
3. Route both automated job decisions and manual operator decisions through `DecideCreditRequest`, which locks the request row (`lockForUpdate()`), rejects non-pending requests (`CreditRequestAlreadyDecidedException` -> `409`), and increases the customer's first active account's `credit_limit_cents` on approval.
4. Enforce manual decision permissions with `CreditRequestPolicy::decide()`, allowing only `UserRole::Admin` on `pending` requests.

## Alternatives Considered

- **Synchronous scoring inside the HTTP controller**: Simpler to trace, but couples HTTP latency to scoring logic and leaves no clear boundary for future external bureau checks.
- **Middleware-only role checks**: Duplicates pending-state checks across API and web controllers instead of centralizing authorization in a Laravel Policy.

## Consequences

- **Positive**: Clean separation between submission, async orchestration (`EvaluateCreditRequest`), pure business scoring (`CreditScoring`), and transactional state transition (`DecideCreditRequest`); safe against race conditions between the worker and a manual admin override.
- **Negative / Trade-offs**: Automated evaluation requires a running queue worker (`php artisan queue:work` or `composer run dev`); if a customer has no active account when approved, the request is marked approved without modifying any account limit.
- **Follow-up**: Add dedicated unit tests for `CreditScoring` rules and consider rejecting approval if the customer has zero active accounts.
