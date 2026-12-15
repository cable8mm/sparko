# Sparko

Korean Laravel Spark: a subscription billing portal powered by PortOne V2.

Sparko is a Composer library that a host Laravel application installs. It ships
its routes, views, migrations, configuration, console commands, listener
registrations and prebuilt portal assets, so the host application needs no
frontend build for the billing portal.

A complete example application lives in
[`cable8mm/sparko-example`](https://github.com/cable8mm/sparko-example).

## Requirements

- PHP ^8.2
- Laravel ^12.0 or ^13.0
- `cable8mm/laravel-portone` ^0.10.0

## Installation

Add the package and install it:

```bash
composer require cable8mm/sparko
php artisan sparko:install
```

`sparko:install` publishes the configuration, migrations, views and portal
assets, then prints the remaining host steps:

1. Implement `Cable8mm\Sparko\Contracts\BillableEntity` on the billable model.
2. Point `SPARKO_BILLABLE_MODEL` at that model.
3. Run `php artisan migrate`.
4. Run a queue worker and use a cache store that supports atomic locks.

The portal is served at `/billing/{billable}` by default. Change the prefix with
`SPARKO_PATH`, or replace `sparko.middleware` in `config/sparko.php` when the
host application authenticates differently.

When upgrading `cable8mm/laravel-portone` (for example from v0.8.x to v0.10.0),
publish its migrations and run them before using card operations:

```bash
php artisan vendor:publish --tag=portone-migrations
php artisan migrate
```

The v0.9.0 migration recreates the `portone_subscriptions` table (Sparko does
not use that table; its own subscription records are unaffected) and adds the
columns the billing-key deletion path reads. See the laravel-portone README's
upgrade section for the full list of removed and renamed APIs.

## Configuration

| Key | Environment variable | Purpose |
| --- | --- | --- |
| `sparko.path` | `SPARKO_PATH` | URL prefix of the portal (default `billing`). |
| `sparko.billable_model` | `SPARKO_BILLABLE_MODEL` | Model that implements `BillableEntity`. |
| `sparko.return_url` | `SPARKO_RETURN_URL` | Destination of the portal's return link. |
| `sparko.require_terms` | `SPARKO_REQUIRE_TERMS` | Require terms acceptance before a subscription starts. |
| `sparko.notify_failed_renewal` | `SPARKO_NOTIFY_FAILED_RENEWAL` | Mail the billing address when a renewal fails. |
| `sparko.email_invoices` | `SPARKO_EMAIL_INVOICES` | Mail the invoice after each payment. |
| `sparko.invoice_email` | `SPARKO_INVOICE_EMAIL` | Override the invoice recipient. |

PortOne credentials are read by `cable8mm/laravel-portone`.

## Plans and discounts

Plan entries are defined in `config/plans.php`. Promotion codes are defined in
`config/discounts.php`.

## Development

The package tests run on Orchestra Testbench against the `workbench/`
application; this repository carries no host Laravel application.

```bash
composer install
npm install
npm run build:portal
composer run serve
```

`composer run serve` builds the workbench database and serves the portal
locally. The seeder creates one account per subscription state
(`demo@example.com` active, `seat@example.com` per-seat, `trial@example.com`,
`cancelled@example.com`, `pastdue@example.com`, `expired@example.com`, and
`free@example.com` without a subscription; every password is `password`), and
the root page documents how to exercise each feature by hand and where the
reference implementation for host applications lives. The root page is a
sample index linking the selling flow (public plans, checkout, seller
dashboard) and the buying flow (signup, payment-method registration,
portal, invoices) in Blade and Inertia variants; the sample screens are
workbench-only templates, while the distributed package screens remain Blade.

| Command | Purpose |
| --- | --- |
| `vendor/bin/phpunit` | Run the test suite. |
| `vendor/bin/pint --test` | Check code style. |
| `vendor/bin/phpstan analyse --no-progress` | Run the static analysis. |
| `npm run build:portal` | Rebuild `dist/`, the portal bundle the package ships. |
| `composer run serve` | Serve the portal from the workbench application. |

Live PortOne tests are skipped unless `SPARKO_LIVE_BILLING_KEY_E2E=1`,
`PORTONE_API_SECRET`, and `PORTONE_E2E_CHANNEL_KEY` are set in the
environment; run them with `vendor/bin/phpunit --group=live`.

The authoritative requirements are in `.replworks/PRODUCT_SPEC.md`,
`.replworks/TECH_STACK.md`, `.replworks/ARCHITECTURE.md`, and
`.replworks/TASKS.md`.
