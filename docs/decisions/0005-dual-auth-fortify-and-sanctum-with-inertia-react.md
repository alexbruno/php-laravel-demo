# ADR-0005: Monolithic Laravel 13 + Inertia 3 + React 19 with Dual Auth and SQLite Defaults

- **Status**: Accepted
- **Date**: 2026-12-21
- **References**: [Architecture Guide](../architecture.md), [Local Development Runbook](../runbooks/local-development-and-demo-reset.md)

## Context

The application must showcase production-grade Laravel backend architecture alongside a modern, responsive operations dashboard while remaining trivial to clone, boot, test, and demonstrate locally without requiring Docker or external database/broker services.

## Decision

1. Build a unified monolith using **Laravel 13**, **Inertia 3**, **React 19**, **TypeScript**, **Tailwind CSS 4**, and **Laravel Wayfinder** (typed route/action helpers) bundled with **Vite+**.
2. Use **Laravel Fortify** (with 2FA and passkeys support) for stateful web dashboard authentication, and **Laravel Sanctum** for stateless bearer-token authentication on `/api/v1` (with `throttle:5,1` on token issuance).
3. Default local configuration (`.env.example`) to **SQLite** and the **`database`** driver for queues, cache, and sessions, orchestrated locally via `composer run dev` (`php artisan dev`).

## Alternatives Considered

- **Separate React SPA + API-only Laravel backend**: Requires maintaining a second auth/CORS layer, duplicate DTO/routing glue, and two independent build/deploy pipelines.
- **Blade + Livewire**: Strong Laravel integration, but does not demonstrate TypeScript + React 19 + Inertia 3 patterns.
- **Mandatory Docker Compose (PostgreSQL + Redis)**: Closer to production parity, but adds startup friction and blocks demos in environments without Docker.

## Consequences

- **Positive**: Zero-dependency local onboarding (`composer setup && composer run dev`), end-to-end TypeScript safety via Wayfinder + domain types, and clean separation between browser session auth and API bearer tokens.
- **Negative / Trade-offs**: SQLite and database queues are intended for local development and demos; production deployments should switch `DB_CONNECTION` to PostgreSQL/MySQL and `QUEUE_CONNECTION` / `CACHE_STORE` to Redis or managed services (e.g., Laravel Cloud).
- **Follow-up**: Document production driver migration steps if deploying beyond a single-instance demo environment.
