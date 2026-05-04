# Inteki Central OS

Multi-brand business operating system for Inteki Digital Solutions (Tanzania). Combines CRM, sales (quotations → invoices → payments → receipts), expense + payroll, printing-job tracking, loan management, multi-channel comms (WhatsApp Cloud API + NextSMS + Email), reporting, and audit logging — all scoped per brand.

**Stack**: Laravel 11 · PHP 8.3+ · MySQL 8 · Tailwind via Vite · Spatie Permission · PWA (mobile installable). Timezone `Africa/Dar_es_Salaam`, currency TZS.

---

## Production deployment

### 1. Server requirements

- PHP 8.3+ with extensions: `pdo_mysql`, `mbstring`, `xml`, `bcmath`, `gd`, `zip`, `curl`, `openssl`, `fileinfo`
- MySQL 8 (or MariaDB 10.6+)
- `mysqldump` on the host (used by `db:backup` — autodetected, or set `settings.backup.mysqldump_path`)
- Composer 2
- Node 20+ (build only — not needed at runtime if assets pre-built)
- Web server: Nginx + PHP-FPM, Apache + mod_php, or LiteSpeed
- HTTPS (set `SESSION_SECURE_COOKIE=true` in `.env`)

### 2. Install

```bash
git clone <repo>
cd inteki-central-os

composer install --no-dev --optimize-autoloader
cp .env.production.example .env
nano .env                        # fill DB_*, MAIL_*, APP_URL — see template comments

php artisan key:generate
php artisan storage:link
php artisan migrate --force
php artisan db:seed --force      # creates roles, permissions, the Inteki Admin user only

npm ci && npm run build          # only needed once (or whenever assets change)

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 3. Cron (REQUIRED)

Add as the user that owns the project:

```cron
* * * * * cd /var/www/inteki-central-os && php artisan schedule:run >> /dev/null 2>&1
```

Without this, no scheduled jobs run (backups, low-stock alerts, monthly digest, recurring expenses, loan reminders, lead followups, quotation expiry, audit-log purge — see `php artisan schedule:list`).

### 4. Queue worker (REQUIRED)

`QUEUE_CONNECTION=database`, so emails (notifications, invoice reminders, monthly digest, etc.) sit in the `jobs` table until a worker picks them up. Without a daemonised worker, **mail will never go out**.

Use systemd (Linux) — file `/etc/systemd/system/inteki-queue.service`:

```ini
[Unit]
Description=Inteki Central OS queue worker
After=network.target

[Service]
User=www-data
Group=www-data
Restart=always
RestartSec=5
WorkingDirectory=/var/www/inteki-central-os
ExecStart=/usr/bin/php artisan queue:work --queue=default --sleep=3 --tries=3 --max-time=3600
StandardOutput=append:/var/log/inteki-queue.log
StandardError=append:/var/log/inteki-queue.log

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now inteki-queue
```

After every deploy: `sudo systemctl restart inteki-queue` (so the worker reloads new code).

For Windows/XAMPP dev, run `php artisan queue:work` in a terminal — `composer dev` already does this.

### 5. Web-server document root

Point the web root at **`public/`** (never the project root — it would expose `.env`).

Nginx example:
```nginx
server {
    listen 443 ssl http2;
    server_name os.inteki.co.tz;
    root /var/www/inteki-central-os/public;
    index index.php;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        include fastcgi.conf;
    }
    location ~ /\.(env|git) { deny all; }
}
```

### 6. WhatsApp + SMS configuration (post-deploy, in the UI)

1. Sign in as the Inteki Admin (your real account; the demo `*@inteki.test` users are only seeded outside production).
2. **Settings → WhatsApp** — paste the Meta Cloud API token, `phone_number_id`, **app_secret** (required: webhook signature is verified), `verify_token`, pick the inbound brand. Toggle "Enable real outbound delivery" + "Enable WhatsApp bot".
3. In Meta App dashboard → Webhooks: callback URL = `https://your-domain/webhooks/whatsapp`, verify token = the value above.
4. **Settings → NextSMS** — paste API username/password **and a `webhook_token`** (required in production — register the same token in NextSMS as `Authorization: Bearer <token>`). Optionally restrict by `webhook_ips`.
5. **Settings → Loan reminders** — set the reminder recipient MSISDN.
6. **Settings → Digest recipients** — comma-separated emails for the monthly digest.

### 7. Security headers & HTTPS

The app emits `Content-Security-Policy`, `Strict-Transport-Security`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, and `Permissions-Policy` via `App\Http\Middleware\SecurityHeaders` on every response. HSTS is only emitted when the request is over HTTPS or `APP_ENV=production`. Make sure your reverse proxy terminates TLS and forwards `X-Forwarded-Proto` so Laravel knows the request is secure.

### 8. Error tracking with Sentry (recommended)

Production exceptions land in `storage/logs/critical-YYYY-MM-DD.log` and (if `LOG_CRITICAL_SLACK_URL` is set) a Slack channel. For real-time alerting + stack-trace context, plug in Sentry:

```bash
composer require sentry/sentry-laravel
php artisan sentry:publish --dsn=https://<key>@oXXXXX.ingest.sentry.io/<project>
```

Then set in `.env`:

```
SENTRY_LARAVEL_DSN=https://<key>@oXXXXX.ingest.sentry.io/<project>
SENTRY_TRACES_SAMPLE_RATE=0.1
SENTRY_SEND_DEFAULT_PII=false
```

`bootstrap/app.php` auto-detects the SDK — no further wiring needed. Without it, the existing critical-log channel keeps working unchanged.

---

## Operations runbook

### Scheduled jobs (run by cron via `schedule:run`)

| Time | Command | Purpose |
|------|---------|---------|
| 02:00 daily | `db:backup` | Gzipped mysqldump → `storage/app/backups/`, 14-day retention |
| 06:00 daily | `expenses:process-recurring` | Auto-generates expenses from `recurring_expenses` |
| 06:15 daily | `loans:run-reminders` | Flips overdue loan installments + SMS digest |
| 06:30 daily | `automation:run` | User-defined automation rules |
| 06:45 daily | `invoices:remind-clients` | Sends balance reminders for overdue invoices |
| 06:50 daily | `quotations:expire` | Flips open quotes past `valid_until` to expired |
| 06:55 daily | `leads:followup-reminders` | Notifies owners of due/stale leads |
| 07:00 daily | `stock:alert-low` | Notifies brand stock managers about low stock |
| Mon 03:00 | `audit:purge --older-than=365` | Trims old audit log rows |
| 1st of month 06:00 | `reports:send-monthly-digest` | Prior-month KPI snapshot to leadership |

### Backup & restore

```bash
# Manual backup (defaults: --keep=14, gzipped)
php artisan db:backup

# Restore latest backup
LATEST=$(ls -t storage/app/backups/inteki-*.sql.gz | head -1)
gunzip -c "$LATEST" | mysql -u root -p inteki_central_os
```

The mysqldump password is passed via a 0600 `--defaults-extra-file` so it never appears in `ps aux`.

### Re-run today's loan reminders after a settings change

The settings page already clears `loan_reminders.last_run` on save. To re-run manually:

```bash
php artisan loans:run-reminders --dry-run     # preview
php artisan loans:run-reminders               # actually send
```

### Maintenance mode

```bash
php artisan down --secret="bypass-token"      # users see /errors/503; you can bypass via cookie
php artisan up
```

### Clearing caches after a code/asset change

```bash
php artisan config:cache route:cache view:cache
# Or, to nuke all caches: php artisan optimize:clear
```

### Tail real errors

```bash
tail -f storage/logs/laravel-$(date +%Y-%m-%d).log | grep -E 'ERROR|WARNING'
```

---

## Architecture notes

- **Multi-brand scoping** is enforced by `App\Scopes\BrandScope` (global scope on every model that uses `BelongsToBrand`). Super roles (`Super Admin`, `CEO`, `General Manager`) bypass it. Pinned brand sits in session.
- **Permissions** via Spatie. Module × action grid (`client.view`, `invoice.create`, `expense.approve`, …). Routes are gated by `permission:foo.bar` middleware. Form requests like `InvoiceRequest::authorize()` additionally verify `brand_id` against the user's allowed brands (prevents cross-brand IDOR).
- **Audit log** (`audit_logs`) — every change to 13 high-value models (Client, Invoice, Payment, Receipt, Lead, Quotation, Expense, Loan, Project, Task, Staff, Communication, AutomationRule). Viewer at `/audit`.
- **Communication channels** — outbound dispatched via `App\Services\CommunicationDispatcher` which routes by channel: WhatsApp Cloud API, NextSMS, Mail, or log-only fallback. Inbound WhatsApp goes through `WhatsAppWebhookController` → `BotEngine` → `LeadCaptureService` (post-response via `App::terminating` so Meta sees a fast 200).
- **Bot** — keyword-routed default flow at `BotFlow` + `BotStep` + `BotSession`. Default sales-triage flow seeded by `BotFlowSeeder`. Templates auto-fire on Receipt creation, Invoice issued, PrintingJob ready (see `WhatsAppAutoTemplateObserver`). Flows are seeder-managed in v1; UI editor will come in v1.1.
- **Document verification** — Invoices and Receipts each carry a unique ULID (`public_token`). QR code on the print view encodes `https://your-domain/r/inv/{token}` or `/r/rcp/{token}`. Public verification page renders without auth.

---

## Common admin tasks

### Add a new user

Settings → Users → Add user. Assign role(s) and brand membership. They sign in with the email + password you set.

### Pause the bot for one conversation

`/inbox/whatsapp` → open the conversation → "Pause bot 6h". The bot will stay silent for that phone for 6 hours; it auto-resumes after, or click "Resume bot" to bring it back early.

### Configure auto-templates

Settings → WhatsApp → "Auto-templates" section. Toggle each event, set the Meta-approved template name + language code. Three slots:
- `invoice_ready` — fired when an invoice flips into a customer-facing status
- `payment_received` — fired when a Receipt is created
- `job_ready` — fired when a PrintingJob status changes to ready/completed/delivered

### Add a notification preference

Each user has `/notifications/preferences` — per-event channel selector (in_app / email / both / off) + quiet hours (supports midnight wrap, e.g. 22:00 → 06:00).

---

## Support

- Bug reports + feature requests: open a ticket internally
- Demo accounts (`*@inteki.test`, password `password`) are seeded only when `APP_ENV=local`. They never exist in production.
- The Inteki Admin user (`admin@inteki.test`) is seeded everywhere — change the password immediately on first login in production.

© Inteki Digital Solutions · v1.0
# intekigroup
