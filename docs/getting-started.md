# Getting Started

Use this guide to install Laravel Scale in an existing Laravel application.

## Prerequisites

- PHP 8.2+
- Laravel 10, 11, or 12

## Install

If you want this full workspace from Packagist:

```bash
composer create-project yoosuf/laravel-scale
```

If you are adding Laravel Scale modules to an existing Laravel app, install from source packages:

```bash
composer config repositories.laravel-scale vcs "https://github.com/yoosuf/laravel-scale"
composer require "laravel-scale/core:dev-main as 1.0.99" "laravel-scale/query:dev-main as 1.0.99" "laravel-scale/index:dev-main as 1.0.99" "laravel-scale/cache:dev-main as 1.0.99" "laravel-scale/monitor:dev-main as 1.0.99"
```

When `laravel-scale/*` packages are published on Packagist, install the recommended baseline modules with:

```bash
composer require laravel-scale/core laravel-scale/query laravel-scale/index laravel-scale/cache laravel-scale/monitor
```

Install only the minimal monitoring stack (optional):

```bash
composer require laravel-scale/core laravel-scale/query laravel-scale/monitor
```

If Composer returns `Could not find a matching version of package laravel-scale/...`, configure a source repository and install from `dev-main` using aliases:

```bash
composer config repositories.laravel-scale vcs "https://github.com/yoosuf/laravel-scale"
composer require "laravel-scale/core:dev-main as 1.0.99" "laravel-scale/query:dev-main as 1.0.99" "laravel-scale/index:dev-main as 1.0.99" "laravel-scale/cache:dev-main as 1.0.99" "laravel-scale/monitor:dev-main as 1.0.99"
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

### Troubleshooting installation

- `laravel-scale/core ... requires php ^8.2`: upgrade your CLI PHP to 8.2+.
- `Could not find a matching version of package laravel-scale/...`: the package is not being resolved from Packagist in your environment. Use the `vcs` repository + `dev-main as 1.0.99` install command shown above.
- `package was only found with a stability of "dev"`: use branch aliases (example above) or set minimum stability accordingly.
- `... requires laravel-scale/core ^1.0` while installing local `dev-main`: alias `dev-main` to a `1.0.x` version (example above).
- Temporary PHP 8.1 local install: append `--ignore-platform-req=php` (local development only).
