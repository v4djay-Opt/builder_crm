# 20 — Decisions, assumptions and references

## Product decisions already agreed
14 core modules; 10 role presets; multi-project builder CRM; PWA mobile app (not native); channel partner portal; Meta direct lead sync including new campaigns/forms/Pages and five optional custom question fields with dynamic mapping; Google lead form and website integration; CSV/Excel; click-to-call/WhatsApp manual; SMTP email; notifications, rule automation; security priority. UI based on the two supplied screenshots, with navy sidebar, light background, pastel KPI cards and charts, plus inventory grid and Kanban. Demo seed progressively. No official WhatsApp API, cloud telephony/auto call recording, SMS gateway, AI calling, native apps or complete accounting ERP.

## Engineering defaults chosen for this pack (not user-approved commercial terms)
Laravel/PHP/MySQL 8 InnoDB/Blade/Livewire/Tailwind/Alpine, ApexCharts if license-compatible (Chart.js fallback), Vite asset build, Laravel database queue and Scheduler, multi-tenant isolation even for first single-builder deployment, India timezone/INR, five tenant-level configurable slots with form-wise mappings, payment ledger and manual approvals, online-first PWA, no real provider calls in demo. Provider adapters and optional Meta insights only where permission granted. No Google Ads spend sync from lead webhook. No CAPI or property portal API in standard release. No subscription/billing SaaS platform, native app, full accounting ERP, payment gateway or e-signature. Exact dependency versions chosen and validated at implementation. No explicit production SLA, compliance certification or guaranteed delivery timeline.

## Decisions required before production (do not block safe local implementation)
Client/company names/branding, project/user limits, exact booking and cancellation approval policy, commission basis and ownership window, payment plan/tax/document templates, refund process, retention/legal/privacy terms, hosting/domain and backup RPO/RTO, provider app ownership and review, SMTP sender/limits, support/AMC and commercials/source-code ownership. Default seed policies are illustrative and configurable, not legal/accounting recommendations. A genuine production blocker is not permission to fake the feature. Record decisions and client signoff.

## Provider implementation references
Check official current documentation before coding and before live go-live; endpoint versions, scopes and platform approvals can change. These links are starting points, not proof of live access.
- Meta Lead Ads retrieval: https://developers.facebook.com/docs/marketing-api/guides/lead-ads/retrieving/
- Meta Page lead webhooks: https://developers.facebook.com/docs/graph-api/webhooks/getting-started/webhooks-for-leadgen/
- Meta Graph webhooks: https://developers.facebook.com/docs/graph-api/webhooks/
- Meta permissions reference: https://developers.facebook.com/docs/permissions/
- Meta App Review: https://developers.facebook.com/docs/app-review/
- Google Ads lead form webhook implementation: https://developers.google.com/google-ads/webhook/docs/implementation
- Google Ads lead webhook testing: https://developers.google.com/google-ads/webhook/docs/testing
- Google Ads lead webhook FAQ: https://developers.google.com/google-ads/webhook/docs/faq
- WebKit Web Push Home Screen iOS/iPadOS: https://webkit.org/blog/13878/web-push-for-web-apps-on-ios-and-ipados/
- MDN Web Push: https://developer.mozilla.org/en-US/docs/Web/API/Push_API
- OWASP ASVS: https://owasp.org/www-project-application-security-verification-standard/
- Laravel documentation (select installed version): https://laravel.com/docs
- Livewire documentation: https://livewire.laravel.com/docs
- MySQL InnoDB locking reads: https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html
- MySQL documentation: https://dev.mysql.com/doc/
- ApexCharts license: https://apexcharts.com/license/
- Chart.js: https://www.chartjs.org/docs/latest/

## Visual references
`references/01-admin-dashboard.png` and `02-inventory-sales-pipeline.png` are the supplied design direction; `03-customer-details-concept.png` is a supplemental earlier UI concept. All reference numbers, properties and profiles are illustrative, not factual claims or data to copy. Build reusable components and real calculations from synthetic demo records.
