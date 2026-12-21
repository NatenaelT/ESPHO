# Business rules awaiting society approval

These are configurable in the admin area or `.env`; the defaults are placeholders, not policy.

| Decision | Where it is configured | Current placeholder |
|---|---|---|
| Registered name, abbreviation, logo, contact details | `.env` SOCIETY_* , `public/images/logo*.jpg` | working title from the spec; existing logo |
| Membership categories, eligibility, benefits | Admin → Categories & fees | demo categories only in DemoSeeder |
| Fee amounts, rolling vs calendar period, grace days, late-renewal rule | Admin → Categories & fees → fee versions | none in production |
| Which categories need supporting documents, and which documents | category flag; `config/society.php` document_types | licence, degree, ID, student letter, other |
| Renewal reminder days and renewal window | `.env` RENEWAL_REMINDER_DAYS, RENEWAL_WINDOW_DAYS | 30,7,1 days; 60-day window |
| Access restrictions for expired members | Members-only content requires `active` status | expired = public access only |
| Who may approve waivers, manual bank payments, refunds | Roles: finance_approver | must differ from finance officer |
| Bank account details for transfers | Admin → Settings → bank transfer instructions | blank (transfer option hidden) |
| Receipt wording / fiscal policy | Admin → Settings → receipt footer | blank |
| Certificate signatory | Admin → Settings | "Authorised signatory" |
| Privacy notice, terms, refund policy, accessibility statement, retention periods | Admin → Pages (Contact & policies section) | placeholder pages in demo only |
| Chapa API version on the merchant account | `.env` PAYMENT_DRIVER (chapa_v2 or chapa_v1) | chapa_v2 |
| Language scope (Amharic content) | content `locale` field; interface strings | English content; language switcher ready |
| Malware scanning of uploads | `.env` UPLOAD_SCAN_COMMAND (e.g. ClamAV on VPS) | not available on shared hosting → files marked "skipped" |
| Member-number format | `.env` MEMBER_NO_PREFIX | ESPHO-YYYY-00001 |
