<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Modules\Core\Exceptions\ApiException\ConflictException;
use Modules\Core\Http\Requests\BaseRequest;
use Modules\Core\Support\Routing\ApiRoutes;
use RuntimeException;
use Tests\TestCase;

class ApiErrorEnvelopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ApiRoutes::group(function (): void {
            Route::get('_test/protected', fn () => ['ok' => true])->name('test.protected');

            Route::withoutMiddleware(ApiRoutes::AUTH_MIDDLEWARE)->group(function (): void {
                Route::get('_test/forbidden', fn () => throw new AuthorizationException)->name('test.forbidden');
                Route::get('_test/policy-denied', fn () => throw new AuthorizationException('Only workspace owners can do that.'))->name('test.policy');
                Route::get('_test/missing-model', fn () => User::query()->findOrFail('01JF0000000000000000000000'))->name('test.missing');
                Route::get('_test/conflict', fn () => throw new ConflictException('A workflow with that name already exists.'))->name('test.conflict');
                Route::get('_test/aborted-conflict', fn () => abort(409))->name('test.aborted-conflict');
                Route::post('_test/validated', fn (StoreWidgetTestRequest $request) => $request->validated())->name('test.validated');
                Route::post('_test/inline-validation', fn () => validator(request()->all(), ['workflow_name' => 'required'])->validate())->name('test.inline');
                Route::post('_test/unauthorized-request', fn (UnauthorizedWidgetTestRequest $request) => [])->name('test.unauthorized');
                Route::get('_test/throttled', fn () => throw new ThrottleRequestsException('Too Many Attempts.', null, ['Retry-After' => 30]))->name('test.throttled');
                Route::get('_test/boom', fn () => throw new RuntimeException('database password is hunter2'))->name('test.boom');
            });
        });

        Route::getRoutes()->refreshNameLookups();
        Route::getRoutes()->refreshActionLookups();
    }

    public function test_401_when_unauthenticated(): void
    {
        $response = $this->getJson('api/v1/_test/protected');

        $this->assertErrorEnvelope($response, 401, 'unauthenticated');
    }

    public function test_401_is_json_even_without_an_accept_header(): void
    {
        $response = $this->get('api/v1/_test/protected');

        $this->assertErrorEnvelope($response, 401, 'unauthenticated');
    }

    public function test_403_when_not_allowed(): void
    {
        $this->assertErrorEnvelope($this->getJson('api/v1/_test/forbidden'), 403, 'forbidden');
    }

    public function test_403_keeps_a_deliberate_policy_message(): void
    {
        $response = $this->getJson('api/v1/_test/policy-denied');

        $this->assertErrorEnvelope($response, 403, 'forbidden');
        $response->assertJsonPath('error.message', 'Only workspace owners can do that.');
    }

    public function test_403_when_a_form_request_denies_authorization(): void
    {
        $this->assertErrorEnvelope($this->postJson('api/v1/_test/unauthorized-request'), 403, 'forbidden');
    }

    public function test_404_for_an_unknown_route(): void
    {
        $this->assertErrorEnvelope($this->getJson('api/v1/does-not-exist'), 404, 'not_found');
    }

    public function test_404_for_a_missing_model_without_leaking_the_model_class(): void
    {
        $response = $this->getJson('api/v1/_test/missing-model');

        $this->assertErrorEnvelope($response, 404, 'not_found');
        $this->assertStringNotContainsString('App\\Models', $response->getContent() ?: '');
        $this->assertStringNotContainsString('User', $response->getContent() ?: '');
    }

    public function test_405_for_a_wrong_method(): void
    {
        $this->assertErrorEnvelope($this->deleteJson('api/v1/_test/conflict'), 405, 'method_not_allowed');
    }

    public function test_409_for_a_conflict_exception(): void
    {
        $response = $this->getJson('api/v1/_test/conflict');

        $this->assertErrorEnvelope($response, 409, 'conflict');
        $response->assertJsonPath('error.message', 'A workflow with that name already exists.');
    }

    public function test_409_for_an_aborted_request(): void
    {
        $this->assertErrorEnvelope($this->getJson('api/v1/_test/aborted-conflict'), 409, 'conflict');
    }

    public function test_422_puts_snake_case_field_errors_in_details(): void
    {
        $response = $this->postJson('api/v1/_test/validated', ['workflow_name' => '']);

        $this->assertErrorEnvelope($response, 422, 'validation_failed');
        $response->assertJsonPath('error.details.workflow_name.0', 'The workflow name field is required.');
    }

    public function test_422_for_inline_validation(): void
    {
        $response = $this->postJson('api/v1/_test/inline-validation');

        $this->assertErrorEnvelope($response, 422, 'validation_failed');
        $response->assertJsonStructure(['error' => ['details' => ['workflow_name']]]);
    }

    public function test_429_keeps_the_retry_after_header(): void
    {
        $response = $this->getJson('api/v1/_test/throttled');

        $this->assertErrorEnvelope($response, 429, 'too_many_requests');
        $response->assertHeader('Retry-After', '30');
    }

    public function test_500_hides_internals_outside_local(): void
    {
        config(['app.debug' => true]);
        $this->app['env'] = 'production';

        $response = $this->getJson('api/v1/_test/boom');

        $this->assertErrorEnvelope($response, 500, 'server_error');
        $response->assertJsonPath('error.message', 'Server error.');
        $response->assertJsonMissingPath('error.details.debug');
        $this->assertStringNotContainsString('hunter2', $response->getContent() ?: '');
        $this->assertStringNotContainsString('RuntimeException', $response->getContent() ?: '');
    }

    public function test_500_includes_debug_details_locally_with_debug_on(): void
    {
        config(['app.debug' => true]);
        $this->app['env'] = 'local';

        $response = $this->getJson('api/v1/_test/boom');

        $this->assertErrorEnvelope($response, 500, 'server_error');
        $response->assertJsonPath('error.details.debug.exception', RuntimeException::class);
        $response->assertJsonPath('error.details.debug.message', 'database password is hunter2');
    }

    public function test_client_errors_never_carry_debug_details(): void
    {
        config(['app.debug' => true]);
        $this->app['env'] = 'local';

        $response = $this->postJson('api/v1/_test/validated', ['workflow_name' => '']);

        $this->assertErrorEnvelope($response, 422, 'validation_failed');
        $response->assertJsonMissingPath('error.details.debug');
    }

    public function test_server_errors_are_reported_and_client_errors_are_not(): void
    {
        Exceptions::fake();

        $this->getJson('api/v1/_test/boom');
        $this->getJson('api/v1/_test/conflict');

        Exceptions::assertReported(RuntimeException::class);
        Exceptions::assertNotReported(ConflictException::class);
    }

    private function assertErrorEnvelope(TestResponse $response, int $status, string $code): void
    {
        $response->assertStatus($status);
        $this->assertSame(['error'], array_keys((array) $response->json()));
        $this->assertSame(['code', 'message', 'details', 'request_id'], array_keys((array) $response->json('error')));
        $response->assertJsonPath('error.code', $code);
        $this->assertIsString($response->json('error.message'));
        $this->assertNotSame('', $response->json('error.message'));
        $this->assertStringStartsWith('{', (string) json_encode(json_decode((string) $response->getContent())->error->details));
        $this->assertNotNull($response->headers->get('X-Request-Id'));
        $response->assertJsonPath('error.request_id', $response->headers->get('X-Request-Id'));
    }
}

class StoreWidgetTestRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['workflow_name' => ['required', 'string']];
    }
}

class UnauthorizedWidgetTestRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
