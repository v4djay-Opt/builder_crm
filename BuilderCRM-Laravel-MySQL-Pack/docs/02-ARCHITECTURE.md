# 02 — Laravel / MySQL architecture and repository

## Mandatory implementation stack
Laravel (supported stable release compatible with installed PHP; prefer PHP 8.3+ or newer supported version), MySQL 8.x InnoDB, Eloquent ORM, PHP strict typing, Blade + Livewire, Tailwind CSS, Alpine.js, Lucide icons and ApexCharts (verify commercial license eligibility; if paid license would be required, use Chart.js with equivalent visual design and record decision). Vite compiles local frontend assets; Node/npm is a development/build dependency only, not a production web server. Use Composer and npm lockfiles. Verify installed PHP extensions and framework/package support before scaffolding; pin supported versions. Do not switch to another backend/database or create a separate SPA. Do not silently substitute XAMPP's MariaDB for MySQL; inspect actual engine/version and use a dedicated MySQL 8 service if needed. MariaDB may be separately verified as optional compatibility, not assumed.

Use Laravel built-in authentication with server-side database sessions, password hashing (Argon2id where supported), middleware, policies, Form Requests, API Resources, Eloquent scoped repositories, transactions and events. Use Laravel database queue, cache locks and Scheduler with durable outbox; no mandatory Redis or paid middleware. Use Laravel Mail over existing SMTP, maintained PHP Web Push library (e.g. minishlink/web-push), a compatible local PDF generator (e.g. Dompdf), CSV streaming and compatible XLSX library (e.g. PhpSpreadsheet). Verify dependencies and licenses. Private files via Laravel Storage private disk; never public symlink for KYC or financial files. Use browser-native service worker and manifest; no native app.

## Suggested repository structure
```
app/
  Console/Commands/          # admin, demo seed/verify, reconcile, backup helpers
  Domain/{Leads,Inventory,Bookings,Payments,Partners,PostSales,Reporting}/
  Http/Controllers/{Api/V1,Webhooks,Auth}/
  Http/{Middleware,Requests,Resources}/
  Livewire/{Dashboard,Leads,Followups,Pipeline,Projects,Inventory,SiteVisits,Bookings,Customers,Payments,Partners,Documents,PostSales,Reports,Settings,Portal}/
  Models/  Policies/  Services/  Integrations/  Jobs/  Events/  Listeners/
  Notifications/  Mail/  Providers/
bootstrap/  config/
database/{migrations,factories,seeders}/
resources/{views,css,js}/
routes/{web.php,api.php,console.php}/
public/{index.php,manifest.webmanifest,sw.js,offline.html,icons}/
storage/app/private/
tests/{Unit,Feature,Integration,Fixtures,E2E}/
scripts/  docs/generated/
artisan  composer.json  composer.lock  package.json  package-lock.json
.env.example  README.md  IMPLEMENTATION_STATUS.md  DECISIONS.md  GO_LIVE_CHECKLIST.md
```

## Data flow / boundaries
Blade/Livewire or controller → authenticated membership context → policy → validated input/DTO → domain service → transaction/scoped Eloquent query → audit/outbox. Never rely on Livewire hidden properties, component visibility or client-selected tenant ID for authorization. Reauthorize every action, computed query and hydration-sensitive ID. Use scoped route model binding and tenant-aware repositories; always check project/team/owner restrictions. No direct models serialized to browser without explicit field allowlists. Livewire screens use server-side pagination, query-string filters and debounced search; ApexCharts/Chart.js consume aggregate JSON and provide accessible text fallback. Wire chart lifecycle updates without duplicate listeners or stale metrics. API routes use same services/policies; first-party browser uses same-origin session and CSRF, external integrations only purpose-scoped credentials. Public webhook derives tenant from verified connection, not request tenant ID. Use raw request bytes for signature verification; queue validated events only after durable commit. No fixture adapter in production.

## MySQL and queue contracts
- InnoDB, utf8mb4, strict SQL mode, UTC DATETIME(6), explicit INR integer paise BIGINT/decimal strings on API, DECIMAL for area/percentages; never PHP/JS floating-point for currency. UUID strings CHAR(36) with consistent collation; provider IDs strings, human sequences locked per tenant/project.
- MySQL has no PostgreSQL-style row-level security. Use tenant-aware query scopes, explicit policies, composite foreign keys and adversarial cross-tenant tests. Jobs, exports, downloads, reports and global search must use the same scope. No global-scope bypass except narrow audited infrastructure operations with explicit context.
- Use `DB::transaction` and `lockForUpdate()` on canonical unit/booking/ledger/cursor rows, stable lock order, bounded deadlock retries and DB unique constraints. Use current-occupancy table or generated nullable unique key for active reservations; see database spec. Never use process-local locks for booking integrity.
- Laravel database queue (`QUEUE_CONNECTION=database`), `jobs`, `failed_jobs`, `job_batches` migrations as needed; transactional outbox with unique event key, dispatcher, retries/backoff and recovery of abandoned claims. MySQL 8 SKIP LOCKED if required and tested; alternative atomic conditional claim. Set worker timeout < retry_after; use after-commit dispatch and idempotent consumers. Track heartbeat, oldest job, failures. Scheduler runs every minute, uses DB-backed overlap locks and single-server coordination where multiple instances. No long-running job in HTTP requests; no cron-only fake real-time behavior.
- Use Apache/XAMPP or `php artisan serve` locally, plus MySQL, separate queue worker and scheduler processes. Optional Docker MySQL service only if useful. Production PHP-FPM/Apache or Nginx, document root `public/`, TLS, supervised worker, cron, private storage. Supported shared hosting only after checking PHP/Composer/CLI, MySQL, document root, cron and queue capabilities; see deployment spec.
