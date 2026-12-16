<?php

namespace Tests\Feature;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\File;
use Modules\Core\Exceptions\MissingConfigurationException;
use Tests\TestCase;

class RequiredConfigurationTest extends TestCase
{
    private ?string $temporaryEnvironmentPath = null;

    protected function tearDown(): void
    {
        if ($this->temporaryEnvironmentPath !== null) {
            File::deleteDirectory($this->temporaryEnvironmentPath);
        }

        parent::tearDown();
    }

    public function test_application_boots_from_env_example_once_the_key_is_generated(): void
    {
        $this->bootFreshApplication(['APP_KEY' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->addToAssertionCount(1);
    }

    public function test_application_refuses_to_boot_and_names_every_missing_variable(): void
    {
        try {
            $this->bootFreshApplication([
                'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
                'REDIS_HOST' => '',
                'RABBITMQ_HOST' => '',
            ]);
            $this->fail('The application booted with required variables missing.');
        } catch (MissingConfigurationException $exception) {
            $this->assertStringContainsString('RABBITMQ_HOST', $exception->getMessage());
            $this->assertStringContainsString('REDIS_HOST', $exception->getMessage());
            $this->assertStringNotContainsString('DB_HOST', $exception->getMessage());
        }
    }

    public function test_every_required_variable_is_documented_in_env_example(): void
    {
        $example = File::get(base_path('.env.example'));

        foreach (array_keys(config('platform.required_env')) as $name) {
            $this->assertMatchesRegularExpression("/^{$name}=/m", $example, "{$name} is missing from .env.example");
        }
    }

    /**
     * Boot a brand-new application from .env.example with the given overrides.
     *
     * @param  array<string, string>  $overrides
     */
    private function bootFreshApplication(array $overrides): Application
    {
        $lines = preg_split('/\R/', File::get(base_path('.env.example'))) ?: [];

        $lines = array_filter($lines, function (string $line) use ($overrides): bool {
            $name = strstr($line, '=', true);

            return $name === false || ! array_key_exists($name, $overrides);
        });

        foreach ($overrides as $name => $value) {
            $lines[] = "{$name}={$value}";
        }

        $this->temporaryEnvironmentPath = storage_path('framework/testing/env-'.uniqid());
        File::ensureDirectoryExists($this->temporaryEnvironmentPath);
        File::put($this->temporaryEnvironmentPath.'/.env', implode(PHP_EOL, $lines));

        /** @var Application $app */
        $app = require base_path('bootstrap/app.php');
        $app->useEnvironmentPath($this->temporaryEnvironmentPath);
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
