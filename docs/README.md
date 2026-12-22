# Ledger Documentation

Welcome to the documentation for **Ledger**, a credit and ledger platform built with Laravel 13, Inertia 3, React 19, TypeScript, and Sanctum.

## Documentation Map

| Document                                               | Audience                      | Purpose                                                                                              |
| :----------------------------------------------------- | :---------------------------- | :--------------------------------------------------------------------------------------------------- |
| [Architecture Guide](./architecture.md)                | Engineers, Architects, CTO    | System topology, code structure, data model, concurrency, error mapping, and testing architecture    |
| [Domain Knowledge](./domain.md)                        | Engineers, Product, AI Agents | Ubiquitous language, entity boundaries, state machines, and durable business invariants              |
| [Architecture Decision Records](./decisions/README.md) | Engineers, Architects, CTO    | Why key technical and scaffolding decisions were made, alternatives rejected, and trade-offs         |
| [Operational Runbooks](./runbooks/README.md)           | Engineers, Operators          | Repeatable local setup, demo reset/seed procedures, CI/quality checks, and known environment gotchas |

## Quick Orientation

- **What it does**: Manages customers, credit accounts, append-only ledger transactions (deposits, withdrawals, atomic transfers), and asynchronous credit limit requests with role-based manual overrides.
- **Two interfaces, one domain**: Both the versioned REST API (`/api/v1`) and the Inertia/React operations dashboard call the same domain Action classes under `app/Actions/`.
- **Core engineering guarantees**: Integer-cent money arithmetic, pessimistic row locking with ordered locks for deadlock prevention, per-account idempotency replay, and deterministic credit scoring.
