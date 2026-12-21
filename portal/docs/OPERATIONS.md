# Operations

## Monitoring

- Uptime monitor: `GET /up` (200 when the app boots).
- Admin → **System health** (system or society administrators): database, scheduler heartbeat, failed jobs, queue backlog, payment exceptions in the last 7 days, debug mode, payment driver, last backup, free disk.
- Finance → Payments, filter `mismatch` / `expired`: exceptions needing manual review. Finance officers are e-mailed when one occurs.
- Logs: `storage/logs/laravel-*.log` (no secrets, card data or full payloads are logged).

## Backups (target RPO 24h, RTO 8h)

`society:backup` runs nightly and writes an AES-256 encrypted zip of the database dump and private files (applications, transfer proofs, resources) to `storage/app/backups` (keeps 14). **Copy these off the host** every day to access-controlled storage (e.g. cPanel's remote backup destination, or an rsync/rclone job from another machine). Also back up `.env` separately in the society's password manager.

### Restore drill (quarterly)

1. Create a fresh staging database.
2. `unzip -P "$BACKUP_PASSPHRASE" backup-YYYYMMDD-HHMMSS.zip -d /tmp/restore`
3. `mysql -u USER -p STAGING_DB < /tmp/restore/database.sql`
4. Copy `/tmp/restore/private/*` to `storage/app/private/`.
5. Point a staging `.env` at it (test payment keys!), sign in, open a member record, an invoice and a document. Record the time taken.

## Release and rollback

- Before each production release: backup, `php artisan down`, deploy, `migrate --force`, `optimize`, `up`, smoke-test sign-in, member dashboard, admin dashboard, checkout initiation (test mode on staging).
- Rollback: restore the previous release directory and `php artisan optimize`. If the release ran migrations, check whether they are backwards compatible; for destructive schema changes restore the database from the pre-release backup **and reconcile payment events received since the backup** against the Chapa dashboard. Never overwrite a live financial database without that reconciliation.
- Production database changes need approval and a fresh backup.

## Access review (quarterly)

Admin → Users & roles, "Staff only": confirm each role is still needed, finance officer and finance approver are different people, and everyone has MFA on. Review Admin → Audit log for `user.roles_changed`, `members.exported`, `finance.exported`.

## Incidents

1. Contain (suspend the account in Users & roles, rotate keys in Chapa / `.env`, `php artisan down` if needed).
2. Preserve logs and the audit log.
3. Notify society leadership; assess data-protection obligations with the society's legal/governance lead.
4. Fix, restore if needed, document.

## Go-live checklist

- [ ] Society approvals: registered name, logo, content, categories/eligibility/fees, receipt policy, privacy & retention policy, signatories, role holders (see OPEN-DECISIONS.md)
- [ ] Preflight passed; document root is `public/`; `https://domain/.env` and `https://domain/../storage` return 404
- [ ] `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, HTTPS forced
- [ ] SMTP tested (verification, password reset, invoice e-mails received)
- [ ] Cron running (System health shows scheduler OK); backup created and copied off-host; restore drill done
- [ ] Test-mode payments: success, cancel, failure, pending→success, webhook replay, mismatch; receipts and membership activation correct
- [ ] Role restrictions checked (editor can't see finance, member can't see other members)
- [ ] Live keys installed, low-value live payment reconciled with settlement
- [ ] Sign-off by membership, finance and technical leads
