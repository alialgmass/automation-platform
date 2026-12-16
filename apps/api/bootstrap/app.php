<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Modules\Core\Exceptions\ApiException\ApiException;
use Modules\Core\Exceptions\Handler;
use Modules\Core\Http\Middleware\AddRequestScopeContext;
use Modules\Core\Http\Middleware\AssignRequestContext;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request): ?string => $request->is('api/*') ? null : '/login');
        $middleware->prepend(AssignRequestContext::class);
        $middleware->appendToGroup('api', AddRequestScopeContext::class);
        $middleware->appendToPriorityList(SubstituteBindings::class, AddRequestScopeContext::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReportWhen(fn (Throwable $e): bool => $e instanceof ApiException && $e->status() < 500);

        $exceptions->render(fn (Throwable $e, Request $request) => (new Handler)->render($e, $request));
    })->create();
