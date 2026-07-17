# Example Laravel App Setup

```bash
composer require laravel-scale/core laravel-scale/query laravel-scale/index laravel-scale/cache laravel-scale/monitor laravel-scale/lifecycle laravel-scale/report
php artisan vendor:publish --tag=scale-config
php artisan scale:doctor
```

Optional modules:

```bash
composer require laravel-scale/debugbar --dev
composer require laravel-scale/telescope
composer require laravel-scale/pulse
composer require laravel-scale/opentelemetry
```
