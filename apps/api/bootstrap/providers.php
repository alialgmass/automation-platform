<?php

use App\Providers\AppServiceProvider;
use Modules\Core\Providers\CoreServiceProvider;
use Modules\Executions\Providers\ExecutionsServiceProvider;
use Modules\Organizations\Providers\OrganizationsServiceProvider;
use Modules\Support\Providers\SupportServiceProvider;
use Modules\Workflows\Providers\WorkflowsServiceProvider;
use Modules\Workspaces\Providers\WorkspacesServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    OrganizationsServiceProvider::class,
    WorkspacesServiceProvider::class,
    WorkflowsServiceProvider::class,
    ExecutionsServiceProvider::class,
    SupportServiceProvider::class,
];
