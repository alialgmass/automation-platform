<?php

namespace Modules\Core\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Support\Traits\Request\ValidationRequest;

/**
 * Base for every API Form Request: one per endpoint, named
 * <Action><Resource>Request (e.g. StoreWorkflowRequest), with snake_case
 * field names. Validation failures render as the standard 422 envelope.
 */
abstract class BaseRequest extends FormRequest
{
    use ValidationRequest;

    /**
     * Every endpoint states its own authorization rule, usually via a policy.
     */
    abstract public function authorize(): bool;

    /**
     * @return array<string, mixed>
     */
    abstract public function rules(): array;
}
