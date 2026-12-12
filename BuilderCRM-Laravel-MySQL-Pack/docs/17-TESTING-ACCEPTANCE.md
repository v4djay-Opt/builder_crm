# 17 — Testing and acceptance gates

Use PHPUnit or Pest for Laravel unit/feature/integration tests; real MySQL 8 InnoDB test DB (not SQLite for integrity/locking tests), independent connections/processes for races, Livewire component tests, HTTP/provider fixtures, Playwright Chromium desktop/mobile and axe accessibility checks. Use Laravel HTTP/Mail/Queue fakes only for external boundaries; exercise real database queue and scheduler separately. Prefer deterministic seed/time. Never hit real providers in CI. Separate manual live checklist with credentials/permissions. Each phase requires PHP lint/Pint/static analysis and asset build, applicable tests and UI screenshots. Final commands exact in app README; capture output and failure details. No tests skipped without reason; no weakening assertions to pass.

| ID | Scenario and pass criteria |
|---|---|
| AUTH-01 | Valid login, incorrect password rate-limited, reset token one use, logout revokes, session fixation/expiry prevented |
| RBAC-01 | All 10 roles see only allowed menus AND server endpoints; direct URL/API with unauthorized IDs fails |
| TEN-01 | Two tenants cannot see each other's records, counts/search/export/file/job/integration; composite FK rejects cross-tenant relation |
| LEAD-01 | Manual create, validation, list/filter, edit, note, assign, timeline; duplicate same project review, different project allowed |
| LEAD-02 | 5 configurable optional slots; rename/disable preserves old data; per-form mapping revisions, sixth raw answer retained |
| SALES-01 | Stage transition, lost reason, reopen, booked stage requires actual booking; keyboard Kanban |
| SALES-02 | Due/overdue tasks, reschedule, complete, reminders dedupe, visit scheduled/completed/no show, team permissions |
| INV-01 | Hierarchy, price version, matrix totals, filter and hold expiry; concurrent same unit hold/book one success, other conflict |
| BOOK-01 | Wizard server recalculation, approval, booking unique, discount permission, idempotency, cancellation and unit release |
| PAY-01 | Plan sum exact paise, partial and multi-allocation, duplicate receipt prevented, over-allocation rejected, approved reversal, reports reconcile |
| PART-01 | Partner registration conflict, own scope, attribution, commission approval/payout/cancellation adjustment |
| DOC-01 | Private upload/download, MIME rejection, quarantine, versions, generated PDF real bytes, cross-tenant denied |
| POST-01 | Milestone approval, request transitions, agreement and possession blockers, authorized handover |
| META-01 | Verify challenge/signature, durable ack, event replay once, worker retry/dead-letter, invalid signature rejected |
| META-02 | New campaign existing mapped form auto route, unknown new form persists unassigned, mapping preview/reprocess, multiple Pages, tenant ownership conflict |
| META-03 | New Page refresh/discovery/reconnect, token expiry/auth error, no fake live status, backfill idempotent, rate limit |
| OTHER-01 | Google key verified, test event excluded, duplicate once; website HMAC/time/replay, unauthorized project blocked |
| IMPORT-01 | CSV/XLSX preview, invalid rows, commit resume/dedupe, row-level scope, formula-safe export |
| COM-01 | Call/WhatsApp click only, manual outcomes, demo outbound blocked; SMTP queue/retry/unknown, template sanitize, authorized attachment |
| AUTO-01 | Atomic round-robin, stale reassign/cooldown, rule idempotency/loop guard, score explanations and smart match |
| PWA-01 | Manifest/icons, install instructions, offline shell no private cache, mobile navigation, denied push and safe notification click |
| REPORT-01 | Date/project/team filtering, unique lead counts, source sums, inventory sum, booking value vs receipts, CPL unavailable N/A |
| SEC-01 | IDOR/CSRF/XSS/injection, bad uploads, SSRF target, brute force, secret scan, dependencies, headers, logs redacted |
| OPS-01 | Fresh install, migrate, seed twice, build, worker lease/retry/restart, health, backup+restore test |
| UI-01 | Reference shell matches navy/pastels/spacing, no fake stats, desktop/tablet/mobile, keyboard, no overflow, empty/loading/error |

## Metric definitions (implement as tested shared queries)
Total leads distinct created opportunities in selected local date range; submissions separate. Source shares sum over same distinct leads; choose first-touch source for lead attribution, label. Site visits completed vs scheduled separate. Bookings approved in period; current active booked and sold units separate inventory snapshot; booking value approved non-cancelled contract values in report basis (not accounting revenue). Outstanding due and total balance distinct; payments net ledger in range or as-of labeled. Conversion cohort = unique eligible leads created within selected range that reach approved booking by cutoff ÷ cohort, N/A denominator zero; activity-period bookings/visits do not imply cohort conversion. Available count as-of current timestamp unless historical status snapshot supported. Dashboard date filter for snapshot widgets labels As of now (or actual historical calculation), not falsely date-filtered. Marketing spend and CPL only if real data/permissions. Use display rounding without changing exact underlying sums.

## Go-live gates
Local acceptance: all applicable tests passed, fresh bootstrap, no mock core workflows, real role permissions, screenshots and seed summary, no critical/high findings unresolved. Production-only: HTTPS/domain, DB/storage backup restore, real Meta/Google/website test with authorized account, SMTP send from confirmed sender and limits, actual supported PWA device install/push, legal/privacy/retention and document templates approved, monitoring and initial admin password/MFA setup as applicable. Mark each verified/not verified/blocked with evidence/date. Do not call fixture pass live integration pass. Obtain client acceptance of workflow/commercial scope separately.
