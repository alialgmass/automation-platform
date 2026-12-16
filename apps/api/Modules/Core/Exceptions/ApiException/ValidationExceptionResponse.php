<?php

namespace Modules\Core\Exceptions\ApiException;

class ValidationExceptionResponse extends ApiException
{
    public static function instance(array $errors): self
    {
        $exception = new self((string) (collect($errors)->first()[0] ?? 'Validation failed.'));
        $exception->setCustomBody($errors);

        return $exception;
    }

    public function getCustomMessage(): ?string
    {
        return $this->message;
    }

    public function getCustomBody(): ?array
    {
        return $this->customBody;
    }

    public function getCustomCode(): int
    {
        return 4000;
    }
}
