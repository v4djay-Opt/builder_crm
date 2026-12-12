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

## P1 — Foundation — IN PROGRESS
## P2 — Projects & inventory — pending
## P3 — Leads & sales — pending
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
