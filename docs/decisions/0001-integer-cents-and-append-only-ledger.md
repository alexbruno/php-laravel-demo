# ADR-0001: Store Money as Integer Cents with an Append-Only Ledger

- **Status**: Accepted
- **Date**: 2026-12-21
- **References**: [Architecture Guide](../architecture.md), [Domain Knowledge](../domain.md)

## Context

Financial applications suffer from rounding drift when monetary amounts are represented as binary floating-point numbers, and auditing account history becomes unreliable if balances are mutated in place without an immutable trail.

## Decision

Store all monetary quantities (`balance_cents`, `credit_limit_cents`, `amount_cents`, `balance_after_cents`) as 64-bit signed integers (`bigInteger`) representing minor currency units (cents). Format display strings without floating-point arithmetic via `App\Support\Money::toDecimal()`.

Record every balance movement in an append-only `ledger_entries` table where `LedgerEntry::UPDATED_AT` is `null` and each row captures the signed `amount_cents` alongside the post-movement `balance_after_cents`.

## Alternatives Considered

- **SQL `DECIMAL(15,2)` + PHP `bcmath` strings**: Avoids binary float drift, but adds string-casting friction across Eloquent casts, JSON serialization, and TypeScript types.
- **Mutable transaction records / balance-only updates**: Simpler schema, but breaks financial auditability and prevents point-in-time statement reconstruction.
- **Third-party money value-object library (e.g., `brick/money` or `moneyphp/money`)**: Adds a dependency and hydration overhead that is unnecessary for a single-precision minor-unit ledger.

## Consequences

- **Positive**: Exact integer arithmetic across PHP, SQLite/SQL, JSON APIs, and TypeScript; full audit trail with `balance_after_cents` snapshots per entry.
- **Negative / Trade-offs**: Callers must consistently convert display decimals to/from cents at UI/API boundaries; multi-currency minor-unit exponents (e.g., 0- or 3-decimal currencies) are not modeled yet.
- **Follow-up**: If multi-currency with differing minor units is introduced later, add a currency exponent lookup table or dedicated value object.
