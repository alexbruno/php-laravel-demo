# ADR-0003: Pessimistic Row Locking, Ordered Locks, and Account-Scoped Idempotency

- **Status**: Accepted
- **Date**: 2026-12-21
- **References**: [Architecture Guide](../architecture.md), [Domain Knowledge](../domain.md), [ADR-0001](./0001-integer-cents-and-append-only-ledger.md)

## Context

Concurrent deposits, withdrawals, or transfers on the same account can cause lost updates or negative available limits. Concurrent transfers between two accounts in opposite directions (`A -> B` and `B -> A`) can deadlock if rows are locked in arbitrary order. Additionally, network retries on API mutations must not duplicate ledger movements.

## Decision

1. Wrap every balance-mutating Action and credit decision in `DB::transaction()` and acquire row-level locks via `lockForUpdate()`.
2. In `TransferFunds`, lock both participating accounts in deterministic ascending primary-key order (`orderBy('id')->lockForUpdate()`).
3. Enforce idempotency via a composite unique index on `ledger_entries(account_id, idempotency_key)` and extract the `Idempotency-Key` header via the `MergesIdempotencyKey` request trait. On duplicate keys, replay the existing entry (or transfer pair by `reference`) without mutating balances, returning `201 Created` on initial execution and `200 OK` on replay.

## Alternatives Considered

- **Optimistic locking (version column + retry loop)**: Works under low contention, but pushes retry complexity into actions and clients for hot ledger accounts.
- **Separate `idempotency_keys` table storing serialized HTTP responses**: Supports arbitrary non-ledger endpoints, but adds extra schema, TTL cleanup jobs, and payload-hash management not needed for ledger movements.
- **Application-level distributed locks (Redis)**: Requires an external Redis dependency and does not protect against direct database writes.

## Consequences

- **Positive**: Prevents race conditions, lost updates, transfer deadlocks, and duplicate charges using standard relational primitives with zero external infrastructure.
- **Negative / Trade-offs**: SQLite serializes writes at the database level rather than true per-row locking (row locks take full effect on PostgreSQL/MySQL in production); idempotency keys are scoped per account and do not currently validate that a replayed request's payload matches the original amount.
- **Follow-up**: In production deployments, run on PostgreSQL or MySQL to leverage true row-level locking, and consider payload-fingerprint verification if strict idempotency mismatch rejection (`422`/`409`) is required.
