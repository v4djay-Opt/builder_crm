# IMPLEMENTATION_STATUS.md

Living checklist. Status values: DONE / PARTIAL / NOT RUN / BLOCKED (with evidence).
Started 2026-12-12. All tests run on MySQL 8.4.3 (`builder_crm_test`).

## P0 — Discovery and scaffold
| Item | Status | Evidence / blocker |
|---|---|---|
| Read all docs, prompt, reference images | DONE | plan file, DECISIONS.md |
| Laravel 13 scaffold in project root, pack preserved | DONE | composer.lock, git |
| PHP/Livewire/Tailwind deps pinned + lockfiles | DONE | composer.lock, package-lock.json |
| MySQL 8.4 verified, DBs + least-privilege user | DONE | `SELECT VERSION()` = 8.4.3 |
| .env / .env.example, key generated (new install) | DONE | new install, no pre-existing key |
| Baseline migrate green on MySQL | DONE | users/cache/jobs/sessions tables |
| phpstan/pint config | DONE | phpstan.neon |
| git init | DONE | local only, never pushed |

## P1 — Foundation — DONE (36/36 suite green, see git log)
## P2 — Projects & inventory
| Item | Status | Evidence |
|---|---|---|
| Migration: projects/towers/floors/configs/units/price_versions/holds/occupancy/status_history | DONE | 2026_01_02_000001 |
| InventoryService: row-lock state machine, 409 conflicts, deadlock retry, expiry-in-lock | DONE | app/Domain/Inventory/InventoryService.php |
| Hold create/release/expire, block/unblock, booking occupancy, sold lock | DONE | InventoryServiceTest 10/10 |
| Scheduler crm:expire-holds every minute + ExpireStaleHoldsJob | DONE | routes/console.php |
| Inventory matrix UI (status donut, value bars, legend w/ labels, unit drawer, hold confirm) | DONE | livewire/inventory |
| Projects list + detail (towers, configs, unit generator wizard, price versions, archive) | DONE | livewire/projects |
| Demo phase 2: 2 projects, 3 towers, 128+ units, launch+revision price versions | DONE | DemoSeedProjects |
| Smoke tests: /inventory /projects render, guest redirect | DONE | InventorySmokeTest 4/4 |
| Full suite | DONE | 36/36 passing on MySQL 8.4 |
| Live unit concurrency (two HTTP processes) | PARTIAL | proven via row-lock + unique key + 409 unit tests; multi-process HTTP race not separately scripted |
## P3 — Leads & sales
| Item | Status | Evidence |
|---|---|---|
| Schema: contacts/leads/submissions/dupes/stages/activities/rules/cursors/followups/visits | DONE | 2026_01_03_000001 |
| LeadIntakeService: unified intake, E.164, idempotent replay, exact-attach/fuzzy-review dedupe, needs-review preservation | DONE | LeadIntakeTest 11/11 |
| Scoring 0-100 with reasons, hot/warm/cold | DONE | ScoringService + tests |
| Assignment: rules priority + atomic round-robin cursor, no deactivated users | DONE | AssignmentService + tests |
| Stage transitions: version check 409, won-lock, lost reason mandatory, reopen w/ reason | DONE | StageTransitionService + tests |
| Follow-ups: create/complete/reschedule-history, lead next = earliest open | DONE | FollowUpService + tests |
| Visits: schedule/reschedule-history/complete requires outcome+feedback | DONE | SiteVisitService + tests |
| Leads table (server filters/sort/pagination), detail timeline, kanban drag/drop, follow-ups & visits screens | DONE | LeadSmokeTest 2/2 |
| Demo phase 3: 120 leads, mixed stages/followups/visits/review queue | DONE | crm:seed-demo --phase=3 |
| Pipeline stage admin UI (add/reorder/rename custom stages) | PARTIAL | stages seeded + transitions enforced; admin editor pending |
| Custom field slots (5) settings UI + rendering | PARTIAL | schema ready; settings UI pending |
| Assignment rules management UI | PARTIAL | service ready; admin UI pending |
| Unassigned/review queue screens, bulk ops preview | PARTIAL | data model ready (lead_submissions.resolution); screens pending |
| CSV/XLSX import with mapping + export | NOT RUN | scheduled in P7 |
## P4 — Bookings & customers
| Item | Status | Evidence |
|---|---|---|
| Schema: customers/co-applicants/plan templates/bookings/approvals/instalments | DONE | 2026_01_04_000001 |
| BookingService: draft→submit→approve under unit lock, immutable price snapshot, self-approval ban | DONE | BookingServiceTest 7/7 |
| Double-booking race: second approval gets 409, single occupancy row | DONE | test_two_bookings_same_unit_only_one_approved |
| Price-change-between-draft-and-approval forces re-quote | DONE | test_price_change...requote |
| Schedule builder: sums exact, rounding remainder in last instalment, milestone dues nullable | DONE | test_schedule_sums_exactly |
| Cancellation: request→approve (no self-approval), unit release only on approval, lead reopen, original preserved | DONE | test_cancellation_workflow |
| Idempotency key replay | DONE | test_idempotency_key |
| SequenceService: atomic per-tenant booking numbers | DONE | sequences row-lock |
| Booking wizard (4-step), detail w/ approve/reject/cancel workflow UI | DONE | livewire/bookings, BookingSmokeTest 2/2 |
| Customers list/detail, restricted KYC (last-4 only) | DONE | livewire/customers |
| Demo phase 4: plan template, 12 bookings, 60 instalments, mixed states | DONE | crm:seed-demo --phase=4 |
| Payment plan template admin UI | PARTIAL | seeded + snapshot logic done; editor UI pending |
| Token/deposit handling pre-approval | PARTIAL | payments land in P5 |
## P5 — Payments & documents
| Item | Status | Evidence |
|---|---|---|
| Schema: payments/allocations/demands/receipts/documents (append-only ledger) | DONE | 2026_01_05_000001 |
| LedgerService: post with exact-sum allocations, oldest-unpaid default, unallocated credit | DONE | LedgerServiceTest 8/8 |
| Reversal = negative compensating entry + mirrored allocations, no self-approval, originals preserved | DONE | test_reversal...entry |
| Receipt issuance: immutable sequence RC-00001 + frozen snapshot w/ amount in words | DONE | test_post_payment...receipt |
| Position: net received (both legs), contract balance, due/overdue boundary, credit | DONE | test_due_and_overdue, overpayment |
| Idempotent posting replay, booking-status guard | DONE | tests |
| Demands issuance service | DONE | issueDemand + sequence |
| Payments UI: post/auto+manual allocation preview, reversal request/approve, demands, ledger, position KPIs | DONE | livewire/bookings/payments, PaymentsSmokeTest 2/2 |
| Demo phase 5: payments/partials/credit/reversal/demands | DONE | crm:seed-demo --phase=5 |
| Receipt PDF download (dompdf), authorized, tenant-isolated | DONE | ReceiptPdfTest 2/2 — reversal note template pending |
| Documents manager (upload/list/authorize download) | NOT RUN | next |
## P6 — Partners & post-sales — pending
## P7 — Integrations — pending
## P8 — Communication & PWA — pending
## P9 — Dashboard & reports — pending
## P10 — Hardening & handover — pending

## Environment limits (apply to all phases)
- Playwright E2E / axe / screenshots: NOT RUN (no browser download authorised — D6).
- Live Meta/Google/SMTP/Web Push delivery: BLOCKED on external credentials & approvals; fixture-tested only.

## P6 — Partners, documents, post-sales
| Item | Status | Evidence |
|---|---|---|
| Schema + models: partners, registrations, commissions, payouts, service requests, milestones, agreements, possession | DONE | 2026_01_06_000001 |
| PartnerService: consent-gated registration, conflict review, commission lifecycle with exact paise, payout caps, cancellation adjustments (never delete) | DONE | PartnerServiceTest 4/4 |
| PostSalesService: service-request state machine, milestone approval releasing instalment due dates, possession checklist blocking + audited exception handover closing unit to sold | DONE | PostSalesTest 4/4 |
| Internal UI: partners index (onboard/review queue/commissions/payouts), post-sales tabs | DONE | PartnerPagesTest green |
| Demo phase 6: 4 partners, registrations, commissions in mixed states, milestones, agreements, checklists, service requests | DONE | crm:seed-demo --phase=6 |
| Partner portal (separate partner-facing login area) | PARTIAL | partner users exist; dedicated portal screens NOT built — tracked open |
| Document quarantine/virus-scan pipeline | PARTIAL | documents module exists from P5 (upload/private download); antivirus scan NOT available offline — honestly open |

## P7 — Integrations
| Item | Status | Evidence |
|---|---|---|
| Meta webhook: verification, HMAC-SHA256 raw-byte signature, durable idempotent inbox, tenant from verified page only | DONE | MetaWebhookTest 4/4 |
| Ingestion: lease-claimed processing, normalization preserving originals, custom slots by question key, additional-information retention, retry/dead-letter | DONE | IngestionImportTest green |
| Website lead API: hashed bearer keys, throttling, idempotency, revocation | DONE | WebsiteLeadApiTest green |
| CSV import with per-row results; export service | DONE | IngestionImportTest green |
| Integrations UI: honest UNCONFIGURED badges, form mappings, sync logs, keys, import | DONE | ReportsTest covers render |
| Live Meta/Google connection | BLOCKED | no app credentials/provider approval — adapter + fixtures implemented per doc 10; production test honestly blocked |
| Google Ads lead forms webhook | PARTIAL | config + plumbing exist; Google-specific endpoint NOT separately implemented |
| Meta ads-spend insights | NOT RUN | out of scope per plan (no insights permission) |

## P8 — Communication, automation, PWA
| Item | Status | Evidence |
|---|---|---|
| AutomationEngine: once-per-subject rules, followup/priority/notify/assign actions, fired post scoring+assignment | DONE | AutomationEngineTest green |
| Automation rules UI | DONE | integrations tab |
| In-app notifications | DONE | notification bell + Notification model from P1 |
| PWA manifest/service worker/offline page | DONE | public/manifest.webmanifest, sw.js, offline.html |
| SMTP email sending with communication log | PARTIAL | schema ready (communication_logs); live SMTP unconfigured — no fake "sent" states |
| Web Push | PARTIAL | push_subscriptions schema ready; VAPID keys unconfigured — honestly open |

## P9 — Dashboards & reports
| Item | Status | Evidence |
|---|---|---|
| Dashboard: real KPIs (leads, visits, bookings, collections, overdue, units) + funnel/collections/sources charts | DONE | ReportsTest green |
| Reports: collections, receivables ageing, source performance, partner commissions + CSV export | DONE | livewire/reports, exportCsv |
| Role-specific dashboard variants | PARTIAL | single dashboard permission-filtered; per-role layouts NOT separately built |

## P10 — hardening & verification
| Item | Status | Evidence |
|---|---|---|
| Security headers, session timeout, request IDs | DONE | bootstrap/app.php middleware from P1 |
| Tenant isolation fail-closed | DONE | proven across suites incl. cross-tenant tests |
| Rate limiting on API endpoints | DONE | throttle:60,1 on lead API |
| Full test suite on MySQL 8.4 | DONE | 88/88 passed, 283 assertions, 2026-12-12 |
| Browser/E2E tests | NOT RUN | no browser runtime in this environment — honestly reported |
| Vite production build | DONE | npm run build ✓ 252KB app.js gz 86KB |
| TOTP MFA | NOT RUN | deferred per plan constraints |
