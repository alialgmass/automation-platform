<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.3
- laravel/framework (LARAVEL) - v13
- laravel/prompts (PROMPTS) - v0
- laravel/sanctum (SANCTUM) - v4
- laravel/pint (PINT) - v1
- larastan/larastan (LARASTAN) - v3
- phpunit/phpunit (PHPUNIT) - v12

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- This repository is a monorepo. The Laravel API lives in `apps/api/`.
- Domain code is organized as modules under `apps/api/Modules/<Name>/` (Providers, Routes, etc.). Register new module service providers in `apps/api/bootstrap/providers.php`.
- Shared API base classes live in `apps/api/Modules/Core/` (ApiController, BaseRequest, ApiResponse envelope, ApiException/Handler).
- Stick to the existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

## Laravel Boost

- Laravel Boost is an MCP server with tools designed specifically for this application. Use them when available.
- Use `search-docs` before making code changes. Pass a `packages` array to scope results. Do not add package names to queries.
- Use `database-query` for read-only DB queries and `database-schema` before writing migrations or models.
- Run Artisan from `apps/api/` (e.g. `php apps/api/artisan route:list --path=api`). Use `--no-interaction`.

=== php rules ===

## PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion in `__construct()`. Do not allow empty `__construct()` methods with zero parameters.
- Always use explicit return type declarations for methods and functions, and type hints for parameters.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for very complex logic.
- Add useful array shape type definitions in PHPDoc blocks when appropriate.

=== laravel/core rules ===

## Do Things the Laravel Way

- Use `php artisan make:` commands to create new files. Pass `--no-interaction` and the right options.
- When creating models, create useful factories and seeders too.
- For APIs, default to Eloquent API Resources and API versioning unless existing routes show a different convention.
- Use named routes and `route()` for URL generation.
- In tests, use model factories and follow existing Faker conventions (`$this->faker` vs `fake()`).

=== pint/core rules ===

## Laravel Pint

- After modifying PHP files, run `vendor/bin/pint --dirty --format agent` from `apps/api/` before finalizing.

=== phpunit/core rules ===

## PHPUnit

- Tests use PHPUnit. Create tests with `php artisan make:test --phpunit <name>` (`--unit` for unit tests).
- Every change must be programmatically tested. Run the affected tests, then ask before running the full suite.
- Run minimal tests with `--compact` and a filter/filename.
- Do not remove tests without approval.

=== tests rules ===

## Test Enforcement

- Every change must be tested. Write or update a test, then run it.
- Run the minimum number of tests needed: `php artisan test --compact --filter=...` from `apps/api/`.

</laravel-boost-guidelines>
