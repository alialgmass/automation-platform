<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Logger as IlluminateLogger;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Monolog\LogRecord;
use Tests\TestCase;

class RequestLoggingTest extends TestCase
{
    use RefreshDatabase;

    private TestHandler $logHandler;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'logging.channels.capture' => ['driver' => 'monolog', 'handler' => TestHandler::class],
            'logging.default' => 'capture',
        ]);

        $handler = $this->monolog('capture')->getHandlers()[0];
        $this->assertInstanceOf(TestHandler::class, $handler);
        $this->logHandler = $handler;

        Route::middleware('api')->get('api/v1/_test/ping', fn () => ['pong' => true]);
        Route::middleware(['api', 'auth:sanctum'])->get('api/v1/_test/me', fn () => ['ok' => true]);
        Route::middleware(['api', 'auth:sanctum'])
            ->get('api/v1/_test/workspaces/{workspace}/things', function (string $workspace) {
                Log::info('inside workspace route');

                return ['workspace' => $workspace];
            });
    }

    public function test_every_response_carries_a_generated_request_id(): void
    {
        $response = $this->getJson('api/v1/_test/ping');

        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            (string) $response->headers->get('X-Request-Id'),
        );
    }

    public function test_a_well_formed_incoming_request_id_is_reused(): void
    {
        $response = $this->getJson('api/v1/_test/ping', ['X-Request-Id' => 'client-abc-123']);

        $response->assertHeader('X-Request-Id', 'client-abc-123');
    }

    public function test_a_malformed_incoming_request_id_is_replaced(): void
    {
        $response = $this->getJson('api/v1/_test/ping', ['X-Request-Id' => "bad id\n{\"inject\":1}"]);

        $this->assertNotSame("bad id\n{\"inject\":1}", $response->headers->get('X-Request-Id'));
        $this->assertNotEmpty($response->headers->get('X-Request-Id'));

        $tooLong = str_repeat('a', 65);
        $this->assertNotSame($tooLong, $this->getJson('api/v1/_test/ping', ['X-Request-Id' => $tooLong])->headers->get('X-Request-Id'));
    }

    public function test_each_api_request_writes_one_structured_log_line_with_its_request_id(): void
    {
        $response = $this->getJson('api/v1/_test/ping');

        $records = $this->requestLogRecords();
        $this->assertCount(1, $records);

        $record = $records[0];
        $this->assertSame($response->headers->get('X-Request-Id'), $record->extra['request_id'] ?? null);
        $this->assertSame('GET', $record->context['method']);
        $this->assertSame('api/v1/_test/ping', $record->context['path']);
        $this->assertSame(200, $record->context['status']);
        $this->assertIsFloat($record->context['duration_ms']);
    }

    public function test_requests_outside_the_api_are_not_logged(): void
    {
        $this->get('/up');

        $this->assertCount(0, $this->requestLogRecords());
    }

    public function test_log_context_carries_the_user_and_workspace(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('api/v1/_test/workspaces/ws-42/things')->assertOk();

        $inside = collect($this->logHandler->getRecords())->first(fn (LogRecord $r) => $r->message === 'inside workspace route');
        $this->assertNotNull($inside);
        $this->assertSame((string) $user->getKey(), $inside->extra['user_id'] ?? null);
        $this->assertSame('ws-42', $inside->extra['workspace_id'] ?? null);
        $this->assertArrayHasKey('request_id', $inside->extra);

        $this->assertSame((string) $user->getKey(), $this->requestLogRecords()[0]->extra['user_id'] ?? null);
    }

    public function test_request_bodies_and_headers_are_not_logged(): void
    {
        $this->postJson('api/v1/_test/ping', ['password' => 'hunter2'], ['Authorization' => 'Bearer secret-token']);

        $logged = json_encode(array_map(fn (LogRecord $r) => $r->toArray(), $this->logHandler->getRecords()));

        $this->assertStringNotContainsString('hunter2', (string) $logged);
        $this->assertStringNotContainsString('secret-token', (string) $logged);
    }

    public function test_stdout_json_channel_writes_json_to_stdout(): void
    {
        $handler = $this->monolog('stdout_json')->getHandlers()[0];

        $this->assertInstanceOf(StreamHandler::class, $handler);
        $this->assertSame('php://stdout', $handler->getUrl());
        $this->assertInstanceOf(JsonFormatter::class, $handler->getFormatter());
    }

    private function monolog(string $channel): Logger
    {
        $logger = Log::channel($channel);
        $this->assertInstanceOf(IlluminateLogger::class, $logger);

        $monolog = $logger->getLogger();
        $this->assertInstanceOf(Logger::class, $monolog);

        return $monolog;
    }

    /**
     * @return list<LogRecord>
     */
    private function requestLogRecords(): array
    {
        return array_values(array_filter(
            $this->logHandler->getRecords(),
            fn (LogRecord $record): bool => $record->message === 'http.request',
        ));
    }
}
