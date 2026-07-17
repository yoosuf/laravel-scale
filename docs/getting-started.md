# Getting Started

## Install

```bash
composer require laravel-scale/core laravel-scale/query laravel-scale/monitor
```

## Publish config

```bash
php artisan vendor:publish --tag=scale-config
```

## First run

```bash
php artisan scale:doctor
php artisan scale:health
```
