## 1. Languages / runtimes / frameworks / libraries

- PHP ^8.2
- laravel/framework ^12.0 || ^13.0
- cable8mm/laravel-portone ^0.8.0
- cable8mm/portone-php ^0.8.0, installed through laravel-portone
- inertiajs/inertia-laravel ^2.0, required by the approved Inertia.js with React option
- orchestra/testbench ^10.0 || ^11.0 (version verify)
- orchestra/workbench (version verify)
- dompdf/dompdf (version verify)
- React ^18.0 (verify)
- @inertiajs/react (version verify)
- Vite (version verify)
- PHPUnit (version verify)
- PHPStan and Larastan (versions verify)
- Laravel Pint ^1.0
- MySQL 8.0 (verify)
- SQLite in-memory for tests
- Laravel queue, scheduler, and a cache driver that supports atomic locks
- Installed dependency versions are recorded in composer.lock and package-lock.json and are verified by CI on PHP 8.2 through 8.5.

## 2. Framework- or tool-mandated paths and file names only

- composer.json
- composer.lock
- package.json
- package-lock.json
- vite.config.js
- vite.portal.config.js
- vite.workbench.config.js
- phpunit.xml
- phpstan.neon
- .env
- config/plans.php
- config/discounts.php
- src/
- workbench/
- app/
- routes/
- config/
- resources/views/
- resources/js/
- dist/
- database/
- tests/
- public/build/
- .github/workflows/

## 3. Coding conventions specific to the chosen stack

- PHP code MUST be formatted with Laravel Pint.
- PHP code MUST pass PHPStan with Larastan at the level declared in phpstan.neon.
- Outbound HTTP calls MUST use the Laravel HTTP client unless cable8mm/laravel-portone owns the PortOne call.
- Portal screens MUST be delivered as separately bundled UI assets so the host application can use any frontend stack outside the billing portal. The portal implementation MUST use Blade or Inertia.js with React.
- Code MUST NOT define a payment-provider abstraction layer outside cable8mm/laravel-portone.
- PortOne API calls MUST go through cable8mm/laravel-portone; do not call PortOne endpoints directly.
- PortOne billing-key operations, payment and cancellation requests, payment records, webhook handling, and recurring-charge execution MUST use cable8mm/laravel-portone public APIs; Sparko MUST NOT call PortOne directly.
- Plan-switch and seat-adjustment calculations MUST NOT call PortOne APIs directly.
- Where cable8mm/laravel-portone exposes a public operation to update the amount and cadence used for future renewal charges, Sparko MUST use that operation; Sparko MUST NOT mutate package-owned subscription records directly.
- Invoice PDFs MUST be generated with dompdf/dompdf. Invoice email delivery MUST use Laravel Mail.
- Do not mutate cable8mm/laravel-portone-owned billing-key, payment, webhook, or subscription records outside its public APIs.
- laravel-portone v0.8.0 does not expose a public API to update the amount or cadence used for future renewal charges; Sparko owns the future price basis and proration policy.
- laravel-portone v0.8.0 does not expose a public operation to end a recurring schedule immediately; Sparko ends its own subscription record and deletes the billing key through the package gateway.

## 4. Testing rules

- Tests MUST be written with PHPUnit.
- Test classes MUST be named with the suffix Test.php.
- Feature tests MUST use SQLite in-memory.
- Package tests MUST run on Orchestra Testbench against the workbench skeleton; the repository MUST NOT carry a host Laravel application.
- The workbench application MAY carry dev-only sample screens for the selling and buying flows in Blade and Inertia variants (public plans, signup, checkout confirmation, seller dashboard); sample screens are templates for host applications, not package features, and the distributed package screens themselves remain Blade.
- Internal subscription, plan-switch proration, seat, eligibility, invoice, and retry logic MUST have unit tests.
- PortOne-bound behavior MUST have a live E2E test after a live observation; package fakes alone do not satisfy this requirement.

## 5. Configuration rules

- Settings MUST be defined in PHP config files under config/.
- Plan entries MUST be defined in config/plans.php.
- Discount definitions MUST be defined in config/discounts.php; subscriber-specific discount state MUST be persisted by Sparko.
- Plan config MUST support monthly and yearly KRW prices, descriptions, features, trial settings, eligibility, incentives, archived status, and optional seat pricing.
- Plan config MUST distinguish included and unavailable display features and support machine-readable entitlement options.
- Discount codes MUST support fixed KRW and percentage discounts with one-charge, finite-charge, or indefinite durations; a subscription MUST have no more than one active discount.
- Environment-specific values MUST be read from .env through Laravel environment loading.
- Secrets MUST be stored as environment variables and MUST NOT be committed.
- Cached configuration MUST be refreshed after any config file change.
- Subscription charging MUST schedule portone:charge-subscriptions and run queue workers.
- Subscription scheduling MUST use a cache store that supports atomic locks, as required by laravel-portone.

## 6. Build, packaging, and release rules

- Dependencies MUST be installed with Composer using composer.lock.
- Frontend assets MUST be built with Vite.
- The package MUST be distributed on Packagist as cable8mm/sparko.
- The package MUST be a Composer library that a host Laravel application installs, not an application itself.
- The package MUST register its routes, views, migrations, configuration, and portal assets from a service provider.
- The package MUST ship the portal assets prebuilt in dist/ and MUST publish them so the host application needs no frontend build for the portal.
- The package MUST provide a sparko:install command that publishes configuration, migrations, views, and portal assets, and reports the remaining host-application steps.
- The starter kit MUST be installable with Composer create-project.
- The example application MUST live in the separate cable8mm/sparko-example repository, MUST install the package from a Composer repository, and MUST NOT copy package source into the application.
- Releases MUST be tagged on GitHub using semantic versioning.
- CI MUST run on GitHub Actions for PHPUnit, Laravel Pint, and PHPStan with Larastan.
- MIT license MUST be applied to the package and the starter kit.
- The log mail transport is verified by a test delivery in the foundation test.

## 7. Security rules tied to the chosen stack

- PortOne V2 webhook endpoints MUST verify the provider signature before processing.
- Billing key values MUST NOT be written to application logs, events, or unredacted output.
- CI credentials MUST be stored as GitHub Actions secrets.
- Production dependencies MUST be installed without dev packages.
- Invoice and payment-document access MUST be authorized against the owning billable entity.

## 8. Non-goals

- Pest
- Psalm
- PCOV
- Xdebug-based coverage collection
- Redis queue driver
- PostgreSQL
- Private Composer repository
- Laravel Socialite
- cable8mm/laravel-social-auth
- Sign-in and identity-provider integration owned by the host application
- Direct PortOne V2 HTTP API calls outside cable8mm/laravel-portone
- Additional payment-provider abstraction layers
- Stripe SDK
- Paddle SDK
