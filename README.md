# Central C-Store — Backend

The API and admin panel behind the Central C-Store storefront. Built with Laravel 13, an Inertia + React admin
panel, JWT authentication for shoppers and MySQL.

The storefront (Next.js) reads everything it shows from this backend, and every part of it is managed in the
admin panel:

- Homepage: hero, category strip, deals, product rows, banners, brand logos and their order.
- Navigation: main menu links, the All Categories menu, extra links and the promo link.
- Categories (with sub-categories and menu icons), brands and products (simple and grouped with variants).
- Site settings: logo, contact details, footer links, labels and SEO text.
- Buyers, approvals, orders and newsletter sign-ups.

## Requirements

- PHP 8.3 with the `gd`, `pdo_mysql` and `opcache` extensions
- Composer 2, Node.js 20 or later
- MySQL 8 (or MariaDB 10.6+)

## Setup

```bash
composer install
npm install
cp .env.example .env          # set the DB_* values and CORS_ALLOWED_ORIGINS
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan storage:link
php artisan db:seed           # Central C-Store homepage, categories, settings and the admin user
npm run build                 # admin panel assets
```

Demo catalog for testing (1,500 products across 21 brands, with images):

```bash
php artisan db:seed --class=DemoCatalogSeeder
```

The seeded admin signs in at `/login` as `admin@centralcstore.com`. Set `SEED_ADMIN_EMAIL` and
`SEED_ADMIN_PASSWORD` in `.env` before seeding, or change the password right after the first sign-in.

## Running locally

```bash
composer serve    # API and admin on http://127.0.0.1:8000
composer dev      # the same, plus the queue worker and Vite for admin panel changes
```

`composer serve` starts PHP's built-in server with OPcache on. Plain `php artisan serve` works too, but without
OPcache every request takes several hundred milliseconds, and storefront images can time out.

## Queue

Orders are sent to the ERP by a queued job. Keep a worker running:

```bash
php artisan queue:work --tries=3 --timeout=60
```

On hosting without a process supervisor, the scheduler drains the queue (`* * * * * php artisan schedule:run`).

## Checks

| Command | What it does |
| --- | --- |
| `php artisan test` | Pest test suite (SQLite in memory) |
| `composer lint` | Laravel Pint (code style) |
| `npm run lint:check` | ESLint for the admin panel |
| `npm run types:check` | TypeScript check for the admin panel |
