<?php

namespace Modules\Core\Http\Controllers\Api;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Support\Str;
use Modules\Core\Http\Controllers\BaseController;
use Modules\Core\Support\Api\ApiResponse;
use Modules\Core\Support\Traits\AuthorizesRequests;

class ApiController extends BaseController
{
    use ApiResponse;
    use AuthorizesRequests;
    use DispatchesJobs;
    use ValidatesRequests;

    /** @var array<string, string> */
    public static array $orderBy = ['id' => 'desc'];

    public static ?string $model = null;

    protected ?int $perPage = 10;

    protected ?Authenticatable $user = null;

    protected bool $pagination = true;

    public function __construct()
    {
        $this->user = auth()->user();

        if (static::$model) {
            $this->authorizeResource(static::$model, Str::snake(class_basename(static::$model)));
        }
    }

    public static function label(): string
    {
        return Str::plural(Str::title(Str::snake(class_basename(static::class), ' ')));
    }

    public static function singularLabel(): string
    {
        return Str::singular(Str::title(Str::snake(class_basename(static::class), ' ')));
    }
}
