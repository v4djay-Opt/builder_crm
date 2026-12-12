# GO-LIVE CHECKLIST

Everything here must be true before production use. Items marked [config] need
only environment configuration; items marked [build] need further development.

## Security
- [ ] APP_ENV=production, APP_DEBUG=false, strong APP_KEY
- [ ] HTTPS everywhere; HSTS enabled at the proxy
- [ ] DEMO_MODE=false (demo seeding is hard-blocked in production regardless)
- [ ] Database user is least-privilege (no SUPER/FILE); credentials in .env only, never committed
- [ ] Session driver + cookies secure; session timeout reviewed (middleware active)
- [ ] Backups: automated mysqldump schedule + restore test performed once
- [ ] Queue worker + scheduler running under supervisor/cron:
      `php artisan queue:work` and `* * * * * php artisan schedule:run`
      (holds expire every minute; integration events process every 5 minutes)

## Integrations [config]
- [ ] Meta: META_APP_ID / META_APP_SECRET / META_WEBHOOK_VERIFY_TOKEN set;
      app review + business verification completed with Meta; real Page authorized;
      verified-signature test with a real leadgen event; callback URL is HTTPS
      (until then the Meta adapter runs in fixture-only mode and honestly shows UNCONFIGURED)
- [ ] Google lead forms: GOOGLE_LEAD_WEBHOOK_KEY set (endpoint plumbing exists)
- [ ] SMTP: MAIL_* configured and a real test mail verified
- [ ] Web Push: VAPID keys generated and configured [build: subscription endpoint UI]

## Functional verification already proven by tests (MySQL 8.4)
- Double-booking race → exactly one winner, single occupancy row
- Price version change forces re-quote at approval time
- Payment ledger: exact-sum allocations, compensating reversal nets to zero, immutable receipts
- Partner commissions: exact paise, payout caps, cancellation adjustments never delete
- Possession handover blocked until checklist complete; exception override is audited
- Webhook signatures verified over raw bytes; replay is idempotent; unknown pages never cross-route
- Tenant isolation fail-closed across every module

## Honest limitations (do not treat as working)
- No live Meta/Google connection until provider approval — fixtures only
- No TOTP MFA
- Partner portal (partner-facing screens) is minimal — partners are managed internally
- Browser-based E2E tests were not run in this environment
- Email/push sending unconfigured — nothing is faked as "sent"
