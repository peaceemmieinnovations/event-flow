# Soirra

Soirra is a global event discovery, registration, ticketing and check-in platform by Peace Emmie Innovations.

Organisers publish events, attendees register and pay, tickets carry QR codes for door check-in, and admins review listings, payments, registrations and communications.

## Stack

- Laravel 13 / PHP 8.3+
- Livewire 4, Tailwind CSS 4, Vite
- MySQL / MariaDB
- Paystack payments and webhooks
- Database queue, cache and sessions

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

Set `APP_NAME=Soirra`. Reminder command: `php artisan soirra:send-reminders` (scheduled every five minutes).

## Docs

- [SOIRRA_PLAN.md](SOIRRA_PLAN.md) — delivery roadmap
- [SOIRRA_DESIGN.md](SOIRRA_DESIGN.md) — design system
- [DEPLOY_CPANEL.md](DEPLOY_CPANEL.md) — cPanel deploy bundle and subdomain plan
