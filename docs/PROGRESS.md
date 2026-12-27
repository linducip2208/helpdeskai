# HelpDesk AI — Current Project Status

> Snapshot: **v1.5.2**, 2026-12-27. `VERSION`, `config/helpdesk.php`, README, and changelog are the release-version sources of truth.

## Verification snapshot

| Area | Current repository count / status |
|---|---:|
| Registered application routes | 422 |
| OpenAPI paths | 41 |
| Migration files | 71 |
| Eloquent models | 58 |
| Controllers | 99 |
| Services and adapters | 45 |
| Blade views | 189 |
| Seeders | 16 |
| AI provider presets | 24 |
| PHPUnit test files | 55 |
| PHPUnit tests / assertions | 237 / 929 (passed 2026-12-27) |
| Browser smoke scenarios | 3 (Playwright/Chromium) |

Latest verified checks:

```bash
php artisan test --compact                         # 237 tests, 929 assertions
vendor/bin/pint --test                             # passed
vendor/bin/phpstan analyse --no-progress --memory-limit=1G  # 0 errors
composer validate --strict && composer audit       # valid, no advisories
npm audit --audit-level=high                       # 0 vulnerabilities
npm run build                                      # passed; no large JS chunk warning
npm run test:e2e                                   # 3 passed
```

The local E2E suite uses an isolated, uniquely named SQLite database and removes only the file it created. Live checks that require external services are tracked separately in [15-RELEASE-READINESS.md](15-RELEASE-READINESS.md).

## Local development

```bash
composer install
copy .env.example .env
php artisan key:generate
npm ci
npm run build
php artisan migrate --seed
composer run dev
```

Local/testing-only demo accounts:

| Role | Email | Password |
|---|---|---|
| Admin | `admin@helpdesk.test` | `password` |
| Manager | `manager@helpdesk.test` | `password` |
| Agent | `agent@helpdesk.test` | `password` |
| Customer | `customer@helpdesk.test` | `password` |

Do not use these credentials in a production environment. Production seeding skips demo accounts and sample tickets, and requires a separately configured admin email plus a unique password of at least 16 characters. See [10-DEPLOYMENT.md](10-DEPLOYMENT.md#production-bootstrap-administrator).

## Stack

- **Backend:** Laravel 13 / PHP 8.3
- **Frontend:** Blade, Alpine.js, local Tabler assets, Manrope, Chart.js
- **Database:** MySQL 8 for production; SQLite supported for development/tests
- **Realtime:** Laravel Reverb (optional)
- **API:** Sanctum and scoped API keys; unversioned + `/api/v1`
- **AI:** OpenAI-compatible, Anthropic, and Gemini adapters; buyer-provided credentials
- **Distribution:** Proprietary commercial license, marketplace pairing, PowerShell release packager

## Release status and outstanding live checks

Repository-level tests, builds, dependency audits, and browser smoke tests can run in CI. Live marketplace activation/heartbeat, provider-specific channel sends, external load tests, MySQL restore drills, and an independent penetration test require credentials or an isolated deployment; their status is tracked in [15-RELEASE-READINESS.md](15-RELEASE-READINESS.md). They are not represented as passed here.

---

**Status:** Active — v1.5.2
**Changelog:** [12-CHANGELOG.md](12-CHANGELOG.md)
**Release gates:** [15-RELEASE-READINESS.md](15-RELEASE-READINESS.md)
