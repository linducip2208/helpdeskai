# 05 — Complete Feature Documentation

---

## 1. Advanced Ticket Management

### Description
Full lifecycle ticket system with CRUD, status workflow, priority management, agent assignment, custom fields, file attachments, and internal notes.

### Status Workflow
```
Open → In Progress → Waiting → Resolved → Closed
  ↓                                              ↑
  └──────────────────── (Reopen) ─────────────────┘
```

### Priority Levels
| Priority | Color | Typical SLA |
|----------|-------|-------------|
| Low | `#10b981` (green) | 24 hours |
| Medium | `#f59e0b` (amber) | 8 hours |
| High | `#f97316` (orange) | 2 hours |
| Urgent | `#ef4444` (red) | 15 minutes |

### Sources
Tickets can originate from: **Web** (form), **Email** (piping), **Chat** (conversion), **API**

### Features
- **UID system:** Auto-generated unique IDs (`TKT-A3B9X`) for reference
- **Custom fields:** JSON column for arbitrary metadata
- **Star/flag:** Mark important tickets for follow-up
- **Internal notes:** Agent-only replies (`is_internal = true`)
- **File attachments:** Upload files on ticket creation or replies
- **Bulk operations:** Assign, close, or delete multiple tickets
- **SLA tracking:** `sla_due_at` auto-calculated from SLA policies
- **Snooze / follow-up:** per-ticket `snoozed_until` deadline, surfaced by `tickets:snooze` (every 5 minutes) with assignee notification; customer replies auto-wake the ticket
- **Kanban board:** `/admin/tickets/kanban` grouped by status with drag-and-drop status changes
- **PDF ticket export:** `GET /admin/tickets/{ticket}/pdf` (DomPDF) with details, conversation, internal notes and attachment list
- **Approval workflow:** agents request approval on a ticket (refund/exception) → approvers (permission `tickets.approve`, cannot approve own request) approve/reject with note → internal note + notifications + audit log
- **Agent routing fields:** per-user `skills` (matched against ticket tags) and `max_open_tickets` capacity
- **Inline status/priority colors:** Computed via model accessors

### How to Use
1. Customer submits ticket via `/dashboard/tickets/create`
2. AI auto-classifies category, department, priority
3. Agent sees ticket in their queue, can assign, reply, add internal notes
4. Status flows through the pipeline until resolved/closed
5. All activity logged in `activity_logs`

---

## 2. AI-Powered Intelligence

### Description
AI co-pilot that assists agents throughout the ticket lifecycle. All AI features use the fully dynamic provider system — no hardcoded model or provider.

### Features

#### a) Auto-Classify (`feature_key: ticket.classify`)
On ticket creation, AI analyzes subject + body and suggests:
- Category (e.g., "Billing", "Technical")
- Department (e.g., "IT", "Finance")
- Priority (based on urgency keywords)

**Configuration:** Provider + model set in `ai_feature_configs` for `ticket.classify`.

#### b) Response Suggestion (`feature_key: ticket.suggest`)
When agent opens a ticket, AI generates a draft reply based on:
- Ticket body
- Conversation history
- Knowledge base articles (RAG)
- Canned responses

Agent can accept, edit, or ignore the suggestion.

#### c) Sentiment Analysis (`feature_key: ticket.sentiment`)
AI analyzes the emotional tone of each message:
- **Positive** — customer is satisfied
- **Neutral** — standard inquiry
- **Negative** — frustrated, urgent attention needed
- **Angry** — escalation risk

A visual indicator shows sentiment on the ticket view. Angry tickets are flagged for priority handling.

#### d) Translation & Reply Rewrite (`feature_key: ticket.translate`, `ticket.rewrite`)
- `POST /admin/tickets/{ticket}/ai-translate` — translate customer/agent text between Indonesian and English
- `POST /admin/tickets/{ticket}/ai-rewrite` — rewrite an agent reply in professional / friendly / concise / empathetic tone
- Both use the same provider registry, budgets, usage logging and graceful degradation as other AI features

#### e) Grounded KB Answers (RAG, `knowledge.answer`)
TF-IDF cosine retrieval over **published, public** articles, answer with citations, confidence score, low-confidence human-review escalation, and query feedback loop (`ai_queries`). Internal-only KB articles are excluded from retrieval.

#### f) QA Scoring (`qa`)
`QaService` scores agent replies (opt-in via `ai.qa_enabled`), results in `qa_scores` + QA dashboard.

#### g) Chat Auto-Reply (`chat.autoreply`)
`AutoReplyConversation` job replies to customer chat messages with an AI assistant message (`sender_type: ai`), triggered only when `chat.autoreply` has an enabled feature config.

#### h) AI Knowledge Search (`kb.search`)
`KnowledgeRagService::aiSearch()` expands the query into keywords via `kb.search`, then ranks published public articles with TF-IDF cosine retrieval; falls back to plain retrieval when AI is unavailable.

#### i) Predictive SLA (`ticket.predict`)
`PredictTicketSla` runs after ticket creation when the feature has an enabled config. The model returns `{"resolution_minutes":int,"confidence":0-1,"reason":"..."}`; stored on `tickets.ai_sla_prediction`. When confidence ≥ `ai.predict_confidence_threshold` (default 0.5), the ticket `sla_due_at` is set to `created_at + resolution_minutes`. Manual trigger: `POST /admin/tickets/{ticket}/ai-predict-sla`.

#### j) KB Gap Detection (`kb.gap`)
`php artisan kb:gaps` (weekly scheduled, Monday 03:30) analyzes recent resolved/closed ticket subjects and failed KB searches via `kb.gap`, storing gap suggestions in `kb_gap_suggestions`. Admin → KB Gaps (`/admin/kb-gaps`) lets staff create a draft KB article from a suggestion or dismiss it.

### Provider-Agnostic Registry
Providers (OpenAI-compatible, Anthropic, Gemini) and models are stored in DB, keys encrypted at rest, with priority failover, retries/timeouts, budgets (`ai_budgets`), usage/cost logging and privacy gating (`ai.enabled`, content-processing policy).

### Cost Tracking
Every AI call is logged in `ai_usage_logs` with:
- Tokens consumed (input + output)
- Estimated cost (based on user-defined pricing in `ai_provider_models`)
- Latency (ms)
- Success/failure

### How to Configure
1. Add an AI provider: `Admin → AI Providers → Add New`
2. Add models under that provider
3. Enable AI features: `Admin → AI Features` — pick provider + model per feature
4. Set options (temperature, max_tokens, system_prompt) per feature

---

## 3. Real-Time Live Chat (Reverb WebSocket)

### Description
WebSocket-powered live chat using Laravel Reverb. Customers can chat with support agents in real-time. Chats can be converted to tickets for follow-up.

### Architecture
```
Browser (Laravel Echo) ←→ Reverb Server ←→ Laravel App (Event Broadcasting)
```

### Features
- **Real-time messaging:** private Reverb channel `conversation.{id}` broadcasts new messages (`ConversationMessageSent`) and typing indicators (`ConversationTyping`); clients fall back gracefully when Reverb is not configured
- **Guest chat:** public `/chat` page creates a session-scoped guest customer + conversation (polling `/chat/messages`), staff reply from admin Conversations
- **File sharing:** authenticated chat participants can attach files (images, PDF, Office, txt/csv/zip, max 5 MB, private storage, auth-checked download)
- **Typing indicators:** input events POST to `/conversations/{id}/typing` or `/admin/conversations/{id}/typing` and broadcast to the private channel
- **Chat history:** persistent, ordered messages with system events (`type: system`) and AI replies (`sender_type: ai`)
- **Unread tracking:** `read_at` marked when the other party opens the conversation; unread counters shown in admin/user conversation lists
- **Chat → ticket conversion:** admin button `POST /admin/conversations/{id}/convert` creates a `source=chat` ticket with the full transcript and records `converted_ticket_id` (one-time)
- **AI auto-reply:** when `chat.autoreply` is configured and enabled, customer messages dispatch `AutoReplyConversation` which stores an AI reply (`sender_type: ai`)

> Note: guest chat uses polling; authenticated chat uses Reverb WebSocket when `VITE_REVERB_*` is configured (otherwise forms still work via standard POST/redirect).

### How to Start

**Server:**
```bash
php artisan reverb:start
```

**Environment (`.env`):**
```env
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=helpdeskai
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
```

**Client (JS):**
```js
import Echo from 'laravel-echo';
window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: window.location.hostname,
    wsPort: 8080,
});
```

### Routes
| Method | URL | Auth | Description |
|--------|-----|------|-------------|
| GET | `/conversations` | Yes | List conversations |
| GET | `/conversations/{id}` | Yes | Show conversation |
| POST | `/conversations` | Yes | Start new conversation |
| POST | `/conversations/{id}/message` | Yes | Send message |
| DELETE | `/admin/conversations/{id}` | Admin | Close conversation |

---

## 4. Knowledge Base Management

### Description
Self-service knowledge base with articles, FAQs, categories, voting, and search.

### Features
- **Articles:** Markdown rich-text rendering (safe: raw HTML stripped, unsafe links blocked) with review/publish workflow
- **AI-powered search:** `GET /knowledge-base/ai-search?q=...` uses `kb.search` to expand keywords then runs local TF-IDF retrieval (falls back to plain retrieval if AI unavailable); button on KB home page
- **Categories:** Hierarchical (unlimited nesting via `parent_id`)
- **FAQs:** Question/answer pairs per category
- **Voting:** Helpful / Not helpful counters on each article
- **Search:** Full-text search across articles
- **Featured articles:** Pinned to category top
- **View tracking:** `view_count` per article
- **Related articles:** Category-based suggestions
- **SEO:** Per-article meta title, description, keywords
- **Author tracking:** Who wrote/edited
- **Language:** per-article `language` (`en`/`id`) editable in admin
- **Visibility:** `public` (portal, API, RAG, pSEO) or `internal` (staff only) — internal articles never leak to public KB/API/RAG/sitemap

### How to Use

**Admin:**
1. Create categories: `Admin → Knowledge → Create Category`
2. Write articles: `Admin → Knowledge → Create Article`
3. Add FAQs: `Admin → Knowledge → Create FAQ`
4. Set status to `published` when ready

**Customer:**
1. Browse: `/knowledge-base`
2. Search: `/kb/search?q=keyword`
3. Vote: "Was this helpful? Yes / No"
4. Self-serve without creating ticket

### Public Routes
| Method | URL | Description |
|--------|-----|-------------|
| GET | `/knowledge-base` | Category listing |
| GET | `/knowledge-base/category/{slug}` | Articles in category |
| GET | `/knowledge-base/article/{slug}` | Full article |
| GET | `/kb/search` | Search articles |

---

## 5. Analytics & Reporting

### Description
Dashboard and reporting system to track support performance, agent productivity, and trends.

### Metrics Tracked
| Metric | Description |
|--------|-------------|
| Total Tickets | All-time count |
| Open Tickets | Currently open |
| Resolved Today | Closed in last 24h |
| Average Response Time | Time to first reply |
| Average Resolution Time | Time from open to closed |
| SLA Compliance % | Tickets resolved within SLA |
| Tickets by Department | Volume breakdown |
| Tickets by Priority | Urgent vs normal mix |
| Agent Performance | Per-agent response/resolution times |
| Customer Satisfaction | Based on sentiment + feedback |
| AI Usage | Tokens consumed, cost, calls |
| Ticket Sources | web vs email vs chat vs api |

### Chart Data
API endpoint `GET /admin/analytics/chart-data` returns JSON for:
- Ticket volume over time (daily/weekly/monthly)
- Resolution time trend
- Priority distribution pie
- Source distribution pie

### Export & Import
- **Export:** CSV/XLSX (chunked, authorized) for tickets, agents, SLA, AI usage, CSAT and QA reports
- **Import:** customers, tickets and KB articles with preview, column mapping, dry-run and import log
- **Reports:** operational, executive, customer and AI coverage with filters + date ranges (`ReportService`)
- **Daily digest:** `reports:digest` (daily 07:00) emails yesterday's KPIs (volume, backlog, SLA compliance, CSAT, AI usage) to active admins

---

## 6. User & Organization Management (RBAC)

### Description
Role-based access control using Spatie Laravel Permission with 3 core roles.

### Roles & Permissions

| Role | Access |
|------|--------|
| **Admin** | Full system access: all tickets, users, settings, AI config, analytics, activity logs |
| **Agent** | Tickets assigned to them, chat, knowledge base authoring, canned responses |
| **Customer** | Own tickets, conversations, knowledge base (read-only) |

### Features
- **Granular permissions:** Per-action control via Spatie
- **Department membership:** Agents belong to departments
- **Impersonation:** Admin can log in as any user
- **User profile:** Avatar, phone, timezone
- **Active/inactive toggle:** Disable accounts without deleting
- **Last active tracking:** `last_active_at` timestamp
- **API keys:** Per-user API tokens for REST access
- **Bulk email:** Admin → Users → Bulk Email (`GET/POST /admin/users/bulk-email`) queues `AdminBulkMail` to selected roles / all active users (chunked 100)

### Admin User Management
| Method | URL | Description |
|--------|-----|-------------|
| GET | `/admin/users` | List all users |
| GET/POST | `/admin/users/create` | Create user |
| GET/PUT | `/admin/users/{id}/edit` | Edit user (role, status) |
| DELETE | `/admin/users/{id}` | Delete user |
| POST | `/admin/users/{id}/impersonate` | Login as user |

---

## 7. Productivity & Automation

### a) Automation Rules

Event-driven pipeline: **Trigger → Conditions → Actions**

**Triggers (11):** `ticket_created`, `ticket_updated`, `ticket_replied`, `ticket_agent_replied`, `ticket_status_changed`, `ticket_priority_changed`, `ticket_assignment_changed`, `ticket_reopened`, `csat.submitted`, `sla.warning`, `sla.breached`

**Conditions:** status, priority, department, category, source, assignee, requester, tag, SLA breached (operators: equals, not_equals, in, contains, greater_than, less_than)

**Actions (14):**
- `set_priority` — change priority
- `set_status` — change status (via TicketService state machine)
- `set_category` — move to category
- `assign_agent` — assign to agent
- `assign_department` — move to department
- `add_internal_note` — append staff-only note
- `notify_assignee` — notify the assignee
- `notify_customer` — notify the customer
- `add_tag` / `remove_tag` — manage tags
- `send_email` — send email to customer/agent
- `call_webhook` — dispatch outbound webhook event
- `escalate` — escalate priority/department
- `trigger_ai` — run AI classification

Runs are logged in `automation_runs` (status, duration, error) with a recursion guard (`MAX_DEPTH = 2`).

**Admin URL:** `/admin/automation-rules`

### b) Assignment & Routing

Auto-assignment runs on new tickets via `TicketAssignmentService`, strategy chosen by setting `assignment.strategy`:

| Strategy | Behaviour |
|---|---|
| `manual` | No auto-assignment (default) |
| `round_robin` | Rotate across active agents |
| `least_load` | Pick active agent with fewest open tickets |
| `ai` | Department-load aware AI strategy |
| `skills` | Match ticket tags against agent `skills` (case-insensitive), respect `max_open_tickets` capacity, fall back to least-loaded available agent |

Agent skills and capacity are edited in **Admin → Users → Edit**.

### c) SLA Policies

Define service level agreements per department and priority.

| Field | Description |
|-------|-------------|
| Name | Policy name |
| Department | Which department |
| Priority | Low/Medium/High/Urgent |
| First Response Time | Minutes to first reply |
| Resolution Time | Minutes to resolve |

`sla_due_at` on tickets is calculated: `created_at + first_response_time`

**Admin URL:** `/admin/sla-policies`

### d) Canned Responses

Pre-written reply templates organized by category.

**Features:**
- Category grouping (same as ticket categories)
- Quick insert in ticket reply
- Slug-based identification
- Active/inactive toggle

**Admin URL:** `/admin/canned-responses`

### e) Email Templates

Customizable email notifications.

| Key | Trigger |
|-----|---------|
| `ticket.created` | New ticket |
| `ticket.replied` | New reply |
| `ticket.assigned` | Agent assigned |
| `ticket.resolved` | Ticket resolved |
| `welcome` | Registration |

**Admin URL:** `/admin/email-templates`

### f) Ticket Approvals

Manual approval gate inside a ticket (e.g. refund, exception, credit):

- `POST /admin/tickets/{ticket}/approvals` (`reason` required) creates a pending approval (`tickets.approve` controls decisions; requester cannot approve own request)
- `POST /admin/tickets/{ticket}/approvals/{approval}/decide` with `decision=approved|rejected` + optional `note`
- On decision: internal note is added to the ticket, requester and approvers are notified, activity log records `ticket_approval_*`
- A ticket can have only one pending approval request at a time; UI card on the ticket page

---

## 8. Email Piping

### Description
Customers can create and reply to tickets via email without logging into the web portal.

### How It Works
1. Email provider/script posts a normalized JSON payload to `POST /api/email/webhook` (or pipe it via CLI)
2. `EmailPipingService` logs to `email_logs`, resolves/creates the customer, dedupes by Message-ID, sanitizes HTML
3. New subject → creates ticket (`source=email`), routed to a department by recipient mailbox when mapped
4. Existing `[TKT-UID]` in subject → appends reply to that ticket (spoof protection: only participants/staff)
5. Bounce/spam/auto-reply loop protection; outbound replies are queued mail honoring settings

### Setup
```bash
# CLI pipe (JSON payload via --file or STDIN):
php artisan email:parse --file=inbound.json
```
```env
EMAIL_INBOUND_SECRET=change-me
# JSON map: recipient mailbox => department name or id
HELPDESK_INBOUND_MAILBOXES={"billing@example.com":"Billing","support@example.com":1}
```
```http
POST /api/email/webhook
X-Email-Webhook-Secret: change-me
Content-Type: application/json

{"from":"customer@example.com","to":"billing@example.com","subject":"Invoice","text":"..."}
```
> Limitation: inbound attachments are counted/logged but not yet stored as ticket attachments. Admin mailboxes map is configuration-driven (no UI editor yet).

### ChatOps (Slack / Microsoft Teams)
Set `SLACK_WEBHOOK_URL` and/or `TEAMS_WEBHOOK_URL` to mirror ticket events (created, assigned, status changed, replied) into team channels. Failures are logged and never block ticket operations.

### SMS channel (generic HTTP gateway)
Configure `SMS_GATEWAY_URL`, `SMS_GATEWAY_API_KEY`, `SMS_FROM`, `SMS_WEBHOOK_SECRET`:

- Inbound: `POST /webhooks/sms` with `X-SMS-Webhook-Secret`; payload `{from, text|body|message, name?, id?}` creates/threads tickets and stores the customer `phone`
- Outbound: queued `SendChannelMessage` sends agent replies via `POST SMS_GATEWAY_URL` (`{to, from, message}`, Bearer API key) when the customer has a phone and no WhatsApp/Telegram identity took precedence
- Admin → Channels shows status + test send + webhook URL

---

## 9. Multi-Language Support (i18n)

### Description
Bilingual UI: **English (source strings)** and **Indonesian** (`lang/id.json`, 570+ keys + `lang/id/*.php` framework strings).

### Supported Languages
`en` (English), `id` (Indonesian)

### Features
- Manual language switcher (`GET /locale/{locale}`, stored in session)
- `SetLocale` middleware applies the session locale (validated to `en`/`id`)
- English source strings are the fallback when no translation is present
- Translation files: `lang/id.json` + `lang/id/{auth,passwords,validation}.php`

### Configuration
```env
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
```

---

## 10. REST API (`/api` + versioned `/api/v1`)

### Description
REST API for integration with external systems: 24 `/api/v1` routes (mirrored on `/api`), auto-generated OpenAPI 3.0 spec in `public/openapi.json` (40 paths, regenerate with `php artisan openapi:generate`).

### Authentication
- Laravel Sanctum bearer token, or
- Scoped API key (SHA-256 hashed at rest, shown once at creation, per-method scopes enforced)
```http
Authorization: Bearer {token_or_api_key}
```

### Rate Limiting
60 requests per minute per token, configurable in `config/rate-limits.php`. Supports `Idempotency-Key` on write endpoints.

### Endpoint Categories
- **Tickets:** CRUD, status change, assignment, replies, internal notes
- **Knowledge Base:** Articles, categories, FAQs, search, voting
- **Chat:** Conversations, messages
- **AI:** Classify, suggest, sentiment
- **Users:** Profile, API keys
- **Analytics:** Summary, tickets by status
- **pSEO:** Best pages, comparisons, alternatives data

> **Full API reference:** See `docs/06-API.md`

---

## 11. Programmatic SEO

### Description
Built-in SEO landing pages that auto-generate from database content.

### URL Patterns
| Pattern | Page | Data Source |
|---------|------|-------------|
| `/best-helpdesk-software-{year}` | Top 10 ranking | `services` table |
| `/compare/{a}-vs-{b}` | Side-by-side comparison | `services` table |
| `/alternatives-to/{slug}` | Alternatives list | `services` table |

### SEO Components per Page
- Dynamic `<title>` and `<meta description>`
- JSON-LD structured data (ItemList, FAQPage)
- Open Graph tags
- Twitter Card tags
- Canonical URL
- 300+ words unique content
- Inline FAQ section

> **Full pSEO spec:** See `docs/08-PSEO.md`

---

## 12. Security Features

### Description
Comprehensive security measures across authentication, data protection, and attack prevention.

### Features
- **CSRF Protection:** All state-changing routes protected
- **XSS Prevention:** Blade auto-escaping + security headers middleware
- **SQL Injection:** Eloquent ORM parameterized queries
- **API Keys:** SHA-256 hashed at rest, shown once at creation, scoped per HTTP method
- **AI Provider Keys:** AES-256 encrypted via Laravel `Crypt`, excluded from serialization
- **Rate Limiting:** configurable per route (`config/rate-limits.php`), auth endpoints throttled
- **Audit Logging:** All admin actions logged in `activity_logs`
- **Password Hashing:** bcrypt
- **2FA:** TOTP + recovery codes (opt-in per user)
- **File Upload Security:** private storage, whitelist extensions/MIME, auth-checked downloads, SVG blocked
- **Session Security:** database driver, encrypted data, session management UI

> **Full security spec:** See `docs/09-SECURITY.md`

---

## 13. PWA & Mobile Support

### Description
Progressive Web App support for mobile-friendly access.

### Features
- Service worker registration (`public/sw.js`) with offline fallback (`public/offline.html`)
- Web app manifest at `public/manifest.json`, installable / "Add to Home Screen"
- Web push notifications (VAPID, queued delivery, per-event preferences, subscription management)
- Responsive Tabler CSS design (mobile-first, local Vite bundle from npm, no CDN)

## 14. Feedback Board (Community)

Public community board at `/feedback` (linked from the main nav):

- Any visitor can browse posts, filter by status (`open`, `planned`, `in_progress`, `done`, `declined`), and open a post
- Authenticated users can submit feedback (title + details) and toggle upvotes (unique per user, JSON or redirect response)
- Admin moderation at `/admin/feedback` (`permission:feedback.manage`): change status, pin/unpin, delete

## 15. Whitelabel / Branding

Admin → Settings → **Branding / Whitelabel** (plus General card for Site Name/Support Email) stores:

- `site_name` → brand name used in public home, login/register, navigation, admin sidebar, page titles and emails footer fallback (`brand_name()` helper)
- `brand_tagline`, `brand_logo_url` (optional logo image), `brand_primary_color` (validated `#rrggbb`, applied as `--tblr-primary` + theme-color; invalid values fall back to `#066fd1`), `brand_footer_text`, `site_description`, `support_email`
- Values apply immediately across public, admin and guest layouts without rebuilding assets.

## 16. Observability (Prometheus metrics)

`GET /metrics` (disabled unless `METRICS_TOKEN` is set; requires `Authorization: Bearer <token>` or `?token=`) returns Prometheus text format:

- `helpdesk_tickets_by_status{status="..."}`, `helpdesk_tickets_open`, `helpdesk_tickets_unassigned_open`
- `helpdesk_tickets_sla_breached`, `helpdesk_tickets_snoozed`, `helpdesk_ticket_approvals_pending`
- `helpdesk_feedback_posts`, `helpdesk_queue_pending`, `helpdesk_queue_failed`
- `helpdesk_ai_calls_today`, `helpdesk_ai_cost_today_usd`, `helpdesk_csat_avg`

`/health` and `/ready` stay unauthenticated for load balancers; see `docs/10-DEPLOYMENT.md`.

---

## Feature Enablement Matrix

| Feature | Requires | Default |
|---------|----------|---------|
| Ticket Management | None | Enabled |
| AI Classify | AI Provider + Model configured | Disabled |
| AI Suggest | AI Provider + Model configured | Disabled |
| AI Sentiment | AI Provider + Model configured | Disabled |
| Live Chat | Reverb server running | Enabled (requires Reverb) |
| Knowledge Base | None | Enabled |
| Email Piping | Mail server config + Artisan command | Requires setup |
| SLA Policies | SLA policy records created | No policies by default |
| Automation Rules | Automation rule records created | No rules by default |
| REST API | API key generated | Requires key |
| pSEO | Service records in DB | Enabled (needs data) |
| 2FA | User activation | Opt-in per user |
| PWA | Service worker built | Enabled |
| Web Push | VAPID keys (`php artisan webpush:vapid-keys`) | Requires keys |
| Channels (WhatsApp / Telegram) | Credentials in `config/services.php` | Requires setup |
| Import / Export | Permission granted | Requires permission |
| QA Scoring | Opt-in + AI provider | Disabled |
| Ticket Approvals | `tickets.approve` permission for reviewers | Enabled |
| Feedback Board | None (moderation needs `feedback.manage`) | Enabled |
| SMS Channel | `SMS_GATEWAY_*`, `SMS_WEBHOOK_SECRET` | Requires setup |
| Metrics endpoint | `METRICS_TOKEN` | Disabled without token |
| Guest chat / AI auto-reply | `/chat` public; `chat.autoreply` AI feature configured | Guest chat enabled |
| PDF export | DomPDF package | Enabled |
| Bulk email | `manage_users` permission | Enabled |
| Predictive SLA | `ticket.predict` AI feature enabled | Disabled |
| KB Gap Detection | `kb.gap` AI feature + weekly scheduler | Disabled until configured |
| Whitelabel branding | Settings → Branding | Enabled (defaults) |

---

## Configuration Dependencies

```env
# AI Features (user-configured, not hardcoded)
# No env vars needed — all provider config in DB

# Live Chat
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=helpdeskai
REVERB_APP_KEY=your-key
REVERB_APP_SECRET=your-secret

# Email
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=...
MAIL_PASSWORD=...

# Queue (for email, notifications)
QUEUE_CONNECTION=database

# i18n
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
```
