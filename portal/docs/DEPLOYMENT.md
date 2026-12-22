# Deployment on YegaraHost (cPanel)

Target: Yegara **Premium cPanel** shared hosting, subject to the preflight below. Use a Yegara VPS if any preflight item fails.

## 1. Preflight (SSH)

```bash
php -v          # 8.3 or newer
php -m          # needs: bcmath ctype curl dom fileinfo filter intl mbstring openssl pdo_mysql session tokenizer xml zip gd
composer -V     # Composer 2 (or upload vendor/ built in CI)
mysql --version # MySQL 8 or a supported MariaDB
curl -sI https://api.chapa.global | head -1   # outbound HTTPS to Chapa works
```

Also confirm: HTTPS certificate for the domain, inbound HTTPS POST reaches the server (for the webhook), outgoing SMTP, cron jobs, and that you can point the domain's **document root to `public/`**.

## 2. Build the release (CI or locally)

The GitHub Actions workflow `.github/workflows/portal.yml` runs the tests (SQLite and MySQL) and, on the main branch, produces `portal-release-<sha>.tar.gz` with `vendor/` (no dev packages) and `public/build`. To build locally instead:

```bash
cd portal
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci && npm run build
```

## 3. Lay out the server

```
/home/USERNAME/apps/society/        ← application (private)
/home/USERNAME/apps/society/public  ← domain document root
```

In cPanel → Domains, set the document root of the (sub)domain to `/home/USERNAME/apps/society/public`. **Never** serve the project root: `.env`, `storage/`, `vendor/` must not be reachable. If Yegara cannot map the document root, ask Yegara support or use a VPS.

Create a MySQL database and a dedicated user with privileges on that database only (cPanel → MySQL Databases). Use utf8mb4.

## 4. Configure `.env` (private, never committed)

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR-APPROVED-DOMAIN
APP_KEY=                      # generated once, then preserved across upgrades

SOCIETY_NAME="…approved registered name…"
SOCIETY_SHORT_NAME=ESPHO
SOCIETY_EMAIL=…
SOCIETY_PHONE=…
SOCIETY_ADDRESS="…"

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=cpaneluser_society
DB_USERNAME=cpaneluser_society
DB_PASSWORD=…

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database
LOG_CHANNEL=daily
LOG_LEVEL=warning

MAIL_MAILER=smtp
MAIL_HOST=…
MAIL_PORT=587
MAIL_USERNAME=…
MAIL_PASSWORD=…
MAIL_FROM_ADDRESS=no-reply@YOUR-APPROVED-DOMAIN
MAIL_FROM_NAME=ESPHO

PAYMENT_DRIVER=chapa_v2        # or chapa_v1 if Chapa confirms the merchant account is v1-only
CHAPA_API_VERSION=v2
CHAPA_MODE=test                # switch to live only after society sign-off
CHAPA_PRIVATE_KEY=…            # from the Chapa dashboard – test key on staging
CHAPA_WEBHOOK_SECRET=…         # the webhook secret you set in the Chapa dashboard

BACKUP_PASSPHRASE=…            # 16+ characters, stored separately in the society's password manager
```

`chmod 600 .env`. Staging must use its own database, domain, mail settings and **test** Chapa keys; never test live payments against staging.

## 5. First install

```bash
cd /home/USERNAME/apps/society
php artisan key:generate                 # first install only
php artisan migrate --force
php artisan db:seed --force              # roles + notification templates only (no demo data)
php artisan storage:link                 # only exposes storage/app/public (content images)
php artisan optimize
chmod -R u+rwX,go-rwx storage bootstrap/cache   # not 777
php artisan society:create-admin admin@society.example "Full Name"
```

The administrator receives a password-set link by email and must enrol in two-factor authentication at first sign-in. Then, in the admin area: add membership categories and approved fee versions, publish the approved About/Membership/Policy pages, set bank-transfer instructions and receipt footer in Settings, and assign staff roles.

## 6. Cron (cPanel → Cron Jobs)

One entry, every minute (use the absolute PHP path shown by `which php`, e.g. `/usr/local/bin/php` or `/opt/cpanel/ea-php83/root/usr/bin/php`):

```
* * * * * /PATH/TO/PHP /home/USERNAME/apps/society/artisan schedule:run >> /home/USERNAME/apps/society/storage/logs/scheduler.log 2>&1
```

The scheduler (routes/console.php) runs, without overlap:

| Task | When |
|---|---|
| `queue:work --stop-when-empty --max-time=45 --timeout=30 --tries=3` | every minute (drains and exits; `retry_after` 90s > timeout) |
| `payments:reconcile` | every 5 minutes |
| `memberships:send-reminders` | 06:00 EAT daily |
| `memberships:expire` | 00:15 EAT daily |
| `content:publish-scheduled` | every 5 minutes |
| `society:backup` | 02:30 EAT daily |
| failed-job pruning, reset-token cleanup, scheduler heartbeat | daily / every minute |

Rotate `storage/logs/*.log` (daily channel keeps 14 days by default).

## 7. Chapa

1. Society leadership completes Chapa merchant onboarding, confirms the settlement bank account, enabled methods (telebirr, CBE Birr, M-Pesa, cards…), fees, refund handling and **which API version (v2 or v1) the account has**.
2. In the Chapa dashboard set the webhook URL to `https://YOUR-APPROVED-DOMAIN/webhooks/chapa` and a webhook secret; copy the secret into `CHAPA_WEBHOOK_SECRET`.
3. Put the secret key in `CHAPA_PRIVATE_KEY`. Keys never go in Git, tickets or chat. If a key has been shared insecurely, rotate it in the dashboard.
4. With test keys, run through: successful payment, cancel, failure, pending then success, webhook replay. Check Finance → Payments.
5. After sign-off, switch to live keys and `CHAPA_MODE=live`, then make one controlled low-value live payment and reconcile it against the settlement.

Do not mix API versions: attempts are bound to the gateway that created them.

## 8. Upgrades

```bash
cd /home/USERNAME/apps/society
php artisan society:backup                # plus a cPanel backup of the database
php artisan down --retry=60
# upload the new release (keep .env and storage/)
composer install --no-dev --prefer-dist --optimize-autoloader   # if vendor not uploaded
php artisan migrate --force
php artisan db:seed --class=TemplateSeeder --force   # new email templates (keeps edited ones)
php artisan db:seed --class=HelpSeeder --force       # built-in user manual pages (keeps edited ones)
php artisan optimize
php artisan up
```

Optional `.env` keys added in v3: `GEOIP_PROVIDER` (`ipwho` or `none`).

## VPS upgrade path

If shared hosting limits are reached (cron frequency, memory, outbound calls, storage), move to a Yegara VPS: same code and `.env`; run `php artisan queue:work` under Supervisor instead of the cron drain, keep `schedule:run` in cron, put Nginx/Apache document root on `public/`, enable OPcache, and optionally switch cache/session to Redis.
