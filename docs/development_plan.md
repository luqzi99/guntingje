# Development Plan

## Alignment with Spec
This project becomes the **Barber & Salon Operations Management System** described in `docs/overall_spec.md` and `docs/user_flows.md`. The immediate focus is on Phase 1 (Core Queue + Roles) and mapping owner/barber/customer flows into backend contracts and supporting documentation.

### High-level milestones
1. **Core domain modeling** – define queue tickets, statuses, users (owner/barber/customer), chairs/branches, and services as Laravel models, enums, factories, and migrations.
2. **Auth + roles** – integrate Sanctum + Spatie permissions for Owner, Barber, Customer, and apprentice accounts; build onboarding workflows for owners to register staff/services.
3. **Queue orchestration** – implement ticket lifecycle (WAITING → IN_PROGRESS → DONE / CANCELLED / NO_SHOW) tied to chair capacity, API endpoints for customers joining via QR/shop code, and barber actions that move the queue forward.
4. **Haircut passport + loyalty scaffolding** – persist haircut records, photos, and loyalty points; surface history for customers.
5. **Frontend scaffolding / API contracts** – once backend endpoints stabilize, ship them to `/api/v1`, document request/response shapes, and prepare placeholder React + Vite PWA clients.

## Current Sprint (Today)
- Documented phase priorities and dependencies here for visibility.
- Kick off domain modeling by creating reusable building blocks that capture queue statuses, role constants, and initial services structure.
- Next actions: craft migrations/models for `Shop`, `Branch`, `Chair`, `QueueTicket`, and `HaircutRecord`; build seeders/factories as needed for testing.

## Immediate Development Tasks
1. **Add shared queue status enum** (`WAITING`, `IN_PROGRESS`, `DONE`, `CANCELLED`, `NO_SHOW`) to centralize lifecycle logic and keep future APIs consistent.
2. **Introduce base `QueueTicket` DDD stub** (migration, model) so controllers can reference the domain from day one.
3. **Document acceptance criteria** for the Owner onboarding + Barber "Done Cut" flow in `docs/system_context.md` (if not created yet, start skeleton).

## Dependencies & Risks
- Database (MySQL/Postgres) will require migrations to be in sync with future Laravel queue services.
- Photo storage should initially point to `public/storage` and be abstracted behind a service so we can swap to S3 later.
- OTP verification is stubbed for now, so make sure the queue allows unverified entries until later phases.

## How to get started
1. Run `php artisan migrate` after adding migrations to ensure schema is valid.
2. Seed owner with sample shop/chair data to exercise queue logic locally.
3. Draft API contracts in `docs/api_contract.md` referencing the enums and models you create.
