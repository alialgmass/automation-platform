# 0001: One error envelope for every API failure

- **Status:** Accepted
- **Date:** 2026-12-16

## Context

The API returned errors as `{ custom_code, status, message, body, info }` with numeric codes, and only some exceptions used that shape. Laravel's own responses for 409 and 500 errors, and its raw validation errors, came back in other shapes. Errors carried no request ID, so a client couldn't link a failure to the server logs.

## Decision

Every non-2xx API response is `{ "error": { "code", "message", "details", "request_id" } }`.

- `code` is a stable snake_case string (`validation_failed`, `not_found`, ...), not a number.
- `details` is always an object.
- Validation failures use 422, not 400.
- The Core exception handler does all the mapping. Domain code throws `ApiException` subclasses.
- Debug data appears only on 5xx responses in local with debug on.

Success responses keep their current shape for now.

## Consequences

- Clients handle errors with one code path.
- Clients that parsed `custom_code`, `status` or `info` on errors break. There were none at the time.
- Error responses and success responses now have different shapes until the success envelope is redesigned.
