<?php

namespace Modules\Core\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Core\Exceptions\ApiException\ApiException;
use Modules\Core\Http\Middleware\AssignRequestContext;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders every API failure as:
 * { "error": { "code", "message", "details", "request_id" } }
 *
 * Debug details (details.debug) are added to 5xx responses only, and only
 * when APP_ENV=local and APP_DEBUG=true.
 */
class Handler
{
    /** @var array<int, string> */
    private const CODES_BY_STATUS = [
        401 => 'unauthenticated',
        403 => 'forbidden',
        404 => 'not_found',
        405 => 'method_not_allowed',
        409 => 'conflict',
        422 => 'validation_failed',
        429 => 'too_many_requests',
    ];

    public function render(Throwable $e, Request $request): ?Response
    {
        if (! $this->wantsEnvelope($request)) {
            return null;
        }

        $error = $this->describe($e);

        if ($error['status'] >= 500 && $this->shouldExposeDebugDetails()) {
            $error['details']['debug'] = $this->debugDetails($e);
        }

        return new JsonResponse([
            'error' => [
                'code' => $error['code'],
                'message' => $error['message'],
                'details' => (object) $error['details'],
                'request_id' => AssignRequestContext::currentRequestId(),
            ],
        ], $error['status'], $error['headers']);
    }

    private function wantsEnvelope(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }

    /**
     * @return array{status: int, code: string, message: string, details: array<string, mixed>, headers: array<string, string>}
     */
    private function describe(Throwable $e): array
    {
        if ($e instanceof ApiException) {
            return $this->error($e->status(), $e->errorCode(), $e->getMessage(), $e->details());
        }

        if ($e instanceof ValidationException) {
            return $this->error(422, 'validation_failed', 'The given data was invalid.', $e->errors());
        }

        if ($e instanceof AuthenticationException) {
            return $this->error(401, 'unauthenticated', 'Unauthenticated.');
        }

        if ($e instanceof HttpExceptionInterface) {
            return $this->describeHttpException($e);
        }

        return $this->error(500, 'server_error', 'Server error.');
    }

    /**
     * @return array{status: int, code: string, message: string, details: array<string, mixed>, headers: array<string, string>}
     */
    private function describeHttpException(HttpExceptionInterface $e): array
    {
        $status = $e->getStatusCode();
        /** @var array<string, string> $headers */
        $headers = $e->getHeaders();

        if ($status >= 500) {
            return $this->error($status, 'server_error', 'Server error.', headers: $headers);
        }

        $code = self::CODES_BY_STATUS[$status] ?? 'http_error';

        return $this->error($status, $code, $this->clientMessage($e, $status), headers: $headers);
    }

    /**
     * Keep messages written on purpose (abort(409, '...'), policy denials);
     * fall back to the generic status text for anything framework-generated.
     */
    private function clientMessage(HttpExceptionInterface $e, int $status): string
    {
        $original = $e->getPrevious();
        $generic = Response::$statusTexts[$status] ?? 'Error';

        if ($status === 404) {
            return 'Not found.';
        }

        if ($original instanceof AuthorizationException) {
            return $original->getMessage() !== '' ? $original->getMessage() : 'This action is unauthorized.';
        }

        $message = trim($e->getMessage());

        return $original === null && $message !== '' ? $message : $generic.'.';
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  array<string, string>  $headers
     * @return array{status: int, code: string, message: string, details: array<string, mixed>, headers: array<string, string>}
     */
    private function error(int $status, string $code, string $message, array $details = [], array $headers = []): array
    {
        return compact('status', 'code', 'message', 'details', 'headers');
    }

    private function shouldExposeDebugDetails(): bool
    {
        return app()->isLocal() && config('app.debug') === true;
    }

    /**
     * @return array{exception: class-string, message: string, file: string, line: int, trace: list<string>}
     */
    private function debugDetails(Throwable $e): array
    {
        $original = $e->getPrevious() ?? $e;

        return [
            'exception' => $original::class,
            'message' => $original->getMessage(),
            'file' => $original->getFile(),
            'line' => $original->getLine(),
            'trace' => array_slice(explode("\n", $original->getTraceAsString()), 0, 20),
        ];
    }
}
