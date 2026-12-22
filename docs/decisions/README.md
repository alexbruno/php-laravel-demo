# Architecture Decision Records (ADRs)

This directory captures the significant technical and architectural decisions made when scaffolding and evolving Ledger. Records are immutable once accepted; future changes supersede prior ADRs rather than rewriting them.

| ADR                                                                      | Title                                                                           | Status   | Date       |
| :----------------------------------------------------------------------- | :------------------------------------------------------------------------------ | :------- | :--------- |
| [ADR-0001](./0001-integer-cents-and-append-only-ledger.md)               | Store Money as Integer Cents with an Append-Only Ledger                         | Accepted | 2026-12-21 |
| [ADR-0002](./0002-shared-domain-actions-across-api-and-inertia.md)       | Share Single-Purpose Domain Actions Across API and Inertia                      | Accepted | 2026-12-21 |
| [ADR-0003](./0003-pessimistic-row-locking-and-scoped-idempotency.md)     | Pessimistic Row Locking, Ordered Locks, and Account-Scoped Idempotency          | Accepted | 2026-12-21 |
| [ADR-0004](./0004-async-credit-evaluation-with-deterministic-scoring.md) | Asynchronous Credit Evaluation with Deterministic Scoring and Admin RBAC        | Accepted | 2026-12-21 |
| [ADR-0005](./0005-dual-auth-fortify-and-sanctum-with-inertia-react.md)   | Monolithic Laravel 13 + Inertia 3 + React 19 with Dual Auth and SQLite Defaults | Accepted | 2026-12-21 |
