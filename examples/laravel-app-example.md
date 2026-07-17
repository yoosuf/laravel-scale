# Example Laravel App Setup

Use this flow when developing against the local monorepo packages.

1. Install core modules:

```bash
composer config repositories.laravel-scale path "packages/yoosuf/laravel-scale/packages/*"
composer require "laravel-scale/core:dev-main as 1.0.99" "laravel-scale/query:dev-main as 1.0.99" "laravel-scale/index:dev-main as 1.0.99" "laravel-scale/cache:dev-main as 1.0.99" "laravel-scale/monitor:dev-main as 1.0.99" "laravel-scale/lifecycle:dev-main as 1.0.99" "laravel-scale/report:dev-main as 1.0.99"
```

If your local CLI PHP is 8.1, append `--ignore-platform-req=php` during development.

2. Publish config:

```bash
php artisan vendor:publish --tag=scale-config
```

3. Run diagnostics:

```bash
php artisan scale:doctor
php artisan scale:health
```

Optional modules:

```bash
composer require laravel-scale/debugbar --dev
composer require laravel-scale/telescope
composer require laravel-scale/pulse
composer require laravel-scale/opentelemetry
```
