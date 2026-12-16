<?php

namespace Modules\Core\Support\Configuration;

use Illuminate\Contracts\Config\Repository;
use Modules\Core\Exceptions\MissingConfigurationException;

class RequiredConfiguration
{
    public function __construct(private readonly Repository $config) {}

    /**
     * @throws MissingConfigurationException
     */
    public function assertPresent(): void
    {
        $missing = $this->missing();

        if ($missing !== []) {
            throw MissingConfigurationException::forVariables($missing);
        }
    }

    /**
     * @return list<string>
     */
    public function missing(): array
    {
        /** @var array<string, string> $required */
        $required = $this->config->get('platform.required_env', []);

        $missing = [];

        foreach ($required as $variable => $configKey) {
            $value = $this->config->get($configKey);

            if ($value === null || (is_string($value) && trim($value) === '')) {
                $missing[] = $variable;
            }
        }

        return $missing;
    }

    public function isExemptCommand(?string $command): bool
    {
        if ($command === null) {
            return false;
        }

        /** @var list<string> $exempt */
        $exempt = $this->config->get('platform.required_env_exempt_commands', []);

        return in_array($command, $exempt, true);
    }
}
