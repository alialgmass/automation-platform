<?php

namespace Modules\Core\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\Exceptions\ApiException\ApiException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler
{
    public const FORBIDDEN_CODE = 4031;

    public const NOT_FOUND_CODE = 4040;

    public function render(Throwable $e, Request $request): mixed
    {
        if (! $this->wantsEnvelope($request)) {
            return null;
        }

        if ($e instanceof ApiException) {
            return $e->toResponse();
        }

        if ($this->isForbidden($e)) {
            return $this->envelope(self::FORBIDDEN_CODE, $this->deliberateMessage($e) ?? 'Unauthorized.', 403);
        }

        if ($this->isNotFound($e)) {
            return $this->envelope(self::NOT_FOUND_CODE, $this->deliberateMessage($e) ?? 'Not found.', 404);
        }

        return null;
    }

    public function unauthenticated(AuthenticationException $exception, Request $request): JsonResponse|Response
    {
        return $this->wantsEnvelope($request)
            ? response()->json([
                'custom_code' => 4001,
                'status' => false,
                'message' => 'Unauthenticated.',
                'body' => [],
                'info' => 'from unauthenticated response in Handler',
            ], 401)
            : redirect()->guest('/login');
    }

    private function wantsEnvelope(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }

    private function isForbidden(Throwable $e): bool
    {
        return $e instanceof AuthorizationException
            || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 403);
    }

    private function isNotFound(Throwable $e): bool
    {
        return $e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException;
    }

    private function deliberateMessage(Throwable $e): ?string
    {
        $original = $e->getPrevious() ?? $e;

        if ($original instanceof AuthorizationException || $original instanceof ModelNotFoundException) {
            return null;
        }

        if (! $e instanceof HttpExceptionInterface) {
            return null;
        }

        $message = trim($e->getMessage());

        return $message === '' ? null : $message;
    }

    private function envelope(int $customCode, string $message, int $status): JsonResponse
    {
        return response()->json([
            'custom_code' => $customCode,
            'status' => false,
            'message' => $message,
            'body' => [],
            'info' => 'from Handler',
        ], $status);
    }
}
