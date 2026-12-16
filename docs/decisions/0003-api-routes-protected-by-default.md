# 0003: Versioned API routes that require authentication by default

- **Status:** Accepted
- **Date:** 2026-12-16

## Context

Each module's service provider mounted its routes under `/api` with no version and no authentication. A route only got authentication if its author remembered to add the middleware.

## Decision

- `Modules\Core\Support\Routing\ApiRoutes::group()` is the only way API routes are mounted. It applies the `/api/v1` prefix, the `v1.` name prefix, and the `api` and `auth:sanctum` middleware.
- Module providers extend `ModuleServiceProvider`, which mounts the module's `Routes/api.php` through it.
- Public routes opt out with `Route::withoutMiddleware(ApiRoutes::AUTH_MIDDLEWARE)` and must be listed in `config('platform.public_routes')`.
- A feature test fails if any `api/*` route is unauthenticated and not on that list, or is not under `api/v1` with a `v1.*` name.

## Consequences

- Forgetting the middleware can no longer expose an endpoint by accident.
- Every public endpoint is visible in one config list for audit.
- Moving to `/api/v2` later means adding a second group, not editing every route file.
