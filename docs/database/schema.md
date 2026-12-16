# Database

## Engine and databases

PostgreSQL 16, started with `docker compose up -d`.

| Database | Used by |
|---|---|
| `automation_platform` | The running application (`DB_CONNECTION=pgsql`) |
| `automation_platform_test` | The test suite (`pgsql_testing` connection, set in `phpunit.xml`). It is created by `infrastructure/postgres/init/01-create-test-db.sql` the first time the container starts. |

Feature tests use `RefreshDatabase`, so they migrate the test database and roll back each test. They never touch the application database.

## Conventions

- **Primary keys** are ULIDs (`$table->ulid('id')->primary()`, `HasUlids` on the model). They are 26-character sortable strings, safe to expose in URLs.
- **Foreign keys** to ULID tables use `foreignUlid()`. Polymorphic relations use `ulidMorphs()`.
- **Column names** are `snake_case`, matching the JSON API.
- **Factories:** every model has a factory in `database/factories`.
- **Schema changes** happen only through migrations, created with `php artisan make:migration`.

## Current tables

| Table | Purpose | Key columns |
|---|---|---|
| `users` | Accounts | `id` ULID, `name`, `email` (unique), `password`, `email_verified_at` |
| `personal_access_tokens` | Sanctum API tokens | `id` ULID, `tokenable` (ULID morph), `token` (unique hash), `abilities`, `expires_at` |
| `password_reset_tokens` | Password reset flow | `email`, `token` |
| `sessions` | Database session driver | `id`, `user_id` ULID, `last_activity` |
| `cache`, `cache_locks` | Database cache store | `key`, `expiration` |
| `jobs`, `job_batches`, `failed_jobs` | Database queue | Laravel defaults |

Tables for organizations, workspaces, workflows and executions will be added by later tasks, with this page updated alongside them.
