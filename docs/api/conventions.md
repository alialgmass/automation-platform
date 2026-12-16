# API conventions

## Base URL and versioning

Every endpoint lives under `/api/v1`, and its route name starts with `v1.`. A breaking change ships as `/api/v2`. The health check `/up` is unversioned and public.

## Authentication

Requests authenticate with a Sanctum bearer token:

```
Authorization: Bearer <token>
Accept: application/json
```

Every `/api/v1` route requires authentication unless it is explicitly public. Public routes (webhooks only) opt out with `Route::withoutMiddleware(ApiRoutes::AUTH_MIDDLEWARE)` and must be listed in `config/platform.php` under `public_routes`, or the test suite fails.

## Resource scoping

Child resources are nested under their parent, and the bindings are scoped:

```
GET /api/v1/workspaces/{workspace}/workflows
GET /api/v1/workspaces/{workspace}/workflows/{workflow}
```

Asking for a workflow that does not belong to the given workspace returns `404`.

## Requests

- JSON fields are `snake_case`, in requests and responses.
- Each endpoint that accepts input has one Form Request:
  - named `<Action><Resource>Request`, with `Index`, `Store`, `Show`, `Update` or `Destroy` as the action (for example `StoreWorkflowRequest`);
  - placed in the module's `Http/Requests` and extending `Modules\Core\Http\Requests\BaseRequest`;
  - implementing both `authorize()` (usually by asking a policy) and `rules()`.

## Request IDs

Every response carries an `X-Request-Id` header. If you send one that matches `[A-Za-z0-9-]{1,64}`, it is reused; otherwise the API generates a UUID. Quote it when reporting a problem: it appears in every error body and every log line for that request.

## Errors

Every non-2xx response has this shape:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "The given data was invalid.",
    "details": { "workflow_name": ["The workflow name field is required."] },
    "request_id": "6f1c0b9e-8a51-4a43-9a8e-2f0c7d0e4b11"
  }
}
```

| Field | Description |
|---|---|
| `code` | Stable, machine-readable string. Branch on this. |
| `message` | Human-readable summary. Can be shown to users. |
| `details` | Always an object. For `422` it maps each field to its messages. Otherwise it is usually empty. |
| `request_id` | Same value as the `X-Request-Id` response header. |

| Status | `code` | When |
|---|---|---|
| 401 | `unauthenticated` | Missing or invalid token |
| 403 | `forbidden` | Authenticated, but not allowed |
| 404 | `not_found` | Unknown route, or a resource that is missing or outside your scope |
| 405 | `method_not_allowed` | Wrong HTTP method for the route |
| 409 | `conflict` | The request conflicts with the current state (duplicate, stale update) |
| 422 | `validation_failed` | Input failed validation |
| 429 | `too_many_requests` | Rate limited. Honour `Retry-After`. |
| other 4xx | `http_error` | Any other client error |
| 5xx | `server_error` | Unexpected failure. The message is always generic. |

Stack traces never appear in responses, except in `details.debug` on 5xx errors when `APP_ENV=local` and `APP_DEBUG=true`.

### Raising errors from domain code

Throw a subclass of `Modules\Core\Exceptions\ApiException\ApiException`. It sets its own status, code and message, and can add details:

```php
throw (new ConflictException('A workflow with that name already exists.'))
    ->withDetails(['field' => 'name']);
```

ApiExceptions with a status below 500 are not reported to the error log. Everything else is.

## Success responses

Success responses currently use the `ApiResponse` trait on `ApiController` (`custom_code`, `status`, `message`, `body`, `info`). This shape will be redesigned in a later spec.
