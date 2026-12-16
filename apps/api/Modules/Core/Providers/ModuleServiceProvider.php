<?php

namespace Modules\Core\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Support\Routing\ApiRoutes;
use ReflectionClass;

/**
 * Base provider for domain modules. Mounts the module's Routes/api.php
 * through ApiRoutes (versioned and protected) and Routes/web.php under "web".
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadModuleRoutes();
    }

    protected function loadModuleRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        $api = $this->moduleDirectory().'/Routes/api.php';

        if (file_exists($api)) {
            ApiRoutes::group($api);
        }

        $web = $this->moduleDirectory().'/Routes/web.php';

        if (file_exists($web)) {
            Route::middleware('web')->group($web);
        }
    }

    protected function moduleDirectory(): string
    {
        return dirname((string) (new ReflectionClass(static::class))->getFileName(), 2);
    }
}
