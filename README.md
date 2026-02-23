# Guntingje - Barber & Salon Operations Management System

A Laravel-based SaaS application for managing barber and salon operations, focusing on queue management, haircut passport tracking, and loyalty programs.

## Architecture Overview

### System Architecture (Docker)

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                              HOST MACHINE (WSL)                              │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                              │
│   ┌─────────────┐    ┌─────────────┐    ┌─────────────┐    ┌─────────────┐  │
│   │   NGINX     │    │   PHP-FPM   │    │  POSTGRES   │    │    REDIS    │  │
│   │   :8100     │───▶│   :9000     │───▶│   :5432     │    │   :6379     │  │
│   │             │    │             │    │             │    │             │  │
│   │  (Reverse   │    │  (Laravel   │    │ (Database)  │    │  (Cache/    │  │
│   │   Proxy)    │    │    App)     │    │             │    │   Session)  │  │
│   └─────────────┘    └─────────────┘    └─────────────┘    └─────────────┘  │
│         │                  │                  │                  │          │
│         │                  │                  │                  │          │
│         ▼                  ▼                  ▼                  ▼          │
│   ┌─────────────────────────────────────────────────────────────────────┐   │
│   │                     DOCKER NETWORK (guntingje_default)               │   │
│   └─────────────────────────────────────────────────────────────────────┘   │
│                                                                              │
│   ┌─────────────────────────────────────────────────────────────────────┐   │
│   │                         VOLUMES                                      │   │
│   │  • ./:/var/www/html (app code)                                      │   │
│   │  • pgdata (database persistence)                                     │   │
│   └─────────────────────────────────────────────────────────────────────┘   │
│                                                                              │
└─────────────────────────────────────────────────────────────────────────────┘

                                    │
                                    ▼
                           ┌─────────────────┐
                           │     BROWSER     │
                           │ localhost:8100  │
                           └─────────────────┘
```

### Request Flow

```
┌──────────┐     ┌──────────┐     ┌──────────┐     ┌──────────┐     ┌──────────┐
│  Browser │────▶│  Nginx   │────▶│ PHP-FPM  │────▶│  Laravel │────▶│ Response │
│          │     │  :8100   │     │  :9000   │     │   App    │     │          │
└──────────┘     └──────────┘     └──────────┘     └──────────┘     └──────────┘
                      │                                  │
                      │           FastCGI                │
                      │◀─────────────────────────────────┤
                      │                                  │
                      │                           ┌──────┴──────┐
                      │                           │             │
                      │                      ┌────▼────┐   ┌────▼────┐
                      │                      │ Postgres│   │  Redis  │
                      │                      │  :5432  │   │  :6379  │
                      │                      └─────────┘   └─────────┘
                      │                           │             │
                      │                           │  Database   │ Cache/Session
                      │                           └─────────────┘
```

### Application Architecture (Laravel)

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                              LARAVEL APPLICATION                             │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                              │
│  ┌─────────────────────────────────────────────────────────────────────┐    │
│  │                           ROUTES LAYER                               │    │
│  │  routes/web.php │ routes/api.php │ routes/auth.php                  │    │
│  └─────────────────────────────────────────────────────────────────────┘    │
│                                    │                                         │
│                                    ▼                                         │
│  ┌─────────────────────────────────────────────────────────────────────┐    │
│  │                         MIDDLEWARE LAYER                             │    │
│  │  Authentication │ CORS │ Rate Limiting │ Session                    │    │
│  └─────────────────────────────────────────────────────────────────────┘    │
│                                    │                                         │
│                                    ▼                                         │
│  ┌─────────────────────────────────────────────────────────────────────┐    │
│  │                        CONTROLLER LAYER                              │    │
│  │  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐               │    │
│  │  │     Auth     │  │    Profile   │  │    Queue     │  (planned)    │    │
│  │  │  Controller  │  │  Controller  │  │  Controller  │               │    │
│  │  └──────────────┘  └──────────────┘  └──────────────┘               │    │
│  └─────────────────────────────────────────────────────────────────────┘    │
│                                    │                                         │
│                                    ▼                                         │
│  ┌─────────────────────────────────────────────────────────────────────┐    │
│  │                         SERVICE LAYER (planned)                      │    │
│  │  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐               │    │
│  │  │    Queue     │  │   Haircut    │  │     OTP      │               │    │
│  │  │   Service    │  │   Service    │  │   Service    │               │    │
│  │  └──────────────┘  └──────────────┘  └──────────────┘               │    │
│  └─────────────────────────────────────────────────────────────────────┘    │
│                                    │                                         │
│                                    ▼                                         │
│  ┌─────────────────────────────────────────────────────────────────────┐    │
│  │                          MODEL LAYER                                 │    │
│  │  ┌──────┐ ┌──────┐ ┌────────┐ ┌────────┐ ┌────────┐ ┌─────────┐    │    │
│  │  │ User │ │ Shop │ │ Branch │ │ Barber │ │ Queue  │ │ Haircut │    │    │
│  │  │      │ │      │ │        │ │        │ │ Ticket │ │ Record  │    │    │
│  │  └──────┘ └──────┘ └────────┘ └────────┘ └────────┘ └─────────┘    │    │
│  └─────────────────────────────────────────────────────────────────────┘    │
│                                    │                                         │
│                                    ▼                                         │
│  ┌─────────────────────────────────────────────────────────────────────┐    │
│  │                         DATABASE LAYER                               │    │
│  │                         PostgreSQL / SQLite                          │    │
│  └─────────────────────────────────────────────────────────────────────┘    │
│                                                                              │
└─────────────────────────────────────────────────────────────────────────────┘
```

### Data Model (ERD)

```
┌─────────────────┐       ┌─────────────────┐       ┌─────────────────┐
│      SHOP       │       │     BRANCH      │       │      CHAIR      │
├─────────────────┤       ├─────────────────┤       ├─────────────────┤
│ id              │───┐   │ id              │───┐   │ id              │
│ owner_user_id   │   │   │ shop_id     ◀───┘   │   │ branch_id   ◀───┘
│ name            │   │   │ name            │   │   │ number          │
│ created_at      │   │   │ address         │   │   │ status          │
└─────────────────┘   │   │ chair_count     │   │   └─────────────────┘
                      │   │ hours_json      │   │
                      │   └─────────────────┘   │
                      │                         │
┌─────────────────┐   │   ┌─────────────────┐   │   ┌─────────────────┐
│      USER       │   │   │     BARBER      │   │   │   QUEUE_TICKET  │
├─────────────────┤   │   ├─────────────────┤   │   ├─────────────────┤
│ id              │───┼──▶│ id              │   │   │ id              │
│ name            │   │   │ shop_id     ◀───┘   └──▶│ branch_id       │
│ email           │   │   │ user_id         │       │ customer_id     │
│ password        │   │   │ display_name    │    ┌──│ barber_id       │
│ role            │   │   │ phone           │    │  │ status          │
└─────────────────┘   │   │ active          │    │  │ number          │
                      │   └─────────────────┘    │  │ started_at      │
                      │           ▲              │  │ completed_at    │
                      │           │              │  └─────────────────┘
                      │           └──────────────┘          │
                      │                                     │
┌─────────────────┐   │   ┌─────────────────┐              │
│    CUSTOMER     │   │   │    SERVICE      │              │
├─────────────────┤   │   ├─────────────────┤              │
│ id              │───┘   │ id              │              │
│ shop_id         │       │ shop_id         │              │
│ name            │       │ name            │              │
│ phone           │       │ duration_min    │              │
│ phone_verified  │       │ price_cents     │              │
└─────────────────┘       │ active          │              │
        │                 └─────────────────┘              │
        │                                                  │
        │                 ┌─────────────────┐              │
        │                 │  HAIRCUT_RECORD │              │
        │                 ├─────────────────┤              │
        └────────────────▶│ id              │◀─────────────┘
                          │ queue_ticket_id │
                          │ customer_id     │
                          │ barber_id       │
                          │ service_id      │
                          │ remarks         │
                          └─────────────────┘
                                  │
                                  ▼
                          ┌─────────────────┐
                          │  HAIRCUT_PHOTO  │
                          ├─────────────────┤
                          │ id              │
                          │ haircut_rec_id  │
                          │ kind (ENUM)     │
                          │ path            │
                          └─────────────────┘
```

### Queue State Machine

```
                              ┌─────────────┐
                              │   START     │
                              └──────┬──────┘
                                     │
                                     │ Customer joins queue
                                     ▼
                              ┌─────────────┐
                       ┌──────│   WAITING   │──────┐
                       │      └──────┬──────┘      │
                       │             │             │
                       │             │ Barber      │ Customer cancels
                       │             │ starts      │ or no-show
                       │             ▼             │
                       │      ┌─────────────┐      │
                       │      │ IN_PROGRESS │      │
                       │      └──────┬──────┘      │
                       │             │             │
                       │             │ Barber      │
                       │             │ done        │
                       │             ▼             │
                       │      ┌─────────────┐      │
                       │      │    DONE     │      │
                       │      └─────────────┘      │
                       │                           │
                       ▼                           ▼
                ┌─────────────┐            ┌─────────────┐
                │  CANCELLED  │            │   NO_SHOW   │
                └─────────────┘            └─────────────┘

                              TERMINAL STATES
```

### User Roles & Permissions

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                              USER ROLES                                      │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                              │
│  ┌─────────────────┐  ┌─────────────────┐  ┌─────────────────┐             │
│  │      OWNER      │  │     BARBER      │  │    CUSTOMER     │             │
│  ├─────────────────┤  ├─────────────────┤  ├─────────────────┤             │
│  │ • Create shop   │  │ • View my chair │  │ • Join queue    │             │
│  │ • Manage branch │  │ • Start cut     │  │ • View status   │             │
│  │ • Add barbers   │  │ • Done cut      │  │ • View passport │             │
│  │ • Add services  │  │ • Save haircut  │  │ • Soft OTP      │             │
│  │ • View dashboard│  │   record        │  │   verify        │             │
│  │ • Live queue    │  │ • Upload photos │  │                 │             │
│  └─────────────────┘  └─────────────────┘  └─────────────────┘             │
│                                                                              │
└─────────────────────────────────────────────────────────────────────────────┘
```

## Tech Stack

| Layer | Technology |
|-------|------------|
| Backend | Laravel 12, PHP 8.3 |
| Database | PostgreSQL 15 |
| Cache/Session | Redis |
| Frontend | Blade, Tailwind CSS, Alpine.js |
| Auth | Laravel Breeze (session-based) |
| Build | Vite |
| Web Server | Nginx |
| Containerization | Docker Compose |

## Project Progress

### Phase 1: Core Queue + Roles

| Task | Status | Notes |
|------|--------|-------|
| Laravel project scaffold | ✅ Done | Laravel 12 with Breeze |
| Authentication system | ✅ Done | Login, register, password reset, email verification |
| Profile management | ✅ Done | Edit/update/delete profile |
| QueueStatus enum | ✅ Done | WAITING, IN_PROGRESS, DONE, CANCELLED, NO_SHOW |
| Docker Compose setup | ✅ Done | PostgreSQL, Redis, Nginx |
| Documentation | ✅ Done | Specs in `/docs` folder |
| Shop model & migration | ❌ Pending | |
| Branch model & migration | ❌ Pending | |
| QueueTicket model & migration | ❌ Pending | |
| Customer model & migration | ❌ Pending | |
| Barber model & migration | ❌ Pending | |
| Service model & migration | ❌ Pending | |
| Sanctum API authentication | ❌ Pending | |
| Role-based access (Spatie) | ❌ Pending | Owner, Barber, Customer roles |

### Phase 2: Haircut Passport + Photos

| Task | Status |
|------|--------|
| HaircutRecord model | ❌ Pending |
| HaircutPhoto model | ❌ Pending |
| Photo upload | ❌ Pending |
| Customer passport timeline | ❌ Pending |

### Phase 3: Loyalty System

| Task | Status |
|------|--------|
| LoyaltyAccount model | ❌ Pending |
| Points increment on cut | ❌ Pending |
| Shop loyalty rules | ❌ Pending |

## Getting Started

### Prerequisites

- Docker & Docker Compose
- Git

### Quick Start (Docker)

```bash
# Clone the repository
git clone <repo-url>
cd guntingje

# Start all services
docker compose up -d

# Run migrations
docker compose exec app php artisan migrate

# Access the application
open http://localhost:8100
```

### Container Commands

```bash
# View logs
docker compose logs -f app

# Enter PHP container
docker compose exec app bash

# Run artisan commands
docker compose exec app php artisan <command>

# Run composer
docker compose exec app composer <command>

# Stop all containers
docker compose down
```

## Project Structure

```
guntingje/
├── app/
│   ├── Enums/              # Status enums (QueueStatus)
│   ├── Http/
│   │   ├── Controllers/    # Web & API controllers
│   │   └── Requests/       # Form request validation
│   ├── Models/             # Eloquent models
│   └── View/Components/    # Blade components
├── database/
│   ├── migrations/         # Database schema
│   └── seeders/            # Test data seeders
├── docker/
│   ├── nginx/              # Nginx configuration
│   └── entrypoint.sh       # Container startup script
├── docs/                   # Project documentation
│   ├── overall_spec.md
│   ├── data_model_notes.md
│   ├── user_flows.md
│   └── development_plan.md
├── resources/
│   ├── css/                # Tailwind CSS
│   ├── js/                 # Alpine.js
│   └── views/              # Blade templates
├── routes/
│   ├── web.php             # Web routes
│   ├── api.php             # API routes (planned)
│   └── auth.php            # Auth routes
├── Dockerfile              # PHP-FPM container
├── docker-compose.yml      # Development environment
└── .env                    # Environment configuration
```

## Core Business Rules

1. **Queue Progression**: Only barber "Done Cut" action advances the queue (NOT payment)
2. **Capacity**: Shop capacity is based on **chair count**, not barber count
3. **Phone Identity**: Customers can join queue without verification; OTP is "soft"
4. **Family Support**: One phone account can have multiple profiles
5. **Haircut Record**: 1 required photo + up to 3 optional photos per haircut
6. **Passport**: Tracked per profile; Loyalty tracked per account (phone)

## API Endpoints (Planned)

### Auth
- `POST /api/v1/auth/login`
- `POST /api/v1/auth/logout`
- `GET /api/v1/me`

### Owner
- `POST /api/v1/shops`
- `POST /api/v1/branches`
- `POST /api/v1/barbers`
- `POST /api/v1/services`
- `GET /api/v1/owner/dashboard`
- `GET /api/v1/branches/{id}/queue`

### Customer
- `POST /api/v1/customer/join-queue`
- `POST /api/v1/customer/send-otp`
- `POST /api/v1/customer/verify-otp`
- `GET /api/v1/customer/queue-status`
- `GET /api/v1/customer/passport`

### Barber
- `GET /api/v1/barber/my-chair`
- `POST /api/v1/barber/tickets/{id}/start`
- `POST /api/v1/barber/tickets/{id}/done`
- `POST /api/v1/barber/tickets/{id}/haircut-record`

## Documentation

- [Overall Specification](docs/overall_spec.md) - Complete system spec
- [Data Model Notes](docs/data_model_notes.md) - Entity relationships
- [User Flows](docs/user_flows.md) - End-to-end workflows
- [Development Plan](docs/development_plan.md) - Sprint organization

## License

This project is proprietary software.
