# Soirra — cPanel deploy bundle & subdomain plan

Status: **prepared, not deployed.** No domain purchased. Parent/browser does the live cPanel steps.

## Target

- URL: `https://soirra.peaceemmieinnovations.com.ng`
- Repo: `peaceemmieinnovations/event-flow` (repo slug unchanged; product brand is Soirra)
- Hosting: existing Trenetweb cPanel account (`livepetalintern`), alongside LivePetal Intern — do not touch LivePetal or other `public_html` apps
- App directory: `~/soirra`
- PHP: 8.4 (composer requires `^8.3`); extensions: mbstring, xml, curl, zip, gd, intl, bcmath, fileinfo, pdo_mysql
- Database: separate MySQL/MariaDB database + user, e.g. `livepetalintern_soirra` (cPanel prefix applies)
- Disk: account quota is ~1 GB total — check free space before upload; bundle with `vendor/` is the big item

## DNS / subdomain

1. In cPanel → Domains/Subdomains, create `soirra.peaceemmieinnovations.com.ng`.
   - Preferred document root: `/home/livepetalintern/soirra/public` if cPanel allows a docroot outside `public_html`.
   - Fallback (LivePetal pattern): docroot `public_html/soirra` containing only `index.php` + `.htaccess` delegating to `../../soirra/public/index.php`, with `public/build` assets copied/symlinked under `public_html/soirra/build`.
2. DNS for `peaceemmieinnovations.com.ng` is managed at Go54: add `soirra` A record to the hosting IP (or CNAME to the main domain) if cPanel does not create it automatically.
3. Run AutoSSL for the subdomain; force HTTPS redirect.
4. Create mailbox `hello@soirra.peaceemmieinnovations.com.ng` (or point `MAIL_FROM_ADDRESS` at an existing verified PEI mailbox) before enabling mail.

## Bundle (build off-server, upload zip)

Build on a machine with PHP/Composer/Node — do not rely on building on the shared host:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Zip the app **excluding**: `.git`, `node_modules`, `.env`, `tests`, `storage/logs/*`, `storage/framework/cache/*`, `storage/framework/sessions/*`, `storage/framework/views/*` (keep `.gitignore` placeholders), local uploads.

Bundle must include: `app bootstrap config database public resources routes storage vendor artisan composer.json composer.lock package.json vite.config.js` and `public/build` from the Vite build. Record the deployed commit SHA in `~/soirra/.deploy-sha` after upload.

## Server setup

1. Upload zip to `~/soirra`, extract, set permissions: dirs 755, files 644, `storage` + `bootstrap/cache` writable (775).
2. Copy `.env.production.example` to `.env` on the server only; fill real values there (never in git/chat):
   - `APP_NAME=Soirra`, `APP_ENV=production`, `APP_DEBUG=false`
   - `APP_URL=https://soirra.peaceemmieinnovations.com.ng`
   - fresh `APP_KEY` (`php artisan key:generate` or generate offline)
   - DB credentials for the new database/user
   - Paystack live keys, mail SMTP credentials
   - `SESSION_DOMAIN=soirra.peaceemmieinnovations.com.ng`
3. `php artisan migrate --force`
4. `php artisan storage:link` (or manual symlink `public/storage -> ../storage/app/public`)
5. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
6. Seed only if intended: `SuperAdminSeeder` creates the owner account with a random password — plan owner access before running it. Do **not** run `DemoSeeder` in production.

## Cron (cPanel)

```cron
* * * * * cd ~/soirra && php artisan schedule:run >> /dev/null 2>&1
* * * * * cd ~/soirra && php artisan queue:work --stop-when-empty --tries=3 >> storage/logs/queue.log 2>&1
```

Scheduler runs `soirra:send-reminders` every five minutes. Note: cron creation on this host has previously hit WAF/AJAX errors — verify jobs actually save, and check `storage/logs/laravel.log` after first run.

## Paystack

- Callback URL: `https://soirra.peaceemmieinnovations.com.ng/payments/callback`
- Webhook URL: `https://soirra.peaceemmieinnovations.com.ng/payments/webhook`
- Test with a small live transaction + webhook delivery check before announcing.

## Verify before calling it live

- [ ] `/`, `/events`, `/login`, `/register` load over HTTPS with Soirra branding, no mixed content
- [ ] Register → create event (host) → admin approve → register as attendee → Paystack test payment → ticket QR → check-in scan
- [ ] Ticket/reference numbers show `SR-` prefix
- [ ] Mail sends from the configured From address (SPF/DKIM/DMARC pass)
- [ ] Queue + scheduler cron running; reminder command succeeds
- [ ] `storage/logs/laravel.log` has no new errors
- [ ] LivePetal Intern still loads untouched

## Rollback

Keep previous bundle zip + DB export in `~/backups/soirra-<date>/`. Rollback = restore previous `~/soirra` + `.env`, restore DB if migrations ran, clear caches, verify homepage.
