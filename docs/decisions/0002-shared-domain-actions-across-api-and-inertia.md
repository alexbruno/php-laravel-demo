# ADR-0002: Share Single-Purpose Domain Actions Across API and Inertia

- **Status**: Accepted
- **Date**: 2026-12-21
- **References**: [Architecture Guide](../architecture.md), [Domain Knowledge](../domain.md)

## Context

Ledger exposes the same core business capabilities—recording deposits, recording withdrawals, submitting credit requests, and deciding credit requests—through both the `/api/v1` JSON API and the Inertia/React operations dashboard. Duplicating business rules inside controllers risks behavioral drift between API and UI flows.

## Decision

Encapsulate each domain write use case in a dedicated, single-responsibility Action class under `app/Actions/` (`OpenAccount`, `RecordDeposit`, `RecordWithdrawal`, `TransferFunds`, `SubmitCreditRequest`, `DecideCreditRequest`).

Keep both API controllers (`app/Http/Controllers/Api/V1/*`) and Inertia web controllers (`app/Http/Controllers/*`) thin: controllers handle HTTP validation, authorization, and response serialization, then delegate all state changes to Actions.

## Alternatives Considered

- **Fat Eloquent models**: Mixes persistence with cross-aggregate orchestration (e.g., transfers across two accounts, dispatching jobs, updating credit limits).
- **Large monolithic service classes (`AccountService`, `CreditService`)**: Tends to accumulate unrelated methods and broad constructor dependencies over time.
- **Full CQRS / Event Sourcing**: Disproportionate complexity for the current scope (violates KISS/YAGNI).

## Consequences

- **Positive**: Identical business invariants, locking, and idempotency semantics across API, dashboard, jobs, and seeders; actions are easy to read, inject, and test in isolation.
- **Negative / Trade-offs**: More small files under `app/Actions/`; read queries (filtering, pagination, dashboard aggregations) remain in controllers rather than dedicated query objects.
- **Follow-up**: Extract dedicated query classes only if dashboard or statement reporting queries become reused across multiple endpoints.
