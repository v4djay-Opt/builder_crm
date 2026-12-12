# 08 — Booking, customer and payment workflows

## Booking wizard
1. Choose scoped lead or existing customer; create customer if needed, avoid duplicate contact. Customer includes name, contact, address optional, co-applicants, restricted KYC metadata and docs.
2. Select eligible unit; validate available or own active hold. Snapshot price components, quote version, area, discount request/reason, agreed collectible amount. Calculate line items on server; never trust client total.
3. Choose versioned payment plan and allocate exact amount; show dates/milestones/amounts and rounding. Token details are optional pending collection unless business policy requires token before approval. If token recorded before approval, maintain explicit deposit/booking draft association and refund handling; do not post it twice.
4. Submit approval; required roles/discount thresholds configurable; no self-approval where separation configured. Revalidate availability, quote version, approvals under unit lock; issue unique booking number, transition unit, create customer/instalments and outbox atomically. Idempotency key handles double submit. Generate booking PDF as separate job with status.

States Draft → Pending Approval → Approved/Booked → Completed/Closed, or Rejected/Cancelled; Cancellation Requested → Approved cancellation → Cancelled. Rejection/expiry releases hold as policy. Cancellation includes reason, outstanding allocations, refund/adjustment approval, document history and unit release only after approved financial workflow. Do not delete original booking. Booking status distinct from unit sold/possession status; closing policy requires completed configured conditions. Lead won based on approved booking link; cancellation may reopen with reason.

## Payment plans
Template versions with milestones (percentage/fixed), due relative to booking or fixed date, trigger construction milestone if configured. Snapshot template at booking. Sum instalments equals agreed collectible amount; distribute rounding remainder to last appropriate installment. Update due schedule via approved versioned amendment, never silently mutate posted ledger or demand. Instalment status derived from due date, net allocation and demand state; due/overdue separate from future. Reports as of selected date.

## Ledger
Payment entry: booking, amount paise >0, method bank transfer/cheque/cash/other recorded, date, reference, remarks, evidence optional, actor. Manual recording, no gateway or bank reconciliation integration. Check uniqueness/idempotency (same reference warning/review; not all cash refs unique). Allocate to specified instalments or oldest unpaid default preview; support partial/multi-installment allocation; unallocated credit tracked explicitly. Total allocations cannot exceed net posted amount, no negative balances unless explicit credit policy. Receipt only on posted payment; immutable sequence number and snapshot. Reversal/refund = linked compensating ledger entry with reason, approval and corresponding adjustment/allocation reversal. Preserve original receipt, generate reversal note. No hard delete or silent edits. Reconcile transaction before commit with locked booking/instalments.

Definitions: Contract booking value = approved non-cancelled agreed value; amount received = net posted payments (less approved reversals/refunds); total demand = issued active demands; outstanding due = max(0, due or demanded collectible less allocated net receipts, define report basis); total contract balance = collectible minus net receipts; collection % = collected against demanded amount (if demand zero show N/A; avoid misleading denominator; separately show advance credit). Distinguish value from accounting revenue. No full ERP/GST filing.

## Documents and notifications
Booking form, allotment letter, demand letter, receipt, reversal note, agreement attachment. Configurable company header/logo, address, applicable tax fields, template/version, unique reference, unit/project/customer and amounts. Server generates PDF with correct Indian currency/date format and amount in words if approved template; draft watermark before approval; archive final version privately with hash. User must supply compliant legal/tax templates before production; default DEMO watermark and non-binding wording. Email manually or automatically per configured trigger; attachment permission and consent, delivery log.

## Customer detail UI
Contact, assigned executive, source, co-applicants, masked KYC status, booking/unit cards, payment KPIs, schedule table with receipt/demand actions, construction/possession timeline, follow-up/site visit/activity. Customers may have multiple bookings; selector. Accountant dashboard has dues/ageing and payment entry, not unrestricted KYC.

## Acceptance
Two simultaneous bookings same unit → one approved. Token does not duplicate, plan sums, partial payment and multiple allocations, reversal/credit, due/overdue logic at boundaries, cancellation with pending refund, immutable documents, no cross-project or tenant exposure, PDF download authorized, totals reconcile to ledger and dashboard. Use integer paise in every assertion.
