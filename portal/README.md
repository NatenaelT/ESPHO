# ESPHO Society Portal

Membership, payments and knowledge-sharing platform for the Ethiopian Society of Pediatric Hematology and Oncology, built to the *Society Web Application Technical Specification v1.0 (21 Dec 2026)*.

A single modular **Laravel 13** application (PHP 8.3+, Blade + Livewire, Tailwind CSS 4, Vite, MySQL 8 / MariaDB) designed for **YegaraHost Premium cPanel** shared hosting: no Docker, Redis, WebSockets or persistent Node processes. Queues, cache and sessions use the database; scheduled work runs from one cron entry.

## What's included

| Area | Highlights |
|---|---|
| Public website | Home page built from sections you can reorder, hide and switch layout for; About, Membership, News, Events (with built-in registration and waiting list), Knowledge hub, Programs, Leadership, Gallery, Contact, policy pages, sitemap, SEO meta. Partners and sponsors are shown in an auto-playing logo slider. |
| Themes | 9 ready-made themes (ESPHO Classic, Clinical Clean, Royal Academy, Ocean Breeze, Healing Forest, Warm Sunrise, Compassion, Graphite Minimal, Midnight Violet). Staff preview a theme on the live site before switching. |
| Content management | Create, view, edit and delete pages, news, events, resources, people, partners, gallery, media and help articles. Rich-text editor with headings, fonts, sizes, colour, highlight, bold/italic/underline, bullets and numbering, alignment, links, images, tables and a live Preview; HTML is sanitised on save. Draft → review → published workflow and scheduling. |
| Menus | Drag-free menu manager for the main menu, footer, legal links and the member menu; every item can be shown to everyone, visitors only, signed-in members, active members, staff or chosen roles, with an icon picker. |
| Membership | Professional, associate, student and organisational memberships, applications with review, renewals, reminders, card, certificate, public verification, opt-in directory, CSV import. |
| Finance | Chapa checkout and webhooks, invoices, receipts, bank transfers with two-person approval, waivers, refunds, reconciliation, exports. |
| Dashboards | Staff dashboard tailored to each role (to-do list, quick actions, membership, finance, content, traffic, support, events, security), with 6/12-month charts. Member dashboard with a personal "next step", events, research, support. Everyone can hide and reorder tiles. |
| Help & support | Built-in user manual (help centre with search and "was this helpful?"), staff manual, support tickets with reference numbers for members and visitors, staff replies and internal notes. |
| Security | Sign-in log with device, browser and approximate location; alerts for new devices or places; members and admins can sign out any session or every device; failed sign-in log; optional TOTP two-factor; audit log; rate limiting; private file storage. |
| Performance | Nightly automatic optimisation (expired data, logs, oversized pictures, database tables, caches), lazy images, small CSS/JS bundle, PWA with offline page. |
| Social & notifications | Facebook page import, share to social, Telegram and in-app notifications, analytics. |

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

Demo accounts (password `DemoPass2026`, synthetic data only): `admin@example.test` (society admin), `officer@example.test`, `finance@example.test`, `approver@example.test`, `editor@example.test`, `publisher@example.test`, `sysadmin@example.test`, and members `member1@example.test` … `member18@example.test`. Two-factor authentication is optional while `MFA_REQUIRED=false`.

With `PAYMENT_DRIVER=fake`, "Pay with Chapa" opens a local simulator where you choose success, pending, failure or cancel. The fake driver refuses to start when `APP_ENV=production`.

Run the tests:

```bash
php artisan test
```

## Documentation

- [docs/USER-GUIDE.md](docs/USER-GUIDE.md) – guide for members and visitors (also built into the site at `/help`)
- [docs/ADMIN-GUIDE.md](docs/ADMIN-GUIDE.md) – guide for staff: content, themes, menus, registrations, support, security, optimisation
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) – modules, routes, data dictionary, payment design
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) – YegaraHost cPanel deployment, cron, Chapa setup, VPS upgrade path
- [docs/OPERATIONS.md](docs/OPERATIONS.md) – backups and restore, monitoring, release and rollback, go-live checklist
- [docs/OPEN-DECISIONS.md](docs/OPEN-DECISIONS.md) – business rules the society must approve before launch

## Secrets

Never commit `.env` or payment keys. Chapa keys live only in the server's private `.env` (outside the web root). Use Chapa **test** keys until the society approves production launch.
