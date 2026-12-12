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
## P4 — Bookings & customers — pending
## P5 — Payments & documents — pending
## P6 — Partners & post-sales — pending
## P7 — Integrations — pending
## P8 — Communication & PWA — pending
## P9 — Dashboard & reports — pending
## P10 — Hardening & handover — pending

## Environment limits (apply to all phases)
- Playwright E2E / axe / screenshots: NOT RUN (no browser download authorised — D6).
- Live Meta/Google/SMTP/Web Push delivery: BLOCKED on external credentials & approvals; fixture-tested only.
