# HelpDesk AI — Project Overview

## What is HelpDesk AI?

**HelpDesk AI** is a self-hosted **help desk & customer support platform** built on Laravel 13 with Blade views, Alpine.js, Tabler CSS (bundled locally via Vite from npm `@tabler/core`, no CDN), and optional Reverb WebSockets. It provides ticket management, AI-assisted workflows, live chat, knowledge base, analytics, email piping, automation rules, SLA management, REST API, and programmatic SEO — all in one monolith.

Key differentiators:
- **AI features classify, suggest, analyze sentiment** on every ticket — without hardcoding any AI provider
- **Real-time chat** via Laravel Reverb (WebSocket)
- **RBAC** with Spatie Laravel Permission
- **Programmatic SEO** built-in from day one (best pages, comparisons, alternatives)
- **Fully dynamic AI provider system** — zero hardcoded vendors, user adds their own keys

---

## Tech Stack

| Layer | Technology | Version |
|-------|-----------|---------|
| Backend Framework | Laravel | 13.x |
| PHP | PHP | 8.3+ |
| Database | MySQL / SQLite | 8.0+ / 3.x |
| Frontend | Blade views + Alpine.js | Blade / 3.x |
| CSS | Tabler CSS via npm `@tabler/core` (local Vite bundle, no CDN) | 1.6+ |
| Build Tool | Vite | 8.x |
| WebSocket Server | Laravel Reverb | 1.10+ |
| Auth + RBAC | Laravel Breeze + Spatie Permission | 2.4+ / 7.4+ |
| API Auth | Laravel Sanctum | 4.x |
| AI Features | Laravel HTTP client adapters (OpenAI-compatible, Anthropic, Gemini) |
| Charts | Chart.js via npm | 4.x |

---

## Quick Start

### Prerequisites

- PHP 8.3+
- Composer 2.x
- Node.js 20+
- MySQL 8.0+ (or SQLite for dev)
- Git

### Installation

```bash
# Clone the repository
git clone <repo-url> helpdeskai
cd helpdeskai

# Install dependencies
composer install
npm ci

# Environment setup
cp .env.example .env
php artisan key:generate

# Run migrations and local/testing demo seeders
php artisan migrate --seed

# Build frontend assets
npm run build

# Start development server
composer run dev
```

This starts 4 processes concurrently:
- `php artisan serve` — HTTP server (port 8000)
- `php artisan queue:listen` — Queue worker
- `php artisan pail` — Log tail
- `npm run dev` — Vite dev server

### Access

| URL | Description |
|-----|-------------|
| `http://localhost:8000` | Frontend landing page |
| `http://localhost:8000/login` | Login page |
| `http://localhost:8000/register` | Registration |
| `http://localhost:8000/admin` | Admin panel (admin only) |
| `http://localhost:8000/dashboard` | User dashboard |

### Local/testing demo credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@helpdesk.test` | `password` |
| Manager | `manager@helpdesk.test` | `password` |
| Agent | `agent@helpdesk.test` | `password` |
| Customer | `customer@helpdesk.test` | `password` |

> These intentionally weak credentials are created only outside production. Production seeding requires a unique `HELPDESK_ADMIN_PASSWORD` of at least 16 characters and does not create demo users or sample tickets. See [10-DEPLOYMENT.md](10-DEPLOYMENT.md#production-bootstrap-administrator).

---

## Project Structure

```
helpdeskai/
├── app/
│   ├── Enums/                # TicketStatus enum
│   ├── Http/
│   │   ├── Controllers/      # Web controllers (Admin/, Auth/)
│   │   ├── Middleware/        # CheckRole, ApiKeyAuth
│   │   └── Requests/         # Form requests
│   ├── Models/               # Eloquent domain models
│   └── Providers/            # Service providers
├── config/                   # 18 config files
├── database/
│   ├── factories/            # Model factories
│   ├── migrations/           # Database migrations
│   └── seeders/              # Database seeders
├── docs/                     # Documentation (you are here)
├── public/                   # Public web root
├── resources/
│   ├── css/                  # Tabler CSS (local @tabler/core import)
│   ├── js/                   # Alpine.js + Chart.js analytics entry
│   └── views/                # Blade templates
├── routes/
│   ├── web.php               # Web routes
│   ├── auth.php              # Auth routes (Breeze)
│   ├── channels.php          # WebSocket channel auth
│   └── console.php           # Artisan scheduler
├── storage/                  # Logs, uploads, cache
├── tests/                    # PHPUnit tests
├── .env.example              # Environment template
├── composer.json             # PHP dependencies
├── package.json              # Node dependencies (@tabler/core, alpinejs, chart.js)
└── vite.config.js              # builds resources/{css,js} to public/build
```

---

## Key Features at a Glance

- **Advanced Ticket Management** — CRUD, status lifecycle, priorities, assignments, custom fields, star/flag
- **AI-Powered Intelligence** — auto-classify tickets, suggest responses, sentiment analysis, predictive SLA
- **Real-Time Live Chat** — WebSocket-powered via Reverb, agent assignment, typing indicators
- **Knowledge Base** — articles, FAQs, categories with helpful/not helpful voting, search
- **Analytics & Reporting** — dashboard stats, charts, ticket volume, agent performance
- **User & Organization Management** — RBAC (admin/agent/customer), department assignment, impersonation
- **Productivity & Automation** — automation rules (event → condition → action), SLA policies, canned responses
- **Email Piping** — create/reply to tickets via email
- **Multi-Language** - bilingual English + Indonesian (570+ ID translation keys)
- **REST API** - `/api` + versioned `/api/v1` (41 OpenAPI paths, Sanctum or scoped API keys, idempotency, rate limiting)
- **Programmatic SEO** — `/best-helpdesk-software-{year}`, `/compare/{a}-vs-{b}`, `/alternatives-to/{slug}`
- **Security** - CSRF, XSS prevention, hashed API keys, encrypted AI provider keys, 2FA (TOTP), audit logging, rate limiting
- **PWA & Mobile** — PWA-ready with service worker

---

## Development Commands

```bash
# Start everything concurrently
composer run dev

# Run tests
composer run test
npm run test:e2e

# Run individual test
php artisan test --filter=YourTest

# Queue worker (dedicated)
php artisan queue:work

# Reverb WebSocket server (dedicated)
php artisan reverb:start

# Scheduler (cron: * * * * * php artisan schedule:run)
php artisan schedule:run

# Lint (PHP)
./vendor/bin/pint

# Build for production
npm run build
```

---

## Documentation Index

| File | Description |
|------|-------------|
| `00-README.md` | Project overview (this file) |
| `01-PRD.md` | Product Requirements Document |
| `02-ARCHITECTURE.md` | System Architecture |
| `03-ERD.md` | Entity Relationship Diagram |
| `04-DATABASE.md` | Detailed Database Schema |
| `05-FEATURES.md` | Complete Feature Documentation |
| `06-API.md` | REST API Documentation |
| `07-AI-PROVIDERS.md` | AI Provider System |
| `08-PSEO.md` | Programmatic SEO Strategy |
| `09-SECURITY.md` | Security Documentation |
| `10-DEPLOYMENT.md` | Deployment Guide |
| `11-DEVELOPMENT.md` | Development Guide |
| `12-CHANGELOG.md` | Version Changelog |
| `PROGRESS.md` | Build Progress Tracker |
| `15-RELEASE-READINESS.md` | Release gates and external verification checklist |

---

## License

This project is proprietary software. All rights reserved.
