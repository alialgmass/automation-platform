<?php

namespace Modules\Core\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Core\Support\Configuration\RequiredConfiguration;
use Modules\Core\Support\Routing\ApiRoutes;
use Symfony\Component\Console\Input\ArgvInput;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->assertRequiredConfiguration();
        $this->loadApiRoutes();
    }

    private function assertRequiredConfiguration(): void
    {
        $requiredConfiguration = $this->app->make(RequiredConfiguration::class);

        if ($this->app->runningInConsole() && $requiredConfiguration->isExemptCommand($this->consoleCommand())) {
            return;
        }

        $requiredConfiguration->assertPresent();
    }

    private function loadApiRoutes(): void
    {
        if (! $this->app->routesAreCached()) {
            ApiRoutes::group(base_path('routes/api.php'));
        }
    }

    private function consoleCommand(): ?string
    {
        return (new ArgvInput)->getFirstArgument();
    }
}
