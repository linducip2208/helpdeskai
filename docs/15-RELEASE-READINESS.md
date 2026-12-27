# Release Readiness — HelpDesk AI 1.5.2

> Snapshot: 2026-12-27. This document distinguishes repository checks from verification that requires a real provider, marketplace account, or deployment. A script or workflow existing is not evidence that an external integration passed.

## Implemented in the repository

- Production database seeding now requires a configured first-admin email and unique password (16+ characters). Production seeding skips demo accounts and sample tickets; dedicated demo seeders refuse to run in production.
- The admin ticket-create form now submits the customer and description fields expected by its controller; feature and browser tests cover the flow.
- Replaced the ApexCharts bundle with tree-shaken Chart.js (MIT) for the single interactive analytics chart. This avoids shipping a chart package whose current terms require an OEM license for redistribution in a third-party product and reduced the analytics chunk from about 947 kB to 181 kB (271 kB to 63 kB gzipped).
- CI runs PHPUnit, Pint, PHPStan, Composer/npm dependency audits, the production asset build, and Playwright/Chromium smoke tests.
- `scripts/New-ReleasePackage.ps1` produces a distribution ZIP without `.env`, dependency folders, runtime caches/logs, backups, user uploads, license lock files, site-specific IndexNow verification files, or arbitrary loose root notes.
- `.github/workflows/security-zap.yml` runs a passive ZAP baseline scan against an isolated, seeded test application and uploads the report.
- `tests/load/ticket-api.js` contains a staged API load profile that requires an exact staging-host allowlist; read-only mode ramps to 100 VUs and ticket-write mode requires explicit confirmation and is capped at 5 VUs.

## Repository checks

Run before preparing a release:

```bash
composer validate --strict
composer audit
vendor/bin/pint --test
php artisan test
vendor/bin/phpstan analyse --no-progress --memory-limit=1G
npm ci
npm audit --audit-level=high
npm run build
npm run test:e2e
```

The Playwright suite runs three Chromium scenarios against a separate SQLite database: `/health` version plus public landing/knowledge-base pages, admin login/analytics-chart/inbox, and admin-created ticket. It does not replace full manual acceptance testing.

Latest local verification on 2026-12-27: PHPUnit **237 tests / 929 assertions** passed; Playwright **3/3** passed; Pint clean; PHPStan reported 0 errors; Composer validation/audit passed with no advisories; npm audit reported 0 vulnerabilities; Vite build succeeded after the chart-library replacement.

## Operator verification still required

These are **pending** until someone runs them against the intended staging or production-like environment and records the result:

1. **Marketplace license pairing:** activate on a real staging domain using the vendor-issued key; verify signature validation, domain matching, status refresh, heartbeat, offline grace behavior, and revoked-license response. No marketplace credentials or staging domain were provided for this audit.
2. **Live channel delivery:** connect a dedicated test WhatsApp Cloud API number, Telegram bot, SMS gateway, and inbound/outbound email mailbox; verify both directions, signatures, threading, retry/failure handling, and logs. Unit tests use mocked HTTP and are not live-provider verification.
3. **Clean server install:** provision a disposable Ubuntu + MySQL 8 instance, follow [10-DEPLOYMENT.md](10-DEPLOYMENT.md), seed the production admin with a one-time unique password, activate the license, then exercise login, ticketing, queue worker, scheduler, Reverb, mail, and storage. The local workspace has no Docker/MySQL runtime, so this drill was not run here.
4. **ZAP review:** run the `ZAP baseline (local test app)` GitHub Actions workflow and review its downloadable artifact. The workflow is implemented but has not been run from this workspace; a passive baseline is not an independent penetration test.
5. **Staging load test:** use k6 only against an isolated staging copy with outbound email/chat disabled and a dedicated token. Ticket-write mode creates persistent test data; remove records with the `[k6:<RUN_ID>]` subject prefix after the run.
6. **Backup/restore drill:** run `php artisan db:backup --keep=14` against a disposable MySQL database, restore the dump into a second disposable database, restore a sample upload, and verify login/ticket/attachment reads. Never test restore over a live buyer database.
7. **Independent security review:** arrange a scoped OWASP review or penetration test and document findings/remediation before making an enterprise-security claim.
8. **Third-party license review:** keep [THIRD_PARTY_LICENSES.md](../THIRD_PARTY_LICENSES.md) aligned with the lockfiles and verify redistribution terms before each commercial package; stop distribution if a dependency introduces terms incompatible with the product.
9. **Sales demo:** deploy a separate demo tenant/domain with synthetic data, limited demo access, a tested pairing flow, screenshots, and a short product walkthrough. Do not publish a real buyer's data or credentials.

### Staging load-test commands

Start with read-only requests:

```bash
k6 run \
  -e TARGET_ENV=staging \
  -e BASE_URL=https://staging.example.test \
  -e STAGING_HOST=staging.example.test \
  -e API_KEY=YOUR_DEDICATED_STAGING_READ_KEY \
  tests/load/ticket-api.js
```

Ticket creation is opt-in, runs a low-volume profile capped at 5 VUs for two minutes, and writes persistent test tickets:

```bash
k6 run \
  -e TARGET_ENV=staging \
  -e BASE_URL=https://staging.example.test \
  -e STAGING_HOST=staging.example.test \
  -e API_KEY=YOUR_DEDICATED_STAGING_WRITE_KEY \
  -e WRITE_TICKETS=true \
  -e CONFIRM_STAGING_WRITES=YES \
  -e DEPARTMENT_ID=1 \
  -e RUN_ID=pre-release-2026-12 \
  tests/load/ticket-api.js
```

Use an isolated dataset and mail sink. If rate limiting is intended to be excluded from this capacity run, raise the staging-only `THROTTLE_API` limit temporarily; otherwise the profile will measure the configured throttle as well as application capacity. Capture k6's p95/error summary and server/queue/database metrics with the report. The profile is not a recorded performance result or an SLA guarantee.

## Separate roadmap, not a 1.5.2 release gate

External embedding/vector storage, a visual automation builder, SAML/LDAP/SCIM, native mobile applications, voice support, and multi-tenancy need separate product requirements and threat-model/design review. They are intentionally not being added as unscoped changes to this patch release.

---

**Release recommendation:** suitable for a controlled commercial launch after the operator checks above are either completed or clearly disclosed in the offer. Do not describe pending live checks as passed.
