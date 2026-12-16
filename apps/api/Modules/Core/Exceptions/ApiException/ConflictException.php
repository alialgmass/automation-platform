<?php

namespace Modules\Core\Exceptions\ApiException;

class ConflictException extends ApiException
{
    protected int $status = 409;

    protected string $errorCode = 'conflict';

    protected string $defaultMessage = 'The request conflicts with the current state of the resource.';
}
