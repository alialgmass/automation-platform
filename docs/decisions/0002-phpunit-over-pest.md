# 0002: Stay on PHPUnit instead of Pest

- **Status:** Accepted
- **Date:** 2026-12-16

## Context

TASK-009 suggested Pest for readability. The project already runs PHPUnit 12, its Unit and Feature suites and existing tests are written for PHPUnit, and project rules require approval for any new dependency.

## Decision

Keep PHPUnit 12. Feature tests extend `Tests\TestCase`, use `RefreshDatabase` on the Postgres test database, and name methods `test_<behaviour>`.

## Consequences

- No new dependency and no test rewrite.
- Tests are more verbose than Pest's `it()` style.
- If the team adopts Pest later, Pest runs PHPUnit tests unchanged, so the two can coexist during a migration.
