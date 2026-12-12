# 01 — Product requirements (PRD)

## Objective
BuilderCRM centralizes leads to possession for builders and developers. The platform is web-first and installable as a PWA. It is designed for multiple projects, teams and organizations with isolated records. One deployment can initially serve one builder without creating a separate codebase. SaaS subscription/billing is not included in this CRM release.

## Core modules
| Module | Required functionality |
|---|---|
| 1 Dashboard | Project/date filters, leads, visit counts, bookings, booking value, receipts, outstanding dues, unit status, source breakdown, trend, upcoming follow-ups, recent bookings, collections, employee performance |
| 2 Leads | Manual/create/API/import, assignment, activity timeline, contact/source/project filters, duplicate review, lead scoring, five optional mapped fields, raw answers |
| 3 Follow-ups | Due/overdue/calendar/list, reminders, outcome, reschedule, history, manager escalation |
| 4 Sales pipeline | Configurable stages, Kanban, lost reasons, Hot/Warm/Cold, counts/values, permission-checked transitions |
| 5 Projects | Developer/project details, RERA reference, locations, configurations, tower/floor structure, floor plans, brochures, amenities, price versions |
| 6 Inventory | Unit grid + list, available/hold/blocked/booked/sold, unit details, temporary holds, price history, concurrency-safe reservations |
| 7 Site visits | Schedule, assign, reschedule, complete, cancel, feedback, conversion reports |
| 8 Bookings | Unit allocation, booking form, token receipt, approval/discount, cancellation, booking number, customer linkage |
| 9 Customers | Customer/co-applicant profile, KYC, bookings, communication and payment history |
| 10 Payments & collections | Instalment templates, demand letters, receipts, adjustments/refunds/overdue, payment ledger and collection reporting |
| 11 Channel partners | Registration/approval, broker portal, own leads, ownership rules, commissions, payout tracking |
| 12 Documents | Secure attachments, KYC, generated booking forms/allotment/demand/receipt documents, versions, access control |
| 13 Post-sales | Customer requests, agreement status, construction milestones, possession checklist, handover |
| 14 Reports | Lead source, conversion, project/team activity, inventory, booking values, collection/ageing, exports |

## Included cross-cutting functionality
- Meta Facebook/Instagram Instant Forms, Google Ads lead-form webhook, website submissions, CSV/XLSX imports; manual lead entry. Multi-page Meta onboarding, new forms discovery, per-form routing and five configurable custom answer slots.
- Click-to-Call and Click-to-WhatsApp (pre-filled messages, manual sending, manual activity outcomes); SMTP email with attachments, templates, scheduled/manual notifications; in-app notifications and standards-based Web Push.
- Rule-based assignment/reassignment, scoring, property matching, follow-up reminders, escalation and scheduled reports. No paid LLM required.
- PWA with Android/iOS supported browser install, all role-permitted workflows on responsive screens; online-first.
- Ten role presets (see RBAC); custom roles; tenant/project/team/owner scope; audit logs, backup/restore, export controls, private storage, company branding.

## Personas and success criteria
Admin can onboard projects/users/integrations without code; manager sees authorized team's workload and stale leads; sales staff can act on a lead from mobile; accounts can reconcile payment ledgers; partner only sees own referrals and commission data; engineer updates only assigned projects. A user must be able to demonstrate one end-to-end lead → assignment → follow-up → site visit → booking → payment → documents → possession flow. A new Meta campaign on a mapped form works without reconnecting. A new form must never silently drop leads. Demo values must match reports.

## Scope boundary
No official WhatsApp Business API, automatic sending or incoming message sync; no cloud telephony, auto call status/duration/recordings, SMS gateway, AI calling, native apps, online payment gateway, accounting ERP, inventory procurement, full construction ERP or external property portal API. Manual source label “Property Portal” is allowed. Meta spend insights are conditional on permissions, not guaranteed. CAPI/offline conversion feedback is deferred. SMTP delivery depends on existing provider and limits; send acceptance is not delivery/read proof. Commercial terms, hosting, number of projects/users, support/AMC, legal templates and source-code transfer must be agreed separately.
