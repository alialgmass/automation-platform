<?php

namespace Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds the authenticated user and the organization/workspace a request is
 * scoped to into the log context. Runs after authentication and route
 * model binding (see the middleware priority list in bootstrap/app.php).
 */
class AddRequestScopeContext
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null) {
            Context::add('user_id', (string) $user->getAuthIdentifier());
        }

        foreach (['organization', 'workspace'] as $parameter) {
            $identifier = $this->routeParameterIdentifier($request, $parameter);

            if ($identifier !== null) {
                Context::add("{$parameter}_id", $identifier);
            }
        }

        $workspace = $request->route('workspace');

        if (! Context::has('organization_id') && $workspace instanceof Model && $workspace->getAttribute('organization_id') !== null) {
            Context::add('organization_id', (string) $workspace->getAttribute('organization_id'));
        }

        return $next($request);
    }

    private function routeParameterIdentifier(Request $request, string $parameter): ?string
    {
        $value = $request->route($parameter);

        if ($value instanceof Model) {
            return (string) $value->getKey();
        }

        return is_scalar($value) ? (string) $value : null;
    }
}
