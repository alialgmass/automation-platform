<?php

namespace Modules\Workspaces\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class WorkspacesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $api = __DIR__.'/../Routes/api.php';
        if (file_exists($api)) {
            Route::middleware('api')->prefix('api')->group($api);
        }

        $web = __DIR__.'/../Routes/web.php';
        if (file_exists($web)) {
            Route::middleware('web')->group($web);
        }
    }
}
