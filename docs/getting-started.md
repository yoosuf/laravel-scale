# Getting Started

Use this guide to install Laravel Scale in an existing Laravel application.

## Prerequisites

- PHP 8.2+
- Laravel 10, 11, or 12

## Install

Install the recommended baseline modules:

```bash
composer require laravel-scale/core laravel-scale/query laravel-scale/index laravel-scale/cache laravel-scale/monitor
```

Install only the minimal monitoring stack (optional):

```bash
composer require laravel-scale/core laravel-scale/query laravel-scale/monitor
```

## Publish config

```bash
php artisan vendor:publish --tag=scale-config
```

This creates `config/scale.php`.

## First run

```bash
php artisan scale:doctor
php artisan scale:health
```

## Optional integrations

```bash
composer require laravel-scale/debugbar --dev
composer require laravel-scale/telescope
composer require laravel-scale/pulse
composer require laravel-scale/opentelemetry
```

## Verify installation

- Confirm commands are available: `php artisan list | grep scale:`
- Ensure `enabled` is true in `config/scale.php`
- Generate a report: `php artisan scale:report --format=json`

## Local monorepo installation

If you are installing from a local checkout of this monorepo (instead of Packagist), add a Composer path repository in your Laravel app:

```bash
composer config repositories.laravel-scale path "packages/yoosuf/laravel-scale/packages/*"
```

Then require packages from source with branch aliases:

```bash
composer require "laravel-scale/core:dev-main as 1.0.99" "laravel-scale/query:dev-main as 1.0.99" "laravel-scale/index:dev-main as 1.0.99" "laravel-scale/cache:dev-main as 1.0.99" "laravel-scale/monitor:dev-main as 1.0.99"
```

Publish config and verify commands:

```bash
php artisan vendor:publish --tag=scale-config --force
php artisan scale:doctor
php artisan scale:health
```

### Troubleshooting local install

- `laravel-scale/core ... requires php ^8.2`: upgrade your CLI PHP to 8.2+.
- `package was only found with a stability of "dev"`: use branch aliases (example above) or set minimum stability accordingly.
- `path repo has higher priority ... minimum-stability`: if another local path repository is canonical and only exposes dev versions, either pin that dependency to `@dev` or set that repository to non-canonical.
- Example of the above in multi-package apps: if `yoosuf/laravel-api` resolves from a local path repository, require it as `yoosuf/laravel-api:@dev`.
- `... requires laravel-scale/core ^1.0` while installing local `dev-main`: alias `dev-main` to a `1.0.x` version (example above).
- Temporary PHP 8.1 local install: append `--ignore-platform-req=php` (local development only).
