# 04 — RBAC and scopes

Role presets are configurable, deny by default. "Super Admin" in tenant UI means company-wide admin; platform operator (if needed later) is separate and has no default business data access. Membership is user+tenant. User can switch tenant only if active member. Sales Head sees assigned/authorized projects; manager sees assigned teams; executives see own/assigned leads and permitted projects. Add permissions per resource/action, scope (tenant/project/team/own). `can(ctx, action, resource)` must run server-side before list, count, record read/write, export, upload and download. Frontend hide is not a security boundary.

| Role | Default scope | Permitted work |
|---|---|---|
| Super Admin | Tenant | Company/users, project/financial/lead data, policy, integrations, audit, approvals, branding |
| Sales Head | Authorized projects | Sales pipeline, team assignment, targets, lead/booking review, approved exports where granted |
| Sales Manager | Assigned teams/projects | Assign leads, review follow-ups, visits, team booking requests; no financial posting by default |
| Pre-Sales Executive | Own leads/project | Lead qualification, notes, calls, follow-ups and visit requests |
| Sales Executive | Own leads/project | Lead activity, visits, unit availability, booking request (not final discount/payment approval) |
| Marketing Manager | Authorized projects | Source/campaign analytics, connection setup only with explicit integration permission, form mapping, limited lead data |
| Accountant | Authorized projects | Payment plans, ledger, demands, receipts, collection reports, reversal requests/approvals when separated |
| CRM Executive | Assigned projects/customers | Customer KYC, docs, agreement, requests, post-sales and handover actions |
| Channel Partner | Own partner ID | Register leads, view owned referrals, attributed booking status, own commissions; no unrelated customer PII/inventory holds |
| Project Engineer | Assigned projects | Construction milestones and attachments; no leads, KYC, financial data by default |

Permission codes: `lead.read/create/update/assign/import/export/merge`; `followup.manage`; `visit.manage`; `pipeline.configure`; `project.manage`; `inventory.read/manage/hold`; `booking.create/approve/cancel`; `discount.approve`; `customer.read/update`; `kyc.read/manage`; `payment.read/post/reverse/approve`; `document.read/manage/generate`; `partner.manage/lead.register/commission.approve/payout.post`; `postsales.manage`; `construction.update`; `report.read/export`; `integration.manage`; `automation.manage`; `user.manage`; `role.manage`; `audit.read`; `settings.manage`; `notification.manage`. Expand permissions as needed, keep versioned.

Rules: no self-escalation; cannot grant permission not held (tenant admin policy for special operations); require re-auth for role/integration changes; no last active tenant admin removal; invalidate sessions on deactivation/privilege changes; separation-of-duties for discounts/financial reversals when configured; partner identity linked to membership and partner row; never accept tenant or owner scope from browser. Mask PII for marketing/exports where not authorized. Record denied high-risk operations with safe metadata. Test each role plus cross-tenant, cross-project and cross-team attempts including reports, global search, background jobs and storage.
