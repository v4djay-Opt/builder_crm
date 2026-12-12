# 14 — Versioned API contract

Use `/api/v1` for authenticated application endpoints, separate `/api/webhooks` for verified public ingestion. Blade/Livewire actions call the same Laravel domain services, Form Request-equivalent validation and policies without bypassing authorization. Use API Resources, exception mapping and request-ID middleware; session/Sanctum stateful authentication for first-party requests, CSRF for browser mutations, narrow credential middleware for integrations. JSON responses: `{data,meta?,requestId}`; errors `{error:{code,message,fieldErrors?},requestId}`. Never return secrets or stack traces. HTTP 400 malformed, 401 unauthenticated, 403 forbidden, 404 absent/out-of-scope (avoid enumeration), 409 stale version/duplicate/state conflict, 422 validation, 429 limit, 503 unavailable. Validate every query and body using Laravel Form Requests/Validator; explicit DTO allowlists (no mass assignment). All IDs opaque UUID or provider strings, timestamps ISO UTC, currency amounts decimal-string integer paise, area decimal strings. Pagination `page,pageSize` bounded to 100 or stable cursor, explicit sort allowlist, project/team/date filters scoped server-side. Use optimistic version and idempotency key on critical mutations; same key + different body => 409. Audit request ID.

## Resource routes (implement and publish OpenAPI or generated typed contract)
| Method/path | Purpose |
|---|---|
| POST /auth/login, /auth/logout, /auth/forgot-password, /auth/reset-password | Rate-limited session actions, no user enumeration |
| GET /me; POST /me/switch-tenant | Authorized membership context, rotate session on switch |
| GET /dashboard; GET /search | Scoped aggregates, global search by permitted resource |
| GET/POST /leads; GET/PATCH /leads/:id | Scoped list, create, detail, edit allowlisted fields |
| POST /leads/:id/assign, /transition, /merge, /notes, /activities | Explicit domain actions; merge preview and reason |
| GET/POST /leads/import; POST /leads/import/:id/commit; GET /leads/import/:id | Upload, preview, idempotent async commit/status/errors |
| POST /leads/export; GET /exports/:id; GET /exports/:id/download | Scoped async export and authorized download |
| GET/POST /followups; PATCH /followups/:id; POST /followups/:id/complete, /reschedule, /cancel | Task workflow and history |
| GET /pipeline; GET/PATCH /settings/stages | Counts/cards, stage config/version preview |
| GET/POST /projects; GET/PATCH /projects/:id; POST /projects/:id/archive | Project metadata and lifecycle |
| GET/POST /projects/:id/towers, /configurations, /price-versions; GET/POST /towers/:id/floors | Hierarchy, price version |
| GET/POST /units; GET/PATCH /units/:id; POST /units/:id/hold, /release, /block, /unblock | Inventory query/CRUD/actions, expected version |
| GET/POST /visits; POST /visits/:id/schedule, /complete, /reschedule, /cancel, /no-show | Site visit state transitions |
| GET/POST /bookings; GET/PATCH /bookings/:id; POST /bookings/:id/submit, /approve, /reject, /cancel-request, /cancel-approve, /close | Booking state machine; server amounts |
| GET/POST /customers; GET/PATCH /customers/:id; GET/POST /customers/:id/coapplicants, /kyc | Restricted profile and KYC metadata |
| GET/POST /payment-plan-templates; GET /bookings/:id/instalments; POST /bookings/:id/plan-amendment | Plan versions and approval |
| GET/POST /payments; POST /payments/:id/reverse-request, /reverse-approve; GET /receipts/:id | Ledger, reversal, receipt |
| GET/POST /demands; POST /demands/:id/issue, /void | Demand generation and controlled void |
| GET/POST /partners; PATCH /partners/:id; GET/POST /partners/:id/registrations | Partner admin, referrals |
| GET/POST /commissions; POST /commissions/:id/approve, /payout | Approval and payout ledger |
| GET /partner/me, /partner/leads, /partner/commissions, /partner/payouts; POST /partner/leads | Own partner portal only |
| GET/POST /documents; POST /documents/:id/versions; GET /documents/:id/download; POST /documents/:id/archive | Private attachments, versioning, generation status |
| GET/POST /customer-requests; POST /customer-requests/:id/transition | Post-sales tickets |
| GET/POST /construction-milestones; POST /construction-milestones/:id/update, /approve | Project progress |
| GET/POST /agreements; GET/PATCH /possession/:bookingId; POST /possession/:bookingId/handover | Agreement/checklist/handover |
| GET /reports/:kind; POST /reports/:kind/export | Authorized report types with typed metrics and filters |
| GET/POST /users, /roles, /teams; PATCH /users/:id, /roles/:id, /teams/:id | Tenant identity and access configuration |
| GET/PATCH /settings/company, /settings/custom-fields, /settings/assignment, /settings/scoring, /settings/automation | Versioned configurations |
| GET /settings/integrations/meta; POST /meta/oauth/start; GET /meta/oauth/callback; POST /meta/pages/refresh, /meta/pages/connect, /meta/pages/:id/disconnect | OAuth and Page lifecycle, route prefixes consistently under integration namespace |
| GET /meta/pages/:id/forms; POST /meta/pages/:id/forms/refresh; GET/PUT /meta/forms/:id/mapping; POST /meta/forms/:id/reprocess-preview, /reprocess | Mapping versions and unassigned lead routing |
| GET /meta/events; POST /meta/events/:id/retry; POST /meta/backfill | Sync diagnostics and controlled retry |
| GET/POST /integrations/google, /integrations/website; POST /integrations/:id/rotate-key, /disconnect | Secret shown once, redact read |
| GET/PUT /settings/smtp; POST /settings/smtp/test; GET/POST /templates; POST /email/send, /email/schedule; GET /email/jobs | SMTP config and jobs |
| GET /notifications; POST /notifications/:id/read, /notifications/read-all; POST/DELETE /push/subscriptions | Device subscriptions and in-app state |
| GET /audit; GET /health/live; GET /health/ready | Audit scoped; health redacted and no sensitive infrastructure metadata |

Paths in table may be nested under one consistent domain prefix; document final resolved paths and generated OpenAPI schema and documented response contracts. Never expose internal worker admin to public. For direct browser mutations verify CSRF token or origin under strict same-site policy, plus auth; webhook routes use own signatures/keys.

## Examples
Lead create body `{name:"Demo Contact",mobile:"<valid phone>",projectId:"uuid",source:"MANUAL",customValues:[{slotId:"uuid",value:"2 BHK"}]}`; response includes permitted normalized lead + `version`. Hold body `{leadId:"uuid",minutes:30,expectedVersion:4}`; server clamps expiry. Booking submit `{unitId,leadId,quoteVersion,paymentPlanTemplateId,discountRequest?,expectedVersion}`; server calculates totals, not accepts arbitrary client final price. Payment post `{bookingId,amountPaise:"50000000",method:"BANK_TRANSFER",receivedAt,reference,allocations:[{instalmentId,amountPaise:"50000000"}]}` plus idempotency key. Custom mapping PUT `{expectedVersion,projectId,teamId?,mappings:[{sourceKey:"budget_range",targetType:"CUSTOM_SLOT",targetId:"stable-slot-id"}]}`; preview unmatched and validation.

## Public ingress
GET/POST `/api/webhooks/meta` verified challenge/raw signature, POST `/api/webhooks/google/:connectionId` verifies Google key, POST `/api/webhooks/website/:connectionId` verifies HMAC timestamp. Do not expose tenant selection. Ack only after durable event/submission; duplicate verified event returns accepted safely. Bounded body and rate limit. Never return lead details. Contract fixtures, malformed/invalid tests and docs 10/11 are mandatory.
