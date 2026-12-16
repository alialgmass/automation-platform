# Automation Platform

A multi-tenant workflow automation platform. Organizations own workspaces, workspaces hold workflows, and running a workflow produces executions. This repository holds the API that manages them, plus room for the engines that run them.

## Architecture

```
apps/api/            Laravel 13 API (PHP 8.3), the system of record
  Modules/Core/      Shared API plumbing: routing, error envelope, request context, base classes
  Modules/<Name>/    Domain modules: Organizations, Workspaces, Workflows, Executions, Support
services/            Engines (execution-engine, computation-engine), placeholders for now
packages/contracts/  Shared contracts between the API and the engines, placeholder for now
infrastructure/      Docker images and service configuration (Postgres, RabbitMQ, monitoring)
docs/                Long-form documentation (see below)
```

Backing services (all in `docker-compose.yml`): **PostgreSQL 16** (application and test databases), **Redis 7**, and **RabbitMQ 3.13** (management UI on http://localhost:15672).

## Local setup

Prerequisites: PHP 8.3+ with `pdo_pgsql`, Composer 2, Docker.

```bash
# 1. Start Postgres, Redis and RabbitMQ (also creates the test database)
docker compose up -d

# 2. Install and configure the API
cd apps/api
composer install
cp .env.example .env          # defaults match docker-compose, no edits needed
php artisan key:generate
php artisan migrate

# 3. Serve it
php artisan serve             # http://localhost:8000
```

If a required variable is empty, the app refuses to boot and lists every missing variable. Required variables are marked `[required]` in `.env.example`.

Logs go to stdout as JSON lines (`LOG_CHANNEL=stdout_json`). Set `LOG_CHANNEL=single` to write plain text to `storage/logs/laravel.log` instead.

## Tests and quality checks

Run these from `apps/api/` with Docker running. CI runs the same three on every pull request.

```bash
php artisan test --compact                       # Unit + Feature suites on Postgres (automation_platform_test)
vendor/bin/pint --test                           # code style (drop --test to fix)
vendor/bin/phpstan analyse --memory-limit=1G     # static analysis
```

The tests use PHPUnit 12, with Unit tests in `tests/Unit` and Feature tests in `tests/Feature`. Feature tests that touch the database use `RefreshDatabase` against the dedicated test database. Every Eloquent model needs a factory.

## API conventions

- **Versioning:** every endpoint lives under `/api/v1` and its route name starts with `v1.`. A module's routes go in its `Routes/api.php`, which is mounted for you.
- **Authentication:** API routes require `auth:sanctum` by default. A public endpoint (webhooks only) must opt out with `Route::withoutMiddleware(ApiRoutes::AUTH_MIDDLEWARE)` and be added to `platform.public_routes`, or a test fails.
- **Scoping:** nest resources under their parent and scope the bindings: `Route::apiResource('workspaces.workflows', ...)->scoped()` gives `/api/v1/workspaces/{workspace}/workflows/{workflow}`.
- **Requests:** use one Form Request per endpoint that accepts input. Name it `<Action><Resource>Request` with `Index`, `Store`, `Show`, `Update` or `Destroy` as the action (for example `StoreWorkflowRequest` or `UpdateWorkflowRequest`). Put it in the module's `Http/Requests` and extend `Modules\Core\Http\Requests\BaseRequest`. Each request must implement `authorize()`, usually by asking a policy.
- **Fields:** JSON request and response fields are `snake_case`.
- **Errors:** every failure has the same shape:

  ```json
  { "error": { "code": "validation_failed", "message": "The given data was invalid.", "details": { "name": ["The name field is required."] }, "request_id": "..." } }
  ```

  | Status | `code` |
  |---|---|
  | 401 | `unauthenticated` |
  | 403 | `forbidden` |
  | 404 | `not_found` |
  | 405 | `method_not_allowed` |
  | 409 | `conflict` |
  | 422 | `validation_failed` |
  | 429 | `too_many_requests` |
  | 500 | `server_error` |

  For domain errors, throw a subclass of `Modules\Core\Exceptions\ApiException\ApiException` (such as `ConflictException`). Stack traces appear in `details.debug` only when `APP_ENV=local` and `APP_DEBUG=true`.
- **Request IDs:** every response carries an `X-Request-Id` header. The API reuses one you send if it's well-formed and generates one otherwise. The same ID appears in `error.request_id` and in every log line, together with `user_id`, `organization_id` and `workspace_id` when they apply.

## Git workflow

- **Trunk-based:** `main` is always releasable. Work on short-lived branches named `<type>/TASK-<id>-<slug>`, for example `feature/TASK-044-workflow-create`. Types: `feature`, `fix`, `chore`, `docs`, `refactor`, `test`, `ci`.
- **Commits** follow [Conventional Commits](https://www.conventionalcommits.org/), optionally scoped by module: `feat(workflows): add workflow creation endpoint`.
- **Merging:** open a pull request into `main`. Direct pushes to `main` are blocked, and the `ci` check (Pint, PHPStan, tests) must pass before merging.

Repository admins set up the protection on `main` once (GitHub → Settings → Rules → Rulesets), or with `gh`:

```bash
gh api -X POST repos/{owner}/{repo}/rulesets --input - <<'JSON'
{
  "name": "protect-main",
  "target": "branch",
  "enforcement": "active",
  "conditions": { "ref_name": { "include": ["refs/heads/main"], "exclude": [] } },
  "rules": [
    { "type": "deletion" },
    { "type": "non_fast_forward" },
    { "type": "pull_request", "parameters": { "required_approving_review_count": 0, "dismiss_stale_reviews_on_push": true, "require_code_owner_review": false, "require_last_push_approval": false, "required_review_thread_resolution": false } },
    { "type": "required_status_checks", "parameters": { "strict_required_status_checks_policy": true, "required_status_checks": [{ "context": "ci" }] } }
  ]
}
JSON
```

## Documentation

- [Architecture overview](docs/architecture/overview.md): domain, modules, request lifecycle, backing services
- [API conventions](docs/api/conventions.md): versioning, auth, requests, request IDs, error envelope
- [Database](docs/database/schema.md): databases, conventions, current tables
- [Decisions](docs/decisions): architecture decision records
- [Specs](docs/specs): feature specs
