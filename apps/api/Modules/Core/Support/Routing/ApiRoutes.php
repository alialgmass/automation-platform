<?php

namespace Modules\Core\Support\Routing;

use Closure;
use Illuminate\Support\Facades\Route;

/**
 * The single place that decides how API routes are mounted: versioned under
 * /api/v1, named v1.*, and protected by authentication unless a route opts
 * out with Route::withoutMiddleware(ApiRoutes::AUTH_MIDDLEWARE) and is listed
 * in config('platform.public_routes').
 */
class ApiRoutes
{
    public const PREFIX = 'api/v1';

    public const NAME_PREFIX = 'v1.';

    public const AUTH_MIDDLEWARE = 'auth:sanctum';

    /**
     * @param  Closure|string  $routes  A route file path or a closure that registers routes.
     */
    public static function group(Closure|string $routes): void
    {
        Route::middleware(['api', self::AUTH_MIDDLEWARE])
            ->prefix(self::PREFIX)
            ->name(self::NAME_PREFIX)
            ->group($routes);
    }
}
