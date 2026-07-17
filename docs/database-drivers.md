# Database Drivers

Laravel Scale ships with adapters for:

- MySQL
- MariaDB
- PostgreSQL
- SQLite
- SQL Server

Architecture-ready mappings are included for Oracle and CockroachDB.

## Extending drivers

```php
use LaravelScale\Facades\Scale;

Scale::extendDatabaseDriver('custom', App\Scale\CustomDatabaseDriver::class);
```
