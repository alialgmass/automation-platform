<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tests_use_separate_postgres_database(): void
    {
        $this->assertSame('pgsql_testing', config('database.default'));
        $this->assertSame('automation_platform_test', config('database.connections.pgsql_testing.database'));
        $this->assertNotSame(
            config('database.connections.pgsql.database'),
            config('database.connections.pgsql_testing.database'),
        );
    }

    public function test_users_use_ulid_primary_keys(): void
    {
        $user = User::factory()->create();
        $userId = (string) $user->getKey();

        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $userId);
        $this->assertDatabaseHas('users', ['id' => $userId]);
    }
}
