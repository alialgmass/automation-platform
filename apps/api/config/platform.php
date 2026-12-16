<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Required Environment Variables
    |--------------------------------------------------------------------------
    |
    | Every variable listed here must resolve to a non-empty configuration
    | value, or the application refuses to boot. Keys are the environment
    | variable names; values are the configuration keys they populate. The
    | check reads configuration, so it keeps working with a cached config.
    |
    */

    'required_env' => [
        'APP_KEY' => 'app.key',
        'APP_URL' => 'app.url',
        'DB_CONNECTION' => 'database.default',
        'DB_HOST' => 'database.connections.pgsql.host',
        'DB_PORT' => 'database.connections.pgsql.port',
        'DB_DATABASE' => 'database.connections.pgsql.database',
        'DB_USERNAME' => 'database.connections.pgsql.username',
        'REDIS_HOST' => 'database.redis.default.host',
        'RABBITMQ_HOST' => 'services.rabbitmq.host',
    ],

    /*
    |--------------------------------------------------------------------------
    | Commands Exempt From The Check
    |--------------------------------------------------------------------------
    |
    | Console commands that must run before the environment is complete,
    | such as generating the application key or discovering packages
    | during "composer install".
    |
    */

    'required_env_exempt_commands' => [
        'key:generate',
        'package:discover',
        'vendor:publish',
        'config:clear',
        'cache:clear',
        'list',
        'help',
        'env',
    ],

    /*
    |--------------------------------------------------------------------------
    | Public API Routes
    |--------------------------------------------------------------------------
    |
    | Names of /api/v1 routes allowed to opt out of authentication with
    | Route::withoutMiddleware(ApiRoutes::AUTH_MIDDLEWARE). Keep this list
    | short (webhooks and the like); a test fails for any public route that
    | is not listed here.
    |
    */

    'public_routes' => [
        //
    ],

];
