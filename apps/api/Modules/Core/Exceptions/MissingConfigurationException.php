<?php

namespace Modules\Core\Exceptions;

use RuntimeException;

class MissingConfigurationException extends RuntimeException
{
    /**
     * @param  list<string>  $variables
     */
    public static function forVariables(array $variables): self
    {
        return new self(sprintf(
            'The application cannot boot. Missing required environment variables: %s. Copy .env.example to .env and fill them in.',
            implode(', ', $variables),
        ));
    }
}
