# 19 — Ordered implementation plan (Cursor execution)

Use phases as dependency gates, not time promises. Keep `IMPLEMENTATION_STATUS.md` continuously updated. At every phase complete implementation + migrations + tests + demo seed + UI review. If existing repo differs, preserve work and document adaptation. Use fixture adapters only for credentials-dependent flows. Do not create every route as empty placeholder and claim completion.

| Phase | Build | Required evidence before next phase |
|---|---|---|
| P0 Discovery | Read all docs/images; inspect repo, select/pin versions, create decision log, architecture and acceptance checklist | Existing files preserved, planned commands, dependency compatibility and scope mapped |
| P1 Foundation | App shell, DB migrations, auth/session, tenant/project RBAC, roles/users/team settings, theme components, error/empty/loading, audit and storage foundations | Fresh auth tests, role/tenant denial tests, main and isolation demo tenants, responsive login/shell screenshots |
| P2 Projects & inventory | Hierarchy/config/pricing, grid/list, hold/block/release transaction, project selector | Real grid, status/value reconciliation, concurrent hold tests, project seed |
| P3 Sales | Leads/contact/intake, five custom fields, assignment, pipeline, tasks, visits, search, lead source report | CRUD/assignment/dedupe/stage/visit tests, populated Kanban/leads, mobile task view |
| P4 Booking & customers | Quote/approval, unit allocation, customer/co-applicant/KYC, payment plan snapshot, cancellations | Booking concurrency/idempotency/permissions, seeded linked customers/bookings, customer detail UI |
| P5 Payments & docs | Ledger/allocations/reversal, demands/receipts, PDF, private file scan/versions, collection reports | Reconciled balances, actual demo PDF, upload scope tests, payment data seed |
| P6 Partner & post-sales | Partner portal, ownership/commission/payout, requests, engineer milestones, agreement/possession | Partner scope tests, post-sales blockers, role-specific dashboards and seed |
| P7 Integrations | Meta OAuth/Pages/forms/custom mapping/webhooks/backfill/retry, Google/website ingress, import/export, optional insights | Signed fixture round-trip, unknown form retained, new campaign no reconnect, 5 slots, provider permission failures, clear real credential blockers |
| P8 Communication & PWA | SMTP/template/outbox, click actions, in-app notifications/Web Push, rules and smart matching, manifest/SW, mobile UX | Fixture mail, no demo outbound, automation dedupe, install/offline cache/push behavior tests, mobile screenshots |
| P9 Dashboard & reporting polish | All KPIs live DB queries, role-specific dashboards, filters, charts, report export, accessibility and UI reference comparison | Metric verification, no static KPI, desktop/tablet/mobile screenshots, keyboard/accessibility tests |
| P10 Hardening and handover | Full test suite/build, fresh bootstrap twice, backup restore, threat review, docs and go-live checklist | Actual command results, unresolved issues and external production gates clearly recorded, no claim of real launch |

## Per-phase workflow
1. Implement schema/service/policy first, then API and UI. Add tests alongside. Use transaction and audit for every financial/inventory/high-risk mutation. 2. Run migration/test DB, seed phase records and verify. 3. Run PHP lint/Pint/static analysis and phase tests; fix failure and rerun. 4. Check real screen at desktop/mobile and capture evidence from running app if available. 5. Update progress and continue. If a missing dependency blocks an operation, document exact error, implement available parts, never invent success. Ask only before destructive/live operations or decisions truly outside agreed scope.

## Final deliverables checklist
Laravel application source with Composer/npm lockfiles, Artisan migrations and seeders; `.env.example`; Apache/XAMPP setup, optional Docker MySQL service, database queue worker and scheduler; setup/bootstrap/migration/seed/verify commands; role presets and onboarding; generated ERD/schema docs, OpenAPI route contract, user guide, integration setup guide, operational runbook; demo data summary and safe login setup; unit/integration/E2E and contract tests; actual screenshots; decisions and implementation status; go-live checklist with local versus live verification. Include exact failing/unrun tests, residual security issues and credential/approval blockers. No paid communication APIs or additional modules silently introduced.
