# BuilderCRM — Cursor implementation pack

**Prepared for Optimax Studio | v2.0 — Laravel / MySQL | Specification, not an implemented app**

Build a polished, multi-project builder CRM with the finalized scope: 14 core modules, 10 role presets, channel partner portal, installable PWA, direct lead integrations, SMTP mail, manual communication and rules-based automation. The two supplied admin UI references are the visual authority; the customer concept is supplemental. All screenshot figures, people and property data are illustrative, not production records.

## Run in Cursor (single prompt)
1. Extract this ZIP. Copy the entire `BuilderCRM-Cursor-Pack` folder into an empty or existing project root (do not overwrite existing application files). Open that project in Cursor.
2. Open `MASTER_CURSOR_PROMPT.md`; copy its entire contents into Cursor Agent. Use the agent/auto-approval mode you control. Do not disable filesystem, secret, destructive-action or deployment safeguards.
3. The agent must read every document and reference before creating code, implement phases, seed demo records per phase, run real tests, fix failures, and produce evidence. If an external dependency is missing, continue in fixture mode and mark it blocked; no fake successful integration claims.
4. Expected local setup after implementation: verify PHP/Composer, MySQL 8 and Node/npm for asset compilation; copy `.env.example` only if `.env` is absent; configure local MySQL, install locked dependencies, generate application key only for a new install, migrate, seed demo, start Laravel web + queue worker + scheduler. Exact tested commands must be documented in the application README. XAMPP Apache may be used with a `public/` document root; confirm the actual DB is MySQL, not bundled MariaDB. Never expose secrets.
5. Only use demo mode locally/staging. Production needs real deployment configuration, credentials, provider approvals, privacy terms, initial admin setup, and verified backups.

## Mandatory stack
Laravel + MySQL 8 InnoDB + Blade/Livewire + Tailwind CSS + Alpine.js + ApexCharts (license-compatible; Chart.js fallback). Composer and npm lockfiles; Vite build only. No Node production service, paid Redis, or paid communication API required.

## Reading order
| File | Purpose |
|---|---|
| `MASTER_CURSOR_PROMPT.md` | Single execution instruction |
| `docs/01-PRD.md` | Product boundaries, business requirements |
| `docs/02-ARCHITECTURE.md` | Stack, repository, infrastructure, implementation conventions |
| `docs/03-UI-UX.md` | Visual tokens, dashboard, all screens, responsive UI |
| `docs/04-ROLES-PERMISSIONS.md` | Permissions and role visibility |
| `docs/05-DATABASE.md` | Data model, constraints, indexing, migrations |
| `docs/06-LEADS-SALES.md` | Leads, follow-ups, visits, pipeline |
| `docs/07-PROJECTS-INVENTORY.md` | Projects, towers, unit inventory |
| `docs/08-BOOKINGS-COLLECTIONS.md` | Booking, customers, payment plans, receipts |
| `docs/09-PARTNERS-DOCUMENTS-POSTSALES.md` | Partner and post-sales workflows |
| `docs/10-META-INTEGRATION.md` | Facebook/Instagram multi-page lead integration |
| `docs/11-OTHER-INTEGRATIONS.md` | Google Ads, website, import/export, analytics |
| `docs/12-COMMUNICATION-AUTOMATION.md` | SMTP, click actions, notification rules |
| `docs/13-PWA.md` | Installability and mobile workflows |
| `docs/14-API-CONTRACT.md` | HTTP routes, payload conventions |
| `docs/15-SECURITY.md` | Threat model, isolation, secure deployment |
| `docs/16-DEMO-SEED.md` | Deterministic synthetic data by milestone |
| `docs/17-TESTING-ACCEPTANCE.md` | Test matrix and launch gates |
| `docs/18-DEPLOYMENT-OPERATIONS.md` | Runbook, migrations, monitoring, backup |
| `docs/19-IMPLEMENTATION-PLAN.md` | Phase order and exit evidence |
| `docs/20-DECISIONS-REFERENCES.md` | Assumptions, open decisions, provider sources |
| `docs/21-LARAVEL-IMPLEMENTATION.md` | Laravel-specific implementation and validation checklist |

## Scope caution
This pack provides specifications, not source code, a deployed CRM, or verified production integration. Tech stack and operational defaults are proposed implementation decisions, not contractual promises. No official WhatsApp API, cloud telephony, automatic call recording, SMS gateway, AI calling, native app or complete accounting ERP. Provider-specific API requirements can change and must be validated before real onboarding.
