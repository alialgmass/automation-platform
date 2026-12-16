---
title: API foundation — environment, logging, routing, errors, validation, tests, README, Git, CI (TASK-004 → TASK-012)
labels: [ready-for-agent]
status: open
created: 2026-12-16
---

# API foundation — TASK-004 to TASK-012

## Problem Statement

The automation platform's Laravel API (`apps/api`) has a module layout (Core, Organizations, Workspaces, Workflows, Executions, Support) and a Postgres test database, but the groundwork around it is unfinished, so each new feature would have to make its own choices:

- `.env.example` is close to the Laravel default. It doesn't cover RabbitMQ, the Redis settings aren't checked, and nothing stops the app from booting with a variable missing. A new developer has to guess values or find out at runtime.
- Logs go to a file in plain text. Docker and log collectors can't parse them, and nothing ties a log line to a request, user, organization or workspace.
- Routing doesn't agree with itself. The root `routes/api.php` defines `/api/v1`, but each module's service provider mounts its routes under `/api` with no version and no auth. Nothing makes routes protected by default.
- Errors come in a legacy shape (`custom_code`, `status`, `message`, `body`, `info`) with numeric codes. Some exceptions (409, 500, raw Laravel validation) don't use it, errors carry no request ID, and nothing guarantees stack traces stay hidden outside local.
- There's no written convention for Form Requests or JSON field casing.
- The project has a Unit and a Feature PHPUnit suite, but no rule that every model has a factory and no confirmation that both suites pass on Postgres.
- The root README is empty, so nobody can onboard from it.
- There's no Git remote, no branch protection, no branch or commit convention, and the default branch is `master` while the project intends `main`.
- CI runs Pint and tests in separate workflows, has no PHPStan step, doesn't cache Composer, and nothing stops a red PR from being merged.

## Solution

One foundation pass that gives every later feature a predictable base:

- A complete, safe `.env.example` and a boot-time check that fails fast with one clear message listing every missing required variable.
- JSON logs to stdout. Every API request gets a request ID, and the log context carries the request, user, organization and workspace IDs.
- All API routes live under `/api/v1`. Each module owns its route file, and routes require authentication unless a route explicitly opts out (webhooks, health).
- One error envelope, `{ "error": { "code", "message", "details", "request_id" } }`, for every failure. Success responses keep their current shape.
- Written Form Request and snake_case conventions that all existing endpoints follow.
- PHPUnit (no Pest) with green Unit and Feature suites on Postgres, and a factory for every model.
- A short, accurate root README that is enough on its own to set up and run tests.
- Trunk-based Git conventions with Conventional Commits and a protected `main`.
- A single CI pipeline (dependencies → Pint → PHPStan → tests on Postgres) that is a required check on `main`.

## User Stories

### Environment (TASK-004)

1. As a new developer, I want to copy `.env.example` to `.env` and start the app without editing anything except generating the app key, so that I'm productive on day one.
2. As a new developer, I want every variable in `.env.example` grouped and commented (App, Database, Redis, RabbitMQ, Logging, Queue, Mail), so that I know what each one controls.
3. As a new developer, I want the default DB, Redis and RabbitMQ values to match the services in `docker-compose.yml`, so that the app connects to the local stack straight away.
4. As a developer, I want the app to refuse to boot when a required variable is missing, so that I find out about the misconfiguration right away instead of through a confusing runtime error.
5. As a developer, I want the boot failure to list every missing variable in one message, so that I can fix them all in one go.
6. As an operator, I want the same check to run in every environment, including production containers, so that a bad deploy fails its health check instead of serving errors.
7. As a security reviewer, I want `.env.example` to hold only local development values (no real keys, tokens or passwords), so that secrets never reach the repository.
8. As a security reviewer, I want `.env` and other secret files ignored by Git, so that nobody commits real secrets by accident.
9. As a developer running tests, I want the test environment to provide every required variable, so that the boot check never breaks the test suite.
10. As a CI maintainer, I want CI to build its environment from `.env.example`, so that a variable added to the check but left out of the example fails CI.

### Logging (TASK-005)

11. As an operator, I want logs written to stdout as one JSON object per line, so that Docker and log collectors can parse them without custom rules.
12. As an operator, I want every API request to produce at least one structured log line with method, path, status, duration and request ID, so that I can trace any request.
13. As an API client, I want to send an `X-Request-Id` header and have the API reuse it, so that I can correlate my logs with the server's.
14. As an API client, I want every response to carry an `X-Request-Id` header, generated if I didn't send one, so that I can quote it in a support ticket.
15. As an operator, I want an incoming request ID ignored and replaced when it's malformed or too long, so that clients can't inject junk into logs.
16. As an operator, I want the authenticated user's ID in the log context, so that I can see what a given user did.
17. As an operator, I want the organization ID and workspace ID in the log context whenever the request is scoped to them, so that I can filter logs by tenant.
18. As a developer, I want any log call I make during a request to pick up this context automatically, so that I never pass IDs by hand.
19. As a developer, I want the log level controlled by `LOG_LEVEL`, so that production can run at `info` and local at `debug`.
20. As a developer, I want logs that are readable locally and still JSON, so that the local and container setups don't drift apart.
21. As a security reviewer, I want passwords, tokens and authorization headers left out of request logs, so that logs don't leak secrets.

### Routing (TASK-006)

22. As an API client, I want every endpoint under `/api/v1`, so that future breaking changes can ship as `/api/v2` without breaking me.
23. As a module author, I want my module's routes in my module's own route file, mounted automatically under `/api/v1`, so that I don't edit a shared file for every endpoint.
24. As a security reviewer, I want every API route to require authentication unless it explicitly opts out, so that a forgotten middleware never exposes an endpoint.
25. As a module author, I want an explicit and searchable way to mark a route as public (for example a webhook receiver), so that public surface area is deliberate and easy to audit.
26. As an API client, I want workspace-scoped resources nested under their parent, such as `/api/v1/workspaces/{workspace}/workflows`, so that scope is clear from the URL.
27. As a developer, I want scoped route model binding, so that `/workspaces/A/workflows/B` returns 404 when workflow B doesn't belong to workspace A.
28. As a developer, I want every route named with a module prefix (for example `v1.workflows.index`), so that I can generate URLs with `route()`.
29. As a reviewer, I want `php artisan route:list --path=api` to show versioned, grouped, protected routes, so that I can audit the API surface at a glance.
30. As an operator, I want the `/up` health endpoint to stay public and outside the versioned API, so that load balancers can check it.

### Error format (TASK-007)

31. As an API client, I want every error response shaped as `{ "error": { "code", "message", "details", "request_id" } }`, so that I handle errors with one code path.
32. As an API client, I want `error.code` to be a stable, machine-readable string (for example `validation_failed`, `unauthenticated`, `forbidden`, `not_found`, `conflict`, `server_error`), so that I can branch on it without parsing the message.
33. As an API client, I want `error.message` to be a human-readable summary, so that I can show it to users.
34. As an API client, I want a 422 to put field errors in `error.details` keyed by snake_case field name, so that I can show errors next to form fields.
35. As an API client, I want a 401 when I'm unauthenticated, with a JSON error and not a redirect to `/login`, so that API clients behave correctly.
36. As an API client, I want a 403 when I'm authenticated but not allowed, so that I can tell "log in" apart from "you can't do this".
37. As an API client, I want a 404 for unknown routes and for missing or out-of-scope models, without the model class name leaking, so that internal structure stays hidden.
38. As an API client, I want a 409 when my request conflicts with the current state (for example a duplicate name or a stale update), so that I can resolve the conflict.
39. As an API client, I want a 500 with a generic message and the request ID, so that I can report the failure without seeing internals.
40. As an API client, I want other HTTP errors (405, 429 and so on) in the same envelope, so that there are no surprise shapes.
41. As a developer working locally, I want debug information (exception class, file, trace) in `error.details` only when the app is local with debug on, so that I can debug without exposing traces anywhere else.
42. As a developer, I want to throw a domain exception that carries its own code, status, message and details, so that domain errors don't need special handling in the exception handler.
43. As an operator, I want every 5xx logged with the request ID and the full exception, so that a client's request ID leads straight to the stack trace.
44. As an API client, I want `error.request_id` to equal the `X-Request-Id` response header, so that either one works for support.

### Request validation (TASK-008)

45. As a developer, I want one Form Request per endpoint that takes input, so that validation and authorization for that endpoint live in one place.
46. As a developer, I want Form Requests named `<Action><Resource>Request` (`StoreWorkflowRequest`, `UpdateWorkflowRequest`, `IndexWorkflowRequest`), so that I can find them by convention.
47. As a developer, I want Form Requests in their module's `Http/Requests` folder, extending the Core base request, so that validation failures always produce the standard 422 envelope.
48. As a security reviewer, I want the base request not to authorize every request by default, so that each endpoint has to state its authorization rule.
49. As an API client, I want every JSON request and response field in snake_case, so that the API is consistent.
50. As a new developer, I want these conventions written in the README, so that I follow them without asking.

### Test framework (TASK-009)

51. As a developer, I want PHPUnit 12 with separate Unit and Feature suites, so that fast logic tests and HTTP tests stay apart.
52. As a developer, I want feature tests to use `RefreshDatabase` against the dedicated Postgres test database, so that tests behave like production and never touch my development data.
53. As a developer, I want a factory for every Eloquent model, so that tests build valid data in one line.
54. As a developer, I want `php artisan test` to run both suites green locally once Postgres is up, so that I can trust a local run before pushing.
55. As a developer, I want PHPUnit's code-coverage source to include the `Modules` directory, so that coverage reflects where the domain code lives.
56. As a developer, I want the default scaffolding example tests replaced by meaningful tests, so that the suite only holds tests that protect behavior.

### README (TASK-010)

57. As a newcomer, I want the root README to explain the project's purpose in a few sentences, so that I know what I'm working on.
58. As a newcomer, I want a short architecture summary (monorepo layout, the Laravel API and its modules, the engines under `services/`, supporting infrastructure), so that I know where code lives.
59. As a newcomer, I want step-by-step local setup (prerequisites, start Docker services, copy the env file, install, generate the key, migrate), so that I can run the app from the README alone.
60. As a newcomer, I want to know how to run tests, Pint and PHPStan locally, so that I can reproduce CI.
61. As a newcomer, I want links to `docs/` (api, architecture, database, decisions), so that I know where deeper docs go.
62. As a newcomer, I want the API conventions (versioning, error envelope, Form Requests, snake_case) and contribution conventions (branching, commits) summarized or linked, so that my first PR follows them.

### Git conventions (TASK-011)

63. As a team member, I want trunk-based development on `main` with short-lived branches named `<type>/TASK-<id>-<slug>` (for example `feature/TASK-044-workflow-create`), so that work stays small and traceable to its task.
64. As a team member, I want Conventional Commits (`feat:`, `fix:`, `chore:`, `docs:`, `test:`, `refactor:`, `ci:`), so that history is readable and changelogs can be generated.
65. As a maintainer, I want direct pushes to `main` blocked, so that every change goes through review.
66. As a maintainer, I want merging into `main` to require a pull request with the CI check passing, so that `main` stays green.
67. As a maintainer, I want the local default branch renamed from `master` to `main`, so that local and remote agree.

### CI (TASK-012)

68. As a maintainer, I want CI to run on every pull request to `main` and on pushes to `main`, so that every change is checked.
69. As a maintainer, I want CI to install dependencies, check Pint style, run PHPStan, then run the test suite against a Postgres service container, so that style, types and behavior are all checked.
70. As a maintainer, I want Composer dependencies cached between runs, so that CI stays fast.
71. As a maintainer, I want a PR with a failing test, a Pint error or a PHPStan error to be blocked from merging, so that `main` never regresses.
72. As a maintainer, I want one stable, required status check name, so that branch protection doesn't break when jobs are renamed.
73. As a maintainer, I want CI to build its environment from `.env.example` the same way a developer does, so that the documented setup is tested on every PR.

## Implementation Decisions

### Environment and fail-fast boot (TASK-004)

- `.env.example` is rewritten into commented groups: App (`APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`), Logging (`LOG_CHANNEL`, `LOG_LEVEL`), Database (`DB_*`, `DB_TEST_DATABASE`), Redis (`REDIS_CLIENT`, `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`), RabbitMQ (`RABBITMQ_HOST`, `RABBITMQ_PORT`, `RABBITMQ_USER`, `RABBITMQ_PASSWORD`, `RABBITMQ_VHOST`), Queue, Cache, Session and Mail. Unused defaults (Memcached, AWS, Vite) are removed unless something uses them.
- Defaults match the local Docker services. `docker-compose.yml` gains Redis and RabbitMQ services (the `infrastructure/rabbitmq` folder already exists), so that the Redis and RabbitMQ defaults point at something real.
- RabbitMQ in this spec is configuration only: a `rabbitmq` config entry that reads the variables. No queue driver or messaging code is added, and no new Composer dependency.
- `APP_NAME` gets a project-specific default instead of `Laravel`.
- The required variables are declared once, as a list in Core config. The Core service provider checks them at boot. If any are missing or empty, it throws one exception whose message names all of them. The minimum set: `APP_KEY`, `APP_URL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `REDIS_HOST`, `RABBITMQ_HOST`.
- The check reads the resolved configuration values, not `env()` directly, so it keeps working when config is cached in production.
- `APP_KEY` stays empty in `.env.example`. The documented setup step `php artisan key:generate` fills it. The boot check must not stop `key:generate` itself from running (artisan key generation is exempt from the check).
- `.gitignore` is confirmed to cover `.env`, `.env.*` except `.env.example`, and `auth.json`.

### Structured logging and request context (TASK-005)

- A new `stdout_json` log channel writes to `php://stdout` with Monolog's JSON formatter. It becomes the default `LOG_CHANNEL` in `.env.example`. The file channels stay available.
- A Core `AssignRequestContext` middleware is added to the `api` middleware group. It runs first and:
  - takes `X-Request-Id` from the request if it matches a safe pattern (alphanumerics, dashes, up to 64 characters), otherwise generates a UUID;
  - stores the request ID in Laravel's `Context` facade, so that every log record during the request and every queued job dispatched from it carry it;
  - sets the `X-Request-Id` response header;
  - after authentication resolves, adds `user_id`; when the route has a `workspace` or `organization` parameter, adds `workspace_id` / `organization_id` (for a workspace, also its organization when the model exposes one).
- Because organization and workspace models don't exist yet, the middleware reads the IDs from route parameters (bound model key or raw value), so that it works now and once the models land.
- A Core `LogRequest` terminable middleware writes one `info` line per API request: method, path, route name, status, duration in ms. Bodies and headers are not logged.
- The request ID is reachable through one accessor (on `Context`), and the error envelope reads it from there.

### Routing (TASK-006)

- Module route registration is centralized. A Core helper (or a shared base module service provider) mounts each module's `Routes/api.php` under the prefix `api/v1`, the name prefix `v1.`, and the middleware `api` + `auth:sanctum`. Module providers stop registering routes themselves with an unversioned `api` prefix.
- The root `routes/api.php` stays the place for cross-module v1 routes and uses the same protected group.
- Public routes opt out explicitly with `withoutMiddleware('auth:sanctum')`, kept in a clearly labeled public group inside the module route file. Only webhooks and similar endpoints may do this.
- Nested resources use `Route::apiResource('workspaces.workflows', …)->scoped()` (shallow where it makes sense), so that child bindings are scoped to the parent.
- Route names follow `v1.<resource>.<action>`.
- `/up` stays outside `/api/v1` and stays public.
- Sanctum's `auth:sanctum` is the default guard for the API (Sanctum and the personal access tokens migration are already present).

### Error envelope (TASK-007)

The envelope for every non-2xx API response:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "The given data was invalid.",
    "details": { "name": ["The name field is required."] },
    "request_id": "01JF..."
  }
}
```

- `code` is a lowercase snake_case string. The numeric `custom_code` values (4000, 4001, 4031, 4040) are removed from errors.
- `details` is always present: an object for validation (field to list of messages), an object or empty object otherwise.
- The mapping, done in the Core exception handler for any request under `api/*` or expecting JSON:

| Exception | Status | code |
|---|---|---|
| Validation failure (Form Request or `ValidationException`) | 422 | `validation_failed` |
| `AuthenticationException` | 401 | `unauthenticated` |
| `AuthorizationException`, any 403 HTTP exception | 403 | `forbidden` |
| `ModelNotFoundException`, `NotFoundHttpException` | 404 | `not_found` |
| Core `ConflictException` (new `ApiException` subtype), any 409 HTTP exception | 409 | `conflict` |
| `MethodNotAllowedHttpException` | 405 | `method_not_allowed` |
| `ThrottleRequestsException` | 429 | `too_many_requests` |
| Other `HttpExceptionInterface` | its status | `http_error` |
| `ApiException` subtypes | their status | their own code |
| Anything else | 500 | `server_error` |

- Validation becomes 422 (it is 400 today).
- `ApiException` is reshaped: each subtype defines its HTTP status, string code, message and details, and the handler renders it. The `info` field and the `toResponse()` that builds the legacy shape go away. `ValidationExceptionResponse` is replaced by the standard mapping (or kept as a thin `ApiException` that produces `validation_failed`).
- 404 messages never include model class names. 500 messages are always generic ("Server error.").
- Debug data (exception class, message, file, line, trace) goes in `details.debug` only when `APP_ENV=local` and `APP_DEBUG=true`.
- 5xx exceptions are still reported through the logger with the request context. 4xx stay unreported.
- Unauthenticated API requests never redirect to `/login`.
- The success envelope from the `ApiResponse` trait is unchanged in this spec.

### Request validation conventions (TASK-008)

- One Form Request per endpoint that accepts input, named `<Action><Resource>Request` with Laravel resource verbs: `Index`, `Store`, `Show` (only when it has query input), `Update`, `Destroy`. They live in the module's `Http/Requests` folder.
- All Form Requests extend the Core `BaseRequest`. The base `authorize()` no longer returns `true` by default: subclasses must implement it, usually by delegating to a policy.
- Request and response JSON fields are snake_case. Validation error keys in `details` are the snake_case input field names.
- There are no feature endpoints with input yet, so "existing endpoints follow them" is met by the Core base classes following the rules and by any endpoints added in this spec (none planned beyond test fixtures).

### Test framework (TASK-009)

- The project stays on PHPUnit 12. Pest is not adopted, so there are no dependency changes.
- Unit and Feature suites stay as configured. The PHPUnit `<source>` gains the `Modules` directory.
- Feature tests use `RefreshDatabase` against the existing `pgsql_testing` connection.
- Every model has a factory. Today that is only `User`, and new models from later tasks must ship with one.
- The scaffolding `ExampleTest` files are replaced by the tests from this spec.
- Test-only routes needed to exercise the error envelope (for example a route that throws a conflict or a generic exception) are registered from within the tests, not in production route files.

### README (TASK-010)

- The root README is short (one screen per section at most): Purpose, Architecture, Local setup, Running tests and quality checks, Conventions (API and Git), Docs links. `apps/api/README.md` keeps API-specific detail or links back to the root.

### Git conventions (TASK-011)

- The local branch `master` is renamed to `main`. A GitHub remote is required, and creating it is a manual prerequisite outside the agent's reach.
- Branch names: `<type>/TASK-<id>-<short-slug>`, with type one of `feature`, `fix`, `chore`, `docs`, `refactor`, `test`, `ci`.
- Commits follow Conventional Commits, optionally scoped by module (`feat(workflows): …`).
- `main` protection (a GitHub ruleset or branch protection): require a pull request, require the CI status check to pass, block force pushes and deletions. Applying it is a manual step (or a `gh api` call run by someone with admin rights), documented in the README.
- No commit-lint tooling or Git hooks are added (that would be a new dependency).

### CI (TASK-012)

- `lint.yml` and `tests.yml` merge into one `ci` workflow. Triggers: `pull_request` to `main`, `push` to `main`. The `master` and `develop` triggers are removed.
- Steps: checkout, set up PHP 8.3 with the `pdo_pgsql` and `redis` extensions, restore the Composer cache (keyed on `composer.lock`), `composer install`, Pint in test mode, PHPStan using `phpstan.neon.dist`, copy `.env.example`, generate the key, create the test database, `php artisan test --compact`.
- Postgres runs as a service container, as today.
- A final aggregate job with a stable name (`ci`) depends on all the others and is the single required status check.
- The PHPStan baseline/level is whatever `phpstan.neon.dist` sets. It has to pass on the current code before the check becomes required.

## Testing Decisions

- Good tests here check external behavior: HTTP status, the JSON envelope, response headers, emitted log records, and whether the app boots. They don't assert on private methods, class names or internal call order, so the handler and middleware can be refactored freely.
- **Main seam: HTTP feature tests through the real kernel.** They send requests to `/api/v1/...` routes and assert on status, body and headers. This one seam covers TASK-005, TASK-006 and TASK-007:
  - one test per status (401, 403, 404, 405, 409, 422, 500) asserting the exact envelope keys, the `error.code` value, and `error.request_id` equal to the `X-Request-Id` header;
  - a 404 for an out-of-scope nested binding (a workflow under the wrong workspace), once models exist; until then, unknown route and missing model;
  - 500 with `APP_DEBUG=false` → no `debug` key, no trace text in the body; 500 in local + debug → `details.debug` present;
  - an incoming valid `X-Request-Id` is echoed back, a malformed one is replaced;
  - a request produces a log record carrying `request_id` (and `user_id` when authenticated, `workspace_id` when the route is workspace-scoped). The log channel is swapped for a test handler and records are asserted, not stdout;
  - an unauthenticated request to a module route returns 401 JSON, not a redirect.
- **Route-protection test:** iterate the registered routes and assert that every route under `api/v1` either has `auth:sanctum` or is on an explicit public allow-list. This keeps "protected by default" true as modules grow.
- **Boot check test:** boot the application with a required variable cleared and assert it fails with a message naming that variable. Then boot with everything present and assert it succeeds.
- **Logging config test:** the `stdout_json` channel uses the JSON formatter and writes to stdout.
- No unit tests on the exception handler or middleware internals. The feature seam covers them.
- Prior art: `tests/Feature/DatabaseConfigurationTest.php` (feature test with `RefreshDatabase` on the Postgres test DB, using the `User` factory) shows the structure, naming (`test_*` snake_case methods) and base `Tests\TestCase` to follow.
- TASK-008, TASK-010 and TASK-011 are documentation and process. They are verified by review, and TASK-011 by attempting a direct push to `main` after protection is applied.
- TASK-012 is verified by a throwaway PR with a deliberate Pint error and another with a failing test: both must be blocked.

## Out of Scope

- Redesigning the success response envelope (`ApiResponse` trait). That is a separate spec.
- Building Organization, Workspace, Workflow or Execution models, controllers or endpoints beyond what tests need.
- Any RabbitMQ client, queue driver or messaging code. Only its env variables, config and Docker service are in scope.
- Switching to Pest, or adding any new Composer or npm dependency.
- Commit-lint, Husky or other local Git hook tooling.
- Log shipping, collectors, dashboards or alerting (`infrastructure/monitoring`).
- Deployment pipelines, Docker image publishing and release automation.
- API documentation generation (OpenAPI).
- The services under `services/` (computation-engine, execution-engine) and `packages/contracts`.

## Further Notes

- **Manual prerequisites:** creating the GitHub remote, pushing `main`, and applying branch protection need a person with repository admin rights. The agent should prepare the documented commands and stop there.
- **Ordering:** TASK-005 (request ID) comes before TASK-007 (the envelope needs `request_id`). TASK-006 comes before TASK-007's tests (they need `/api/v1` routes). TASK-012 needs PHPStan passing on current code before the check is made required. TASK-010 comes last so the README describes what actually exists.
- **Breaking change:** dropping `custom_code`/`status`/`info` from error responses breaks any client that parses them. There are no consumers yet, so this is the cheapest moment to do it.
- The working tree has uncommitted Postgres and Sanctum setup (TASK-003 area). This spec assumes that work is committed first.
- Suggested split into PRs, matching the task IDs: TASK-004, TASK-005 + TASK-006, TASK-007, TASK-008 + TASK-009, TASK-012, TASK-011, TASK-010.
