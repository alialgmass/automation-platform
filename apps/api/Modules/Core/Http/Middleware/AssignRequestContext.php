<?php

namespace Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives every request a request ID, shares it through the log context,
 * echoes it in the response, and writes one structured line per API request.
 */
class AssignRequestContext
{
    public const HEADER = 'X-Request-Id';

    private const VALID_REQUEST_ID = '/^[A-Za-z0-9-]{1,64}$/';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(true);

        Context::forget(['request_id', 'user_id', 'organization_id', 'workspace_id']);

        $requestId = $this->resolveRequestId($request);
        Context::add('request_id', $requestId);
        $request->headers->set(self::HEADER, $requestId);

        $response = $next($request);

        $response->headers->set(self::HEADER, $requestId);

        if ($request->is('api/*')) {
            $this->logRequest($request, $response, $startedAt);
        }

        return $response;
    }

    public static function currentRequestId(): ?string
    {
        $requestId = Context::get('request_id');

        return is_string($requestId) ? $requestId : null;
    }

    private function resolveRequestId(Request $request): string
    {
        $incoming = $request->headers->get(self::HEADER);

        if (is_string($incoming) && preg_match(self::VALID_REQUEST_ID, $incoming) === 1) {
            return $incoming;
        }

        return (string) Str::uuid();
    }

    private function logRequest(Request $request, Response $response, int $startedAt): void
    {
        Log::info('http.request', [
            'method' => $request->getMethod(),
            'path' => $request->path(),
            'route' => $request->route()?->getName(),
            'status' => $response->getStatusCode(),
            'duration_ms' => round((hrtime(true) - $startedAt) / 1_000_000, 2),
        ]);
    }
}
