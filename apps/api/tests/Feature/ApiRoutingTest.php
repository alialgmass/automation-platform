<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Modules\Core\Support\Routing\ApiRoutes;
use Tests\TestCase;

class ApiRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_versioned_api_route_requires_authentication_unless_allow_listed_as_public(): void
    {
        $publicRoutes = config('platform.public_routes');

        $unprotected = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RouteDefinition $route): bool => str_starts_with($route->uri(), 'api/'))
            ->reject(fn (RouteDefinition $route): bool => $this->requiresAuthentication($route))
            ->reject(fn (RouteDefinition $route): bool => in_array($route->getName(), $publicRoutes, true))
            ->map(fn (RouteDefinition $route): string => implode('|', $route->methods()).' '.$route->uri())
            ->values()
            ->all();

        $this->assertSame([], $unprotected, 'These API routes are public but not on the platform.public_routes allow-list.');
    }

    public function test_every_api_route_is_versioned_and_named(): void
    {
        $this->registerModuleRoutes();

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/')) {
                continue;
            }

            $this->assertStringStartsWith('api/v1/', $route->uri());
            $this->assertStringStartsWith('v1.', (string) $route->getName(), "{$route->uri()} has no v1.* name");
        }
    }

    public function test_module_routes_are_versioned_protected_and_can_opt_out(): void
    {
        $this->registerModuleRoutes();

        $this->assertSame(url('api/v1/widgets'), route('v1.widgets.index'));
        $this->assertSame(url('api/v1/workspaces/ws-1/widgets'), route('v1.workspaces.widgets.index', ['workspace' => 'ws-1']));

        $this->getJson('api/v1/widgets')->assertUnauthorized();
        $this->getJson('api/v1/workspaces/ws-1/widgets')->assertUnauthorized();
        $this->postJson('api/v1/webhooks/widgets')->assertOk();

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('api/v1/widgets')->assertOk();
        $this->getJson('api/v1/workspaces/ws-1/widgets')->assertOk()->assertJson(['workspace' => 'ws-1']);
    }

    public function test_unversioned_api_paths_do_not_exist(): void
    {
        $this->registerModuleRoutes();

        $this->getJson('api/widgets')->assertNotFound();
    }

    public function test_health_check_stays_public_and_unversioned(): void
    {
        $this->get('/up')->assertOk();
    }

    private function registerModuleRoutes(): void
    {
        ApiRoutes::group(function (): void {
            Route::get('widgets', fn () => ['ok' => true])->name('widgets.index');
            Route::get('workspaces/{workspace}/widgets', fn (string $workspace) => ['workspace' => $workspace])
                ->name('workspaces.widgets.index');

            Route::withoutMiddleware(ApiRoutes::AUTH_MIDDLEWARE)->group(function (): void {
                Route::post('webhooks/widgets', fn () => ['received' => true])->name('webhooks.widgets');
            });
        });

        Route::getRoutes()->refreshNameLookups();
    }

    private function requiresAuthentication(RouteDefinition $route): bool
    {
        return in_array(ApiRoutes::AUTH_MIDDLEWARE, $route->gatherMiddleware(), true)
            && ! in_array(ApiRoutes::AUTH_MIDDLEWARE, $route->excludedMiddleware(), true);
    }
}
