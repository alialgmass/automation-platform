<?php

namespace Modules\Core\Exceptions\ApiException;

use Exception;
use Throwable;

/**
 * Base class for domain errors that should reach API clients as-is. The
 * exception handler renders it into the standard error envelope using its
 * status, code, message and details.
 */
abstract class ApiException extends Exception
{
    protected int $status = 400;

    protected string $errorCode = 'bad_request';

    protected string $defaultMessage = 'The request could not be processed.';

    /** @var array<string, mixed> */
    protected array $details = [];

    public function __construct(?string $message = null, ?Throwable $previous = null)
    {
        parent::__construct($message ?? $this->defaultMessage, 0, $previous);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return $this->details;
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public function withDetails(array $details): static
    {
        $this->details = array_merge($this->details, $details);

        return $this;
    }
}
