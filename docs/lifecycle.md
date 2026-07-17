# Lifecycle

Configure lifecycle rules in `config/scale.php` under `lifecycle`.

Archive tables are app-owned. The package does not generate archive table migrations automatically.
For each lifecycle entity, create and manage the corresponding archive schema in your application
and configure `archive_table`, `key_columns`, and `date_column` as needed.

## Commands

```bash
php artisan scale:archive
php artisan scale:cleanup
```
