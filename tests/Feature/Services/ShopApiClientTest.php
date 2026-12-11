<?php

namespace Tests\Feature\Services;

use App\Exceptions\ShopApiException;
use App\Services\ShopApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ShopApiClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.shop_api.base_url' => 'http://api.foodhub.test/api',
            'services.shop_api.timeout' => 10,
        ]);
    }

    public function test_it_attaches_session_token_and_unwraps_data_envelope(): void
    {
        session(['api_id_token' => 'session-firebase-token']);

        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'data' => [
                    'id' => '10',
                    'uid' => 'uid-10',
                    'fullName' => 'Lan Nguyen',
                    'role' => 'user',
                    'status' => 'ACTIVE',
                ],
            ], 200),
        ]);

        $client = app(ShopApiClient::class);
        $data = $client->get('/api/users/me');

        $this->assertSame('uid-10', $data['uid']);
        $this->assertSame('Lan Nguyen', $data['fullName']);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://api.foodhub.test/api/users/me'
                && $request->hasHeader('Authorization', 'Bearer session-firebase-token')
                && $request->hasHeader('Accept', 'application/json');
        });
    }

    public function test_with_token_and_without_token_override_session_token(): void
    {
        session(['api_id_token' => 'session-token']);

        Http::fake([
            'http://api.foodhub.test/api/orders' => Http::response(['id' => '99', 'ok' => true], 201),
            'http://api.foodhub.test/api/stores*' => Http::response(['data' => [['id' => '1']]], 200),
        ]);

        $client = app(ShopApiClient::class);

        $flat = $client->withToken('explicit-token')->post('/orders', ['restaurantId' => 1]);
        $this->assertSame('99', $flat['id']);

        $stores = $client->withoutToken()->get('stores', ['limit' => 5]);
        $this->assertCount(1, $stores);

        Http::assertSent(fn (Request $r) => $r->url() === 'http://api.foodhub.test/api/orders'
            && $r->hasHeader('Authorization', 'Bearer explicit-token'));
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'http://api.foodhub.test/api/stores')
            && ! $r->hasHeader('Authorization'));
    }

    public function test_it_maps_api_error_statuses_and_reads_error_field(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/err-401' => Http::response(['error' => 'Firebase ID token không hợp lệ'], 401),
            'http://api.foodhub.test/api/err-403' => Http::response(['error' => 'Tài khoản không hoạt động'], 403),
            'http://api.foodhub.test/api/err-404' => Http::response(['error' => 'Không tìm thấy hồ sơ tài khoản'], 404),
            'http://api.foodhub.test/api/err-422' => Http::response(['error' => 'Dữ liệu không hợp lệ'], 422),
            'http://api.foodhub.test/api/err-500' => Http::response(['error' => 'Lỗi xử lý yêu cầu'], 500),
        ]);

        $client = app(ShopApiClient::class)->withoutToken();

        $cases = [
            ['/err-401', 401, 'Firebase ID token không hợp lệ'],
            ['/err-403', 403, 'Tài khoản không hoạt động'],
            ['/err-404', 404, 'Không tìm thấy hồ sơ tài khoản'],
            ['/err-422', 422, 'Dữ liệu không hợp lệ'],
            ['/err-500', 500, 'Lỗi xử lý yêu cầu'],
        ];

        foreach ($cases as [$path, $expectedStatus, $expectedMessage]) {
            try {
                $client->get($path);
                $this->fail('Expected ShopApiException for '.$path);
            } catch (ShopApiException $exception) {
                $this->assertSame($expectedStatus, $exception->status);
                $this->assertSame($expectedMessage, $exception->apiMessage);
            }
        }
    }

    public function test_connection_exception_is_converted_to_503_and_logged_without_secrets(): void
    {
        Log::spy();

        Http::fake(function (): void {
            throw new ConnectionException('Connection timed out after 15000ms');
        });

        try {
            app(ShopApiClient::class)
                ->withToken('secret-firebase-token')
                ->post('/orders', ['note' => 'secret-order-note']);
            $this->fail('Expected ShopApiException');
        } catch (ShopApiException $exception) {
            $this->assertSame(503, $exception->status);
            $this->assertStringContainsString('Không thể kết nối', $exception->apiMessage);
        }

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $serialized = json_encode($context, JSON_UNESCAPED_UNICODE);

                return $message === 'Shop API connection failed.'
                    && ($context['method'] ?? null) === 'POST'
                    && ($context['url'] ?? null) === 'http://api.foodhub.test/api/orders'
                    && is_int($context['elapsed_ms'] ?? null)
                    && str_contains((string) ($context['error'] ?? ''), 'Connection timed out')
                    && ! array_key_exists('headers', $context)
                    && ! array_key_exists('token', $context)
                    && ! array_key_exists('body', $context)
                    && ! str_contains((string) $serialized, 'secret-firebase-token')
                    && ! str_contains((string) $serialized, 'secret-order-note');
            });
    }

    public function test_with_timeout_clones_client_without_mutating_original(): void
    {
        $base = app(ShopApiClient::class);
        $authClient = $base->withTimeout(60);

        $this->assertSame(10, $base->timeout());
        $this->assertSame(60, $authClient->timeout());
    }

    public function test_get_with_connection_retry_retries_once_and_succeeds(): void
    {
        $attempts = 0;

        Http::fake(function (Request $request) use (&$attempts) {
            $attempts++;
            $this->assertSame('GET', $request->method());
            $this->assertSame('http://api.foodhub.test/api/users/me', $request->url());

            if ($attempts === 1) {
                throw new ConnectionException('Temporary cold start timeout');
            }

            return Http::response([
                'data' => [
                    'id' => '10',
                    'uid' => 'uid-retry',
                ],
            ], 200);
        });

        $data = app(ShopApiClient::class)
            ->withToken('firebase-token')
            ->withTimeout(60)
            ->withConnectionRetry(1)
            ->get('/api/users/me');

        $this->assertSame('uid-retry', $data['uid']);
        $this->assertSame(2, $attempts);
    }

    public function test_get_with_connection_retry_stops_after_one_retry_and_throws_503(): void
    {
        $attempts = 0;

        Http::fake(function () use (&$attempts): void {
            $attempts++;
            throw new ConnectionException('Connection timed out');
        });

        try {
            app(ShopApiClient::class)
                ->withToken('firebase-token')
                ->withConnectionRetry(1)
                ->get('/api/users/me');
            $this->fail('Expected ShopApiException');
        } catch (ShopApiException $exception) {
            $this->assertSame(503, $exception->status);
        }

        $this->assertSame(2, $attempts);
    }

    public function test_write_methods_never_retry_on_connection_exception(): void
    {
        $cases = [
            ['POST', '/api/orders', ['restaurantId' => 1]],
            ['POST', '/api/payments/create-link', ['orderId' => 5]],
            ['PUT', '/api/addresses/1', ['addressLine' => '123 Le Loi']],
            ['PATCH', '/api/orders/1', ['status' => 'cancelled']],
            ['DELETE', '/api/addresses/1', []],
        ];

        $totalAttempts = 0;
        Http::fake(function () use (&$totalAttempts): void {
            $totalAttempts++;
            throw new ConnectionException('Connection timed out');
        });

        $client = app(ShopApiClient::class)->withToken('token')->withConnectionRetry(1);

        foreach ($cases as $index => [$method, $path, $payload]) {
            try {
                match ($method) {
                    'POST' => $client->post($path, $payload),
                    'PUT' => $client->put($path, $payload),
                    'PATCH' => $client->patch($path, $payload),
                    'DELETE' => $client->delete($path, $payload),
                };
                $this->fail("Expected ShopApiException for {$method} {$path}");
            } catch (ShopApiException $exception) {
                $this->assertSame(503, $exception->status);
            }

            $this->assertSame($index + 1, $totalAttempts, "{$method} {$path} must not retry");
        }

        $this->assertSame(count($cases), $totalAttempts);
    }

    public function test_it_logs_api_request_timing_without_secrets(): void
    {
        Log::spy();

        Http::fake([
            'http://api.foodhub.test/api/orders' => Http::response(['data' => ['id' => '42']], 201),
        ]);

        app(ShopApiClient::class)
            ->withToken('secret-firebase-token')
            ->post('/api/orders', ['note' => 'secret-order-note']);

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $serialized = json_encode($context, JSON_UNESCAPED_UNICODE);

                return $message === 'Shop API request.'
                    && ($context['method'] ?? null) === 'POST'
                    && ($context['path'] ?? null) === '/api/orders'
                    && ($context['status'] ?? null) === 201
                    && is_int($context['elapsed_ms'] ?? null)
                    && ! str_contains((string) $serialized, 'secret-firebase-token')
                    && ! str_contains((string) $serialized, 'secret-order-note');
            });
    }

    public function test_web_responses_include_server_timing_header_for_shop_api(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/stores*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/dishes*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/categories*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/promotions' => Http::response(['data' => []], 200),
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $header = (string) $response->headers->get('Server-Timing');
        $this->assertMatchesRegularExpression('/^shop_api;dur=\d+\.\d+;desc="4 calls"$/', $header);
    }

    public function test_get_pool_executes_requests_and_records_wall_time_without_secrets(): void
    {
        session(['api_id_token' => 'secret-session-token']);

        Http::fake([
            'http://api.foodhub.test/api/addresses' => Http::response(['data' => [['id' => '1']]], 200),
            'http://api.foodhub.test/api/promotions' => Http::response(['data' => [['id' => '2']]], 200),
        ]);

        $results = app(ShopApiClient::class)->getPool([
            'addresses' => ['path' => '/api/addresses', 'withToken' => true],
            'promotions' => ['path' => '/api/promotions', 'withToken' => false],
        ]);

        $this->assertTrue($results['addresses']['ok']);
        $this->assertTrue($results['promotions']['ok']);
        $this->assertCount(1, $results['addresses']['data']);
        $this->assertCount(1, $results['promotions']['data']);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/api/addresses')
            && $r->hasHeader('Authorization', 'Bearer secret-session-token'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/api/promotions')
            && ! $r->hasHeader('Authorization'));
    }
}
