# 07 — Projects, pricing and inventory

## Project hierarchy
Project → Tower/Block → Floor/Level → Unit. Also support plot/commercial projects by using configurable tower and level labels; no requirement for apartments only. Project fields code, name, slug, developer, status (Draft/Active/Completed/Archived), RERA registration as optional recorded value (not verified by system), launch/possession dates, address/city/coordinates optional, area, amenities, description, photos, brochure, floor plans, contact. Configurations reusable per project (2 BHK, 3 BHK, plot, office) with area/measurement labels. Admin can bulk create units from previewed spreadsheet or wizard (tower, floor range, unit pattern, config, area, base rate); show collisions and skip/reject; no silent overwrites. Archive projects only after review; historical bookings stay readable.

## Unit and price
Unit ID + unique code, tower/floor, configuration, carpet/super/built-up area separately, unit status, attributes, facing optional, price components. Price version has effective date, base amount or area × rate, PLC/parking/other charges, tax/discount treatment per approved configuration, source, actor, currency. Use Decimal for area/rate, paise for money; define rounding to paise and report totals. Quote price snapshot when booking request created; later price version must not mutate existing booking price. No automatic tax/legal determination; admin enters agreed components and accountant verifies. Show unit card area type clearly.

## State machine
- Available → Hold (authorized user + lead/customer reference + expiry, default 30 min configurable) → Available on release/expiry; Hold → Booked only on authorized approved booking. Available → Blocked (reason/permission) → Available. Available may book directly through transaction if policy permits.
- Booked → Sold only via authorized booking closing/handover business rule (define status separately from collection); Booked → Available only after cancellation workflow resolves active booking/hold; Sold reversal requires explicit approved exceptional process, not ordinary grid edit.
- Expired hold cannot block booking indefinitely; evaluate current time inside locking transaction, release expired record. Only one active hold and active booking per unit; unique constraints and lock. Return 409 with fresh status for conflicts; audit every status change.
- Never overwrite booked/sold unit pricing/ownership on bulk update. Preview affected count and require role/confirmation. All unit status KPIs are mutually exclusive and total units equals sum. Inventory value = current listed price by status; booked contractual value separately.

## UI
Match reference: project selector, KPI cards (inventory listing value, active leads, conversion, monthly approved bookings); project photo/summary, tower/floor/configuration filters, reset, colored unit cells (code, type, area, price, status); donut and value bars; accessible legend, list fallback, pagination for large inventories. Open unit drawer with price history, available actions, hold countdown, audit timeline. Never display another customer's PII to sales without permission. Global search links to allowed unit details. Add project/tower/floor/unit/price/import screens with consistent forms and empty states.

## Acceptance
Seed multiple towers/floors with real coherent grids. Concurrent requests for same unit: one succeeds, other 409. Expire/release, approval, booking cancel, sold state tests. Verify status counts and listing value totals, no cross-project mutation, archived history, price snapshot stable. No demo image uses real developer claims; use local neutral illustration/placeholder or licensed user-provided assets.
