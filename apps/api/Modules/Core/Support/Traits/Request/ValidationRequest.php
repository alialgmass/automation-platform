<?php

namespace Modules\Core\Support\Traits\Request;

trait ValidationRequest
{
    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_merge([], $this->attributesAction());
    }

    /**
     * @return array<string, string>
     */
    public function attributesAction(): array
    {
        return [];
    }
}
