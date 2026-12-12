# 03 — UI / UX specification

## Visual authority
Inspect `references/01-admin-dashboard.png` (1672×941): full-height navy sidebar, compact top bar with project selector, global search, quick-add, bell and admin menu; six pastel KPI tiles; three analytical cards across; follow-ups, bookings and payment summary below. `02-inventory-sales-pipeline.png` (1672×941): same shell, four KPI cards, selected project details, colored unit grid, inventory status/value and bottom horizontal Kanban. `03-customer-details-concept.png` is supplemental. Use fictional labels/data; screenshot figures are style references, not metric definitions. No marketing illustrations or generic gradients. Choose a consistent active sidebar style (muted blue with gold accent) across screens rather than mixing screenshot variants.

## Design tokens
| Token | Value / behavior |
|---|---|
| Sidebar | #0C1B34; active #2E4775; gold accent #E8BB63; 240px desktop, collapsed 72px |
| Canvas / surface | #F4F6FB / #FFFFFF |
| Text / muted / border | #101C30 / #62718A / #E2E8F0 |
| Primary / focus | #2359C4 / visible blue ring, 2px offset |
| Pastel blue/mint/amber/violet/pink/green | #EAF2FF / #E4F9F0 / #FFF4E4 / #F0EBFF / #FDEAF2 / #E8F8E9 |
| Status | Available green; hold amber; blocked gray; booked blue; sold red/rose; label + icon, not color alone |
| Type | Inter or system sans; 28px page title, 17px card title, 13–14px body, 12px metadata; no microscopic text |
| Grid / surfaces | 8px rhythm, 16–24px section gaps, 12px card radius, thin borders, restrained shadows |

## Shell
Desktop ≥1280: fixed sidebar + sticky top bar, scrollable main; at 1024–1279 collapse sidebar as needed. Mobile below 768: drawer navigation, project selector, search dialog, bottom navigation (Home, Leads, Tasks, More) for sales; fixed action buttons only when useful; no page-wide horizontal overflow. Inventory/table horizontal scroll in its own labeled region; stacked card alternatives. User menu: Profile, switch authorized company, Logout. Quick-add shows allowed actions only. Global search groups matching leads/customers/projects/units/bookings; scope enforced server-side. Keyboard shortcut Ctrl/Cmd+K, focus trap for modals, Escape close. No nested dialogs unless needed. Filter and date controls update data, not static UI.

## Screens and interaction states
| Screen | Layout and primary actions |
|---|---|
| Dashboard | Six KPI cards: leads, site visits, bookings, booking value (not revenue), outstanding due, available units; lead source donut, lead/booking trend chart with separate axes or clear scale, inventory status; follow-up list, recent bookings, collection donut. Drilldown from card/legend; project/date selection. Role-specific widgets. |
| Leads | KPI strip (new, assigned, due, qualified), filters/search, table with select, source, project, owner, stage, next follow-up; Add/import/export, allowed bulk assignment; saved filters optional; detail drawer/page with contact, five enabled custom fields, raw form answers, notes, visits, activity timeline and call/WA/email actions. |
| Follow-ups | Today/upcoming/overdue/completed tabs; calendar and list; complete with outcome and next date; reschedule/cancel dialog. |
| Pipeline | Horizontally scrollable Kanban, stage counts and values, drag/drop plus accessible move menu, lost reason modal, permission error restores previous state. |
| Projects | Cards/list with photos or fallback, progress, status, configurations, tower/floor hierarchy, price versions and files; Add/Edit/archive. |
| Inventory | Project selector, 4 KPI cards, project summary, tower/floor/configuration/status filters, unit matrix with unit/size/price/status, status donut and value bars; unit details and authorized hold/block/release/book actions; expandable full pipeline section or link. |
| Site Visits | Calendar and list, schedule form, assigned executive, project, status and visit feedback; no fake location tracking. |
| Bookings | Filterable booking table, wizard (lead/customer → unit → price/approval → payment plan → confirm), details, print/download, cancel approval. |
| Customers | Customer detail follows supplemental concept: profile, co-applicant, KYC, booked unit, payment summary, schedule table, next actions and activity timeline. |
| Payments | Due/overdue/received totals, ageing filter, ledger table, receipt/demand actions, record payment and allocation, reversal approvals. |
| Channel Partners | Partner list/status/commission table; onboarding; separate portal with own leads, registration, attributed bookings, commission and payout status. |
| Documents | Search by permitted project/booking/customer/type; upload progress, scan/status, download, versions, template settings; access errors. |
| Post-Sales | Requests list, construction milestone timeline, agreement state, possession checklist; status and approvals. |
| Reports | Filters, metric cards, charts plus tables, authorized exports with range; source and team conversion drilldowns. |
| Users/Roles | Invite/deactivate, memberships, project/team assignments, permission matrix, explicit high-risk permissions. |
| Settings | Company branding, stages, custom fields 1–5, assignment/scoring rules, SMTP templates, notifications, Meta/Google/website connections, audit. |
| Auth | Clean branded login, password reset, safe error messages, session-expired flow; no sign-up into arbitrary company. |

## Meta settings UI detail
Connection status card; Connect/Reconnect/Refresh Pages; connected page table with Page ID, subscription status, last event, last successful sync, error badge, Disconnect. Form list with Page, form ID/name, mapped project/team, status, updated time; Refresh Forms, mapping dialog showing source question identifiers and sample values (masked), system field/custom slots/ignore mapping. Unmapped inbox, retry/dead-letter log, test event button; never display access token. Custom field settings 5 slots with label/type/enabled, validation and stable ID. Show mapping validation, duplicates and schema changes.

## UX release checks
Desktop 1440×900 and 1672×941, tablet 768×1024, mobile 390×844. All screens real data, skeleton/empty/error/retry, network status, confirm high-impact actions, inline validation, toast with accessible announcements, visible focus, meaningful labels, WCAG 2.2 AA target. Charts need legends + accessible summaries/tables. Test reduced motion; no GSAP required for a CRM. Provide screenshots after actual implementation, not mockups labeled as working.
