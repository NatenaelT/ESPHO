# ESPHO Society Portal

Membership, payments and knowledge-sharing platform for the Ethiopian Society of Pediatric Hematology and Oncology, built to the *Society Web Application Technical Specification v1.0 (21 Dec 2026)*.

A single modular **Laravel 13** application (PHP 8.3+, Blade + Livewire, Tailwind CSS 4, Vite, MySQL 8 / MariaDB) designed for **YegaraHost Premium cPanel** shared hosting: no Docker, Redis, WebSockets or persistent Node processes. Queues, cache and sessions use the database; scheduled work runs from one cron entry.

## What's included

| Area | Highlights |
|---|---|
| Public website | Home, About (mission, vision, history, leadership, bylaws…), Membership (categories, live fees, how to apply), News & announcements, Events (calendar + past archive), searchable Resources (public or members-only, expiring download links), Programs & partners, Contact form, policy pages, sitemap, robots, canonical/OG meta. |
| CMS | Pages, news, events and resources with draft → in review → published / unpublished, scheduled publish and unpublish, public or members-only visibility, reusable page sections, media library with consent confirmation, partner approval. Markdown content with HTML escaped. |
| Membership | Registration with email verification and terms/privacy consent, professional profile, category choice, private document upload, application states (draft, submitted, in_review, needs_correction, approved, rejected), officer review with reasons, membership states (pending, active, expired, suspended, resigned), member numbers, historical periods, early/late renewal policies, reminders (30/7/1 days), automatic expiry, digital card, printable certificate, public verification link with limited data, opt-in directory, CSV register import with preview, dedupe and staff confirmation. |
| Finance | Versioned fees in integer ETB cents, invoices with fee snapshots, Chapa hosted checkout (v2, with a v1 adapter for v1-only merchants), signed webhooks, server verification, transactional idempotent fulfilment, receipts, bank-transfer evidence with officer review + independent approval, waivers, refunds (independent approval, can't exceed receipt), settlement reconciliation (gross/fee/net), finance dashboard and CSV exports. |
| Administration | Role-based access (membership officer, finance officer, finance approver, content editor, publisher, society admin, system admin), mandatory TOTP MFA for all staff, dashboards by status/category/region, member search/filter/export, editable notification templates with delivery log, settings, immutable redacted audit log, system health page. |
| Privacy & security | Private file storage, rate limiting, security headers, encrypted sessions and MFA secrets, data export (subject access), correction/deletion requests, no patient data fields. |

## Quick start (local)

```bash
cd portal
composer install
npm ci && npm run build
cp .env.example .env            # PAYMENT_DRIVER=fake for local development
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed       # roles + notification templates
php artisan db:seed --class=DemoSeeder   # optional synthetic demo data (never in production)
php artisan serve
```

Demo accounts (password `DemoPass2026`, synthetic data only): `admin@example.test` (society admin), `officer@example.test`, `finance@example.test`, `approver@example.test`, `editor@example.test`, `publisher@example.test`, `sysadmin@example.test`, and members `member1@example.test` … `member18@example.test`. Staff accounts are asked to set up two-factor authentication on first sign-in.

With `PAYMENT_DRIVER=fake`, "Pay with Chapa" opens a local simulator where you choose success, pending, failure or cancel. The fake driver refuses to start when `APP_ENV=production`.

Run the tests:

```bash
php artisan test
```

## Documentation

- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) – modules, routes, data dictionary, payment design
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) – YegaraHost cPanel deployment, cron, Chapa setup, VPS upgrade path
- [docs/OPERATIONS.md](docs/OPERATIONS.md) – backups and restore, monitoring, release and rollback, go-live checklist
- [docs/OPEN-DECISIONS.md](docs/OPEN-DECISIONS.md) – business rules the society must approve before launch

## Secrets

Never commit `.env` or payment keys. Chapa keys live only in the server's private `.env` (outside the web root). Use Chapa **test** keys until the society approves production launch.
