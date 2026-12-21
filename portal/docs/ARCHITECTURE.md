# Architecture and data dictionary

## Modules (modular monolith)

```
app/
  Http/Controllers/        PublicController, PaymentController, Auth/*, Member/*, Admin/*
  Http/Middleware/         EnsureMfa, EnsureAccountActive, SecurityHeaders, SetLocale
  Livewire/ResourceSearch  reactive knowledge-hub search
  Models/                  Eloquent models (Concerns/Publishable = CMS workflow)
  Payments/                PaymentGateway interface, ChapaV2Gateway, ChapaV1Gateway, FakeGateway, PaymentService
  Services/                MembershipService, InvoiceService, MemberImporter, Notifier, AuditLogger, PrivateFiles, Sequence, Totp
  Notifications/           TemplatedNotification (mail + in-app, editable templates)
  Console/Commands/        payments:reconcile, memberships:send-reminders, memberships:expire,
                           content:publish-scheduled, society:create-admin, society:backup
config/society.php         identity, numbering, renewal policy, uploads, roles and ability → role map
config/payments.php        gateway driver and Chapa configuration (keys from .env only)
```

## Authorisation

Every protected route is behind a Gate ability defined from `config/society.abilities` (e.g. `finance.approve` → finance approver only). Key rules:

- Content editors/publishers have no member-credential or finance access.
- System administrators see health only, not member records or finances.
- Finance approvers cannot approve a request they submitted or reviewed; refunds cannot be approved by their requester.
- All staff roles require TOTP MFA (`EnsureMfa`), verified once per session.
- Members can only see their own applications, documents, invoices and receipts (ownership checks return 404).

## Payment design

1. Invoice is created from the **effective fee version** (snapshot stored). Amounts are integer ETB cents everywhere.
2. `PaymentService::startCheckout` creates a durable `payment_attempt` (unique ≤20-char merchant reference + UUID idempotency key) and calls the gateway; open attempts are reused.
3. The return page and webhooks never decide anything themselves: both call `verifyAttempt`, which asks the gateway server-to-server.
4. `fulfill` runs in a DB transaction with the invoice and attempt rows locked. It requires `SUCCESS`, the exact amount, currency and references. Mismatches and second payments on an already-settled invoice are marked `mismatch` for finance review; they never grant membership.
5. Exactly one receipt per invoice (unique constraint) and one membership period per invoice (unique constraint) make duplicate/reordered events harmless.
6. `payments:reconcile` re-verifies unresolved attempts with bounded backoff (1, 5, 15, 60, 240, 720 min) then marks them `expired` and alerts finance.
7. Webhooks: `POST /webhooks/chapa`, HMAC-SHA256 of the raw body with the webhook secret, constant-time compare, dedupe by body digest, CSRF-exempt (only this route).

## Data dictionary (all timestamps UTC, displayed in Africa/Addis_Ababa; money in integer minor units)

| Table | Purpose / key fields |
|---|---|
| users | normalised unique email, password hash, email_verified_at, account_state, encrypted MFA secret + hashed recovery codes, consent timestamps |
| roles, user_roles | role slugs; assignment with assigned_by |
| member_profiles | user_id (unique), member_no (unique once issued), names, phone, region, city, institution, profession, specialty, license_number, directory/communications opt-in, consent_at |
| membership_categories | slug, name, eligibility, benefits, requires_documents, is_active |
| fee_versions | category, amount_minor, currency, effective_from/to, billing_period (rolling/calendar), period_months, grace_days, late_renewal_policy |
| applications | user, category, type, state, profile_snapshot, submitted_on, reviewer, decided_at, decision_reason |
| application_documents | private file_key, MIME, size, sha256, scan_state |
| memberships | one per user; category, status, starts_on, ends_on, activation_reason, verification_token |
| membership_periods | every historical period; references application and the paid/waived invoice (unique) or `import` |
| invoices, invoice_items | unique number, purpose, total_minor, currency, issued/due, status (open/paid/waived/void/refunded), fee_snapshot, fulfilled_at |
| payment_attempts | invoice, gateway, unique reference, unique idempotency_key, gateway_reference, amount_minor, state, expiry, verify backoff, redacted gateway payload |
| payment_events | webhook log: unique digest, event identifier, processing_state |
| receipts | unique number, unique invoice, payment attempt, amount, method |
| manual_payment_requests | bank transfer or waiver: proof file, submitter, reviewer, independent approver, notes, status |
| refunds | receipt, amount, reason, requester, approver, status, external reference |
| settlements, settlement_items | batch reference, gross/fee/net, matched payments, status matched/discrepancy |
| pages, posts, events, resources | slug+locale unique, status, visibility, published_at/unpublish_at, author, publisher |
| media, partners | public images with alt text and consent flag; partners need approval |
| contact_messages | contact, member support and privacy requests |
| notifications, notification_deliveries, notification_templates | in-app messages, delivery status, editable templates |
| audit_logs | append-only (model refuses update/delete), actor, action, entity, redacted changes, IP |
| settings | versioned key/value settings |
| import_batches | CSV preview rows, counts, committed_by |
| number_sequences | locked counters for invoice/receipt/member numbers (per year) |
