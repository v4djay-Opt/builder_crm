# DECISIONS.md — implementation decisions and deviations

Living log. Entries appended as work proceeds.

## D1 — Chart library: Chart.js (user decision)
ApexCharts is free only for organisations under US$2M annual revenue. Licence safety for
Optimax Studio and unknown end clients cannot be confirmed, so **Chart.js (MIT)** is used
with the same donut / dual-axis bar+line / horizontal bar visuals as the UI references.
This is the spec's documented fallback (docs/02, docs/20).

## D2 — Framework versions
- PHP 8.5.8 CLI (Kettle runtime), Laravel 13.46, Livewire 4.4, Tailwind CSS 4, Vite 8,
  Node 24. Livewire 4 bundles Alpine.js — Alpine is not installed separately.
- Guzzle pinned to ^7.10 because minishlink/web-push v9 requires guzzle ^7.9.2 and
  Laravel allows ^7.8.2|^8.0. Recorded because it constrains future guzzle upgrades.

## D3 — Database engine
127.0.0.1:3306 is **MySQL Community Server 8.4.3** (Kettle runtime), NOT XAMPP's MariaDB.
Verified with `SELECT VERSION()` = 8.4.3. Strict SQL mode on. Databases `builder_crm`
(dev), `builder_crm_test` (tests), `builder_crm_restore_check` (P10 restore rehearsal)
with a least-privilege user `builder_crm` scoped to exactly those three schemas.
Existing databases on the server are untouched.

## D4 — Web Push library
`minishlink/web-push` v9.0.4 (the spec's example). The alternative fork
`web-push-libs/web-push` v1.2 was attempted first but its upstream repo no longer exists.
Live push delivery cannot be verified locally (no HTTPS endpoint / real browser device);
marked unverified in GO_LIVE_CHECKLIST.

## D5 — Optional scope deferred (user decision)
- TOTP MFA: NOT implemented. Doc 15 says optional; do not claim MFA.
- Meta ads spend insights: NOT implemented. `campaign_spend_daily` schema exists; CPL
  always renders N/A. No fabricated spend data.

## D6 — No browser automation in this environment (user decision)
Playwright/Chromium not installed (disk constraint). E2E browser tests, axe accessibility
scans and the screenshots demanded by MASTER_CURSOR_PROMPT are recorded as NOT RUN.
UI correctness is verified through Livewire component tests, HTTP feature tests and
manual HTML inspection only. This is a known acceptance gap, not a silent one.

## D7 — Local serving
`php artisan serve --host=127.0.0.1 --port=8010` (8000/8080 occupied by other projects).
XAMPP Apache vhost documented in README but not applied — Apache config untouched.

## D8 — Multi-tenancy
Full tenant isolation (composite FKs, tenant scopes, fail-closed context) is implemented
even though the first deployment serves one builder, per docs/02/05.

## D9 — Upload "scanning"
No antivirus engine exists on this machine. Document quarantine performs MIME magic-byte,
extension, size and structural validation only, and the scan state is labelled
`checks_passed`, not antivirus-verified. ClamAV or equivalent must be wired before production.

## D10 — Dev DB rebuild during P1
The stock sessions migration used an integer user_id. Because only reproducible demo
data existed, `migrate:fresh` ran once on the dev DB `builder_crm` (2026-12-12) to apply
the corrected migration. From here on the dev DB receives forward migrations only;
`migrate:fresh` is confined to `builder_crm_test` / `builder_crm_restore_check`.
