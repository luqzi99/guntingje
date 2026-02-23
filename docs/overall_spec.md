# CODEX MULTI-AGENT SPEC — Barber/Salon SaaS (Queue + Passport + Loyalty)

## SYSTEM NAME
Barber & Salon Operations Management System

## CORE PRINCIPLES (Non-negotiable)
- Mobile-first PWA experience.
- Queue progression is triggered by **barber “Done Cut”**, NOT payment.
- Shop capacity is based on **chair count**, NOT number of barbers.
- Phone verification (OTP) is **soft**: customer can join queue first, verify later to unlock full history.
- Haircut photo capture: **1 required photo**, +3 optional.
- Keep MVP lean. Avoid scope creep.

---

# 0) TEAM ROLES (Codex Agents)

## A) Product/PM Agent
Responsibilities:
- Maintain `docs/` (flows, scope, acceptance criteria).
- Ensure features match constraints and non-goals.
- Break tasks into milestones and tickets.

Deliverables:
- `docs/system_context.md`
- `docs/user_flows.md`
- `docs/mvp_scope.md`
- `docs/api_contract.md` (request/response examples)

## B) Frontend Agent (Web/PWA)
Stack recommendation:
- React + Vite + TypeScript
- TailwindCSS (theme based on provided tokens)
- TanStack Query (data fetching)
- React Router
- Zod + React Hook Form
- Zustand (or Context) for lightweight global state
- PWA (optional in MVP)

Deliverables:
- Full scalable folder structure
- Screens for Customer / Barber / Owner
- Reusable component kit matching mockup style
- API integration layer

## C) Backend Agent (Laravel) — MUST FOLLOW LARAVEL GOLDEN RULES
Stack:
- Laravel 10/11
- MySQL/Postgres
- Sanctum for auth (token-based)
- Spatie Laravel Permission (roles)
- Notifications (WhatsApp provider stubbed)
- Storage for photos (local in dev, S3 later)

Deliverables:
- Clean domain-based architecture
- Validations, policies, resources, services
- REST API (versioned `/api/v1`)
- Tests for core flows

## D) Infra/DevOps Agent
Responsibilities:
- Docker Compose for local dev
- Env management
- CI basics
- Storage + queue worker setup
- Observability basics (logs, health)

## E) QA Agent
Responsibilities:
- Define acceptance criteria
- Happy-path + edge cases
- Create Postman/Bruno collection
- Smoke tests checklist

---

# 1) REPO STRUCTURE (Monorepo)

/barber-saas
  /apps
    /web            # React PWA
    /api            # Laravel API
  /docs
  /infra
    docker-compose.yml
    nginx/
    scripts/
  README.md

---

# 2) MVP FEATURES (Build Order)

## Phase 1 — Core Queue + Roles
1. Auth + Roles:
   - Owner, Barber, Customer
2. Owner onboarding:
   - Create shop, branch, chair count
   - Register barbers
   - Create services + pricing
3. Customer:
   - Join queue via QR/shop code
   - Soft OTP verify
   - View queue status (number, people ahead, est wait)
4. Barber:
   - “My Chair” screen: current serving + next list
   - Start Cut -> Done Cut -> queue advances
5. Queue logic:
   - capacity by chairCount
   - statuses: WAITING, IN_PROGRESS, DONE, CANCELLED, NO_SHOW

## Phase 2 — Haircut Passport + Photos
6. Haircut record:
   - 1 required photo + optional 3
   - remarks optional
7. Customer passport:
   - view past cuts timeline

## Phase 3 — Loyalty (Simple)
8. Loyalty points:
   - increments on completed cut
   - config rule placeholder (e.g., 5 cuts free) stored at shop level

---

# 3) FRONTEND — BEST PRACTICE STRUCTURE (Scalable)

/apps/web/src
  /app
    router.tsx
    providers.tsx          # QueryClient, AuthProvider, Theme
  /assets
  /components
    /ui                    # atomic reusable UI (Button, Card, Input, Modal)
    /layout                # AppShell, Header, BottomTabBar
    /domain                # domain-specific reusable components
  /features
    /auth
      api.ts
      hooks.ts
      types.ts
      pages/
    /owner
      pages/
      components/
      api.ts
      types.ts
    /barber
      pages/
      components/
      api.ts
      types.ts
    /customer
      pages/
      components/
      api.ts
      types.ts
    /queue
      api.ts
      hooks.ts
      utils.ts
      types.ts
  /lib
    http.ts               # axios/fetch wrapper, interceptors
    auth.ts               # token storage, session helpers
    cn.ts                 # classnames helper
  /styles
    globals.css
    recipes.ts
  /mocks
  main.tsx

Rules:
- No “god components”.
- Keep pages dumb; business logic in hooks/services.
- Each feature owns its API + types.
- Use route guards by role (Owner/Barber/Customer).
- Use provided design tokens and recipes.

Pages required (MVP):
Customer:
- Scan/Enter shop code
- Join queue (name, phone optional, OTP soft)
- Queue status
- Passport timeline

Barber:
- My Chair (current + up next)
- Customer preview
- In progress
- Finish cut (capture photos + remarks)

Owner:
- Onboarding stepper
- Dashboard
- Live queue view
- Manage services
- Manage staff
- Branch/chairs settings

---

# 4) BACKEND (Laravel) — GOLDEN RULES (Strict)

## Laravel Golden Rules (Must Follow)
1. **Fat Models are NOT allowed**: keep Eloquent models focused on relationships, casts, scopes only.
2. **Controllers stay thin**:
   - Validate request
   - Call a Service/Action
   - Return Resource
3. **Use Form Requests** for validation.
4. **Use API Resources** for responses (never return raw models).
5. **Use Policies** for authorization (per shop/branch access).
6. **Use Services/Actions** for business logic (QueueService, HaircutService, OTPService).
7. **Transactions** for multi-write operations (queue completion + haircut record + loyalty).
8. **No duplication**: create shared helpers and value objects.
9. **Consistent naming**:
   - Table: plural snake_case
   - Models: singular StudlyCase
   - Routes: `/api/v1/...`
10. **Write tests** for core flows:
   - Join queue
   - Start cut
   - Done cut advances queue
   - Create haircut record

---

# 5) BACKEND STRUCTURE (Laravel Domain-ish)

/apps/api
  /app
    /Actions
      /Queue
      /Haircut
      /Shop
    /Http
      /Controllers/Api/V1
      /Requests
      /Resources
    /Models
    /Policies
    /Services
    /Enums
  /routes
    api_v1.php
  /database
    /migrations
    /seeders
  /tests

---

# 6) DATA MODEL (MVP)

Entities:
- shops (id, owner_user_id, name, ...)
- branches (id, shop_id, name, address, chair_count, hours_json)
- services (id, shop_id, name, duration_min, price_cents, active)
- barbers (id, shop_id, user_id, display_name, phone, active)
- customers (id, shop_id, name, phone, phone_verified_at nullable)
- queue_tickets (id, branch_id, customer_id nullable, guest_name nullable, status, number, started_at, completed_at, barber_id nullable)
- haircut_records (id, queue_ticket_id, customer_id nullable, barber_id, service_id nullable, remarks, created_at)
- haircut_photos (id, haircut_record_id, kind ENUM(front/back/left/right/other), path)
- loyalty_accounts (id, customer_id, shop_id, points_int)
- otp_verifications (id, phone, code_hash, expires_at, verified_at nullable)

Enums:
- QueueStatus: WAITING, IN_PROGRESS, DONE, CANCELLED, NO_SHOW
- PhotoKind: FRONT, BACK, LEFT, RIGHT

---

# 7) API CONTRACT (MVP endpoints)

Auth:
- POST /api/v1/auth/login
- POST /api/v1/auth/logout
- GET  /api/v1/me

Owner:
- POST /api/v1/shops (create shop)
- POST /api/v1/branches
- PATCH /api/v1/branches/{id} (chair_count, hours)
- POST /api/v1/barbers
- POST /api/v1/services
- GET  /api/v1/owner/dashboard
- GET  /api/v1/branches/{id}/queue

Customer:
- POST /api/v1/customer/join-queue (shop_code/branch_id, name, phone optional)
- POST /api/v1/customer/send-otp
- POST /api/v1/customer/verify-otp
- GET  /api/v1/customer/queue-status?ticket_id=
- GET  /api/v1/customer/passport (requires verified OR allow limited view)

Barber:
- GET  /api/v1/barber/my-chair (current + up next)
- POST /api/v1/barber/tickets/{id}/start
- POST /api/v1/barber/tickets/{id}/done (advances queue)
- POST /api/v1/barber/tickets/{id}/haircut-record (photos + remarks)

Rules:
- Done Cut endpoint performs:
  - ticket->DONE
  - create haircut_record
  - attach photos
  - increment loyalty
  - trigger queue advancement

---

# 8) IMPLEMENTATION MILESTONES (Execution Plan)

## Milestone 1: Project bootstrap
- Setup monorepo folders
- Docker compose (api, db, web)
- Tailwind theme + tokens
- Laravel auth + roles

## Milestone 2: Queue MVP
- Join queue (customer)
- Barber start/done
- Owner live queue

## Milestone 3: Passport MVP
- Haircut record + photo upload
- Customer passport view

## Milestone 4: Loyalty
- points increment & shop rule config placeholder

---

# 9) DEFINITION OF DONE (DoD)
- All MVP screens usable end-to-end with real API calls.
- Queue advances ONLY on barber done action.
- Chair count limits concurrent “in progress”.
- Soft OTP: user can join queue without verification.
- Haircut record: 1 required photo + optional extra photos.
- Tests: at least 6 core tests passing.
- README: setup instructions + seed demo data.

---

# 10) FIRST TASKS FOR CODEX (Start Now)

## PM Agent
- Create `docs/user_flows.md` with Owner/Customer/Barber flows.
- Create `docs/mvp_scope.md` with acceptance criteria per screen.

## Frontend Agent
- Scaffold React TS + Tailwind
- Implement AppShell + Header + BottomTabBar
- Build Customer Join Queue + Queue Status screens (mocked API)

## Backend Agent
- Setup Laravel + Sanctum + roles
- Create migrations for Shop/Branch/QueueTicket/Customer
- Implement Join Queue endpoint + Queue Status endpoint
- Implement Barber Start/Done endpoints with transaction

## QA Agent
- Write acceptance test checklist
- Create API collection

---

END OF SPEC
