# Architecture overview

## Domain

| Concept | Meaning |
|---|---|
| **Organization** | The tenant. Owns workspaces and their members. |
| **Workspace** | A unit of scoping inside an organization. Workflows live in a workspace. |
| **Workflow** | A user-defined automation. |
| **Execution** | One run of a workflow. |

Organization, Workspace, Workflow and Execution are modules with no models yet. Today the only model is `User`.

## Monorepo layout

```
apps/api/            Laravel 13 API (PHP 8.3), the system of record
services/            Engines that run workflows (execution-engine, computation-engine), placeholders for now
packages/contracts/  Contracts shared between the API and the engines, placeholder for now
infrastructure/      Docker images and service configuration
docs/                This documentation
```

## API: modular monolith

The API is one Laravel application split into modules under `apps/api/Modules/<Name>/`. Each module has `Http`, `Models`, `Providers`, `Routes` and `Services` folders, plus its own service provider registered in `bootstrap/providers.php`.

| Module | Responsibility |
|---|---|
| `Core` | Shared plumbing: route mounting, error envelope, request context, base controller/request, startup configuration check |
| `Organizations` | Tenants and membership |
| `Workspaces` | Workspaces inside an organization |
| `Workflows` | Workflow definitions |
| `Executions` | Workflow runs |
| `Support` | Support and operational endpoints |

Domain module providers extend `Modules\Core\Providers\ModuleServiceProvider`. That base class mounts the module's `Routes/api.php` under `/api/v1`, with the `v1.` route-name prefix and `auth:sanctum` applied by default (see [ADR 0003](../decisions/0003-api-routes-protected-by-default.md)).

## Request lifecycle

1. **`AssignRequestContext`** (global middleware) picks the request ID: it reuses a well-formed incoming `X-Request-Id` or generates a UUID. It stores the ID in Laravel's `Context` so every log line carries it, and echoes it in the response.
2. The **`api`** middleware group runs, then `auth:sanctum` and route model binding.
3. **`AddRequestScopeContext`** adds `user_id`, `organization_id` and `workspace_id` to the log context.
4. The controller runs. Input is validated by one Form Request per endpoint.
5. Any exception is rendered by `Modules\Core\Exceptions\Handler` into the [error envelope](../api/conventions.md#errors).
6. `AssignRequestContext` writes one `http.request` JSON log line with the method, path, route, status and duration.

## Backing services

| Service | Purpose | Local port |
|---|---|---|
| PostgreSQL 16 | Application database (`automation_platform`) and test database (`automation_platform_test`) | 5432 |
| Redis 7 | Cache and queue backend (configured, not yet the default driver) | 6379 |
| RabbitMQ 3.13 | Messaging between the API and the engines (configured, no client code yet) | 5672, UI on 15672 |

All three start with `docker compose up -d`.

## Configuration and logging

- Configuration comes only from environment variables, documented in `apps/api/.env.example`. The app refuses to start when a required variable is empty. The list is in `config/platform.php`.
- Logs go to stdout as JSON lines (`LOG_CHANNEL=stdout_json`), so Docker and log collectors can parse them without custom rules.
