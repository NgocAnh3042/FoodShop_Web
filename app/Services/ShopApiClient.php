<?php

namespace App\Services;

use App\Exceptions\ShopApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ShopApiClient
{
    private string $baseUrl;

    private int $timeout;

    private ?string $explicitToken = null;

    private bool $useSessionToken = true;

    private int $connectionRetries = 0;

    public function __construct(?string $baseUrl = null, ?int $timeout = null)
    {
        $this->baseUrl = rtrim((string) ($baseUrl ?? config('services.shop_api.base_url', 'http://127.0.0.1:8080/api')), '/');
        $this->timeout = (int) ($timeout ?? config('services.shop_api.timeout', 15));
    }

    /**
     * Tạo bản sao client dùng Firebase ID token chỉ định cho request hiện tại.
     */
    public function withToken(?string $token): self
    {
        $clone = clone $this;
        $clone->explicitToken = $token !== null && trim($token) !== '' ? trim($token) : null;
        $clone->useSessionToken = false;

        return $clone;
    }

    /**
     * Tạo bản sao client không gửi Bearer token (dùng cho trang công khai).
     */
    public function withoutToken(): self
    {
        $clone = clone $this;
        $clone->explicitToken = null;
        $clone->useSessionToken = false;

        return $clone;
    }

    /**
     * Tạo bản sao client dùng thời gian chờ riêng (giây) cho các bước như đăng nhập.
     */
    public function withTimeout(int $seconds): self
    {
        $clone = clone $this;
        $clone->timeout = max(1, $seconds);

        return $clone;
    }

    /**
     * Tạo bản sao client cho phép thử lại khi lỗi kết nối (chỉ áp dụng cho GET).
     */
    public function withConnectionRetry(int $maxRetries = 1): self
    {
        $clone = clone $this;
        $clone->connectionRetries = max(0, $maxRetries);

        return $clone;
    }

    public function timeout(): int
    {
        return $this->timeout;
    }

    public function get(string $path, array $query = []): mixed
    {
        return $this->request('GET', $path, $query);
    }

    public function post(string $path, array $payload = []): mixed
    {
        return $this->request('POST', $path, $payload);
    }

    public function put(string $path, array $payload = []): mixed
    {
        return $this->request('PUT', $path, $payload);
    }

    public function patch(string $path, array $payload = []): mixed
    {
        return $this->request('PATCH', $path, $payload);
    }

    public function delete(string $path, array $payload = []): mixed
    {
        return $this->request('DELETE', $path, $payload);
    }

    /**
     * Gọi song song nhiều GET request bằng Http::pool và ghi nhận timing không log secret.
     *
     * @param  array<string, array{path: string, query?: array, withToken?: bool, token?: ?string}>  $requests
     * @return array<string, array{ok: bool, data?: mixed, status?: int, exception?: ShopApiException}>
     */
    public function getPool(array $requests): array
    {
        if ($requests === []) {
            return [];
        }

        $meta = [];
        foreach ($requests as $key => $spec) {
            $path = (string) ($spec['path'] ?? '/');
            $query = is_array($spec['query'] ?? null) ? $spec['query'] : [];
            $loggedPath = '/'.ltrim($path, '/');
            $url = $this->buildUrl($path);

            $token = null;
            if (array_key_exists('token', $spec)) {
                $candidate = $spec['token'];
                $token = is_string($candidate) && trim($candidate) !== '' ? trim($candidate) : null;
            } elseif (($spec['withToken'] ?? null) === false) {
                $token = null;
            } else {
                $token = $this->resolveToken();
            }

            $meta[$key] = [
                'url' => $url,
                'path' => $loggedPath,
                'query' => $query,
                'token' => $token,
            ];
        }

        $poolStartedAt = microtime(true);

        try {
            $rawResponses = Http::pool(function (Pool $pool) use ($meta): void {
                foreach ($meta as $key => $item) {
                    $pending = $pool->as((string) $key)
                        ->timeout($this->timeout)
                        ->acceptJson();

                    if ($item['token'] !== null) {
                        $pending = $pending->withToken($item['token']);
                    }

                    $pending->get($item['url'], $item['query']);
                }
            });
        } catch (ConnectionException $exception) {
            $poolElapsedMs = round((microtime(true) - $poolStartedAt) * 1000, 1);
            $batchEntries = [];
            $results = [];

            foreach ($meta as $key => $item) {
                Log::warning('Shop API connection failed.', [
                    'method' => 'GET',
                    'url' => $item['url'],
                    'elapsed_ms' => (int) round($poolElapsedMs),
                    'attempt' => 1,
                    'max_attempts' => 1,
                    'error' => $exception->getMessage(),
                ]);

                $batchEntries[] = [
                    'method' => 'GET',
                    'path' => $item['path'],
                    'status' => 503,
                    'elapsed_ms' => $poolElapsedMs,
                ];
                $results[$key] = [
                    'ok' => false,
                    'status' => 503,
                    'exception' => new ShopApiException(503, 'Không thể kết nối máy chủ API. Vui lòng thử lại sau.'),
                ];
            }

            if (app()->bound(ShopApiProfiler::class)) {
                app(ShopApiProfiler::class)->recordBatch($batchEntries, $poolElapsedMs);
            }

            return $results;
        }

        $poolElapsedMs = round((microtime(true) - $poolStartedAt) * 1000, 1);
        $batchEntries = [];
        $results = [];

        foreach ($meta as $key => $item) {
            $response = $rawResponses[(string) $key] ?? $rawResponses[$key] ?? null;

            if ($response instanceof Response) {
                $transferTime = $response->transferStats?->getTransferTime();
                $itemMs = $transferTime !== null ? round($transferTime * 1000, 1) : $poolElapsedMs;
                $status = $response->status();

                Log::info('Shop API request.', [
                    'method' => 'GET',
                    'path' => $item['path'],
                    'status' => $status,
                    'elapsed_ms' => (int) round($itemMs),
                ]);

                $batchEntries[] = [
                    'method' => 'GET',
                    'path' => $item['path'],
                    'status' => $status,
                    'elapsed_ms' => $itemMs,
                ];

                if ($response->failed()) {
                    $results[$key] = [
                        'ok' => false,
                        'status' => $status,
                        'exception' => $this->toException($response),
                    ];
                } else {
                    $results[$key] = [
                        'ok' => true,
                        'status' => $status,
                        'data' => $this->unwrapResponse($response),
                    ];
                }

                continue;
            }

            $errorMessage = $response instanceof Throwable
                ? $response->getMessage()
                : 'Pool request failed without response.';

            Log::warning('Shop API connection failed.', [
                'method' => 'GET',
                'url' => $item['url'],
                'elapsed_ms' => (int) round($poolElapsedMs),
                'attempt' => 1,
                'max_attempts' => 1,
                'error' => $errorMessage,
            ]);

            $batchEntries[] = [
                'method' => 'GET',
                'path' => $item['path'],
                'status' => 503,
                'elapsed_ms' => $poolElapsedMs,
            ];

            $results[$key] = [
                'ok' => false,
                'status' => 503,
                'exception' => new ShopApiException(503, 'Không thể kết nối máy chủ API. Vui lòng thử lại sau.'),
            ];
        }

        if (app()->bound(ShopApiProfiler::class)) {
            app(ShopApiProfiler::class)->recordBatch($batchEntries, $poolElapsedMs);
        }

        return $results;
    }

    private function request(string $method, string $path, array $data = []): mixed
    {
        $url = $this->buildUrl($path);
        $upperMethod = strtoupper($method);
        $loggedPath = '/'.ltrim($path, '/');
        // Chỉ cho phép retry GET idempotent; các thao tác ghi tuyệt đối không thử lại tự động
        $maxAttempts = 1 + ($upperMethod === 'GET' ? $this->connectionRetries : 0);
        $response = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $startedAt = microtime(true);

            try {
                $client = $this->httpClient();
                $response = match ($upperMethod) {
                    'GET' => $client->get($url, $data),
                    'POST' => $client->post($url, $data),
                    'PUT' => $client->put($url, $data),
                    'PATCH' => $client->patch($url, $data),
                    'DELETE' => $client->delete($url, $data),
                    default => throw new ShopApiException(405, 'HTTP method không được hỗ trợ.'),
                };

                $elapsedMs = round((microtime(true) - $startedAt) * 1000, 1);

                Log::info('Shop API request.', [
                    'method' => $upperMethod,
                    'path' => $loggedPath,
                    'status' => $response->status(),
                    'elapsed_ms' => (int) round($elapsedMs),
                ]);

                if (app()->bound(ShopApiProfiler::class)) {
                    app(ShopApiProfiler::class)->record($upperMethod, $loggedPath, $response->status(), $elapsedMs);
                }

                break;
            } catch (ConnectionException $exception) {
                $elapsedMs = round((microtime(true) - $startedAt) * 1000, 1);
                $elapsedRounded = (int) round($elapsedMs);

                Log::warning('Shop API connection failed.', [
                    'method' => $upperMethod,
                    'url' => $url,
                    'elapsed_ms' => $elapsedRounded,
                    'attempt' => $attempt,
                    'max_attempts' => $maxAttempts,
                    'error' => $exception->getMessage(),
                ]);

                if (app()->bound(ShopApiProfiler::class)) {
                    app(ShopApiProfiler::class)->record($upperMethod, $loggedPath, 503, $elapsedMs);
                }

                if ($attempt >= $maxAttempts) {
                    throw new ShopApiException(503, 'Không thể kết nối máy chủ API. Vui lòng thử lại sau.');
                }

                if (! app()->runningUnitTests()) {
                    usleep(300_000);
                }
            }
        }

        if ($response === null) {
            throw new ShopApiException(503, 'Không thể kết nối máy chủ API. Vui lòng thử lại sau.');
        }

        if ($response->failed()) {
            throw $this->toException($response);
        }

        return $this->unwrapResponse($response);
    }

    private function httpClient(): PendingRequest
    {
        $request = Http::timeout($this->timeout)->acceptJson();
        $token = $this->resolveToken();

        if ($token !== null) {
            $request = $request->withToken($token);
        }

        return $request;
    }

    private function resolveToken(): ?string
    {
        if (! $this->useSessionToken) {
            return $this->explicitToken;
        }

        if (! app()->bound('session')) {
            return null;
        }

        $token = session('api_id_token');

        return is_string($token) && trim($token) !== '' ? trim($token) : null;
    }

    private function buildUrl(string $path): string
    {
        $cleanPath = ltrim($path, '/');

        // Tránh lặp /api/api/... nếu cả API_BASE_URL và $path đều chứa tiền tố api
        if (str_ends_with($this->baseUrl, '/api') && ($cleanPath === 'api' || str_starts_with($cleanPath, 'api/'))) {
            $cleanPath = ltrim(substr($cleanPath, 3), '/');
        }

        return $cleanPath === '' ? $this->baseUrl : $this->baseUrl.'/'.$cleanPath;
    }

    private function unwrapResponse(Response $response): mixed
    {
        $json = $response->json();

        if (is_array($json) && array_key_exists('data', $json)) {
            return $json['data'];
        }

        return $json;
    }

    private function toException(Response $response): ShopApiException
    {
        $status = $response->status();
        $json = $response->json();
        $body = is_array($json) ? $json : null;

        $errorMessage = null;
        if (is_array($body)) {
            $candidate = $body['error'] ?? $body['message'] ?? null;
            if (is_string($candidate) && trim($candidate) !== '') {
                $errorMessage = trim($candidate);
            }
        }

        $message = $errorMessage ?? match (true) {
            $status === 401 => 'Phiên đăng nhập đã hết hạn hoặc không hợp lệ.',
            $status === 403 => 'Bạn không có quyền thực hiện thao tác này.',
            $status === 404 => 'Không tìm thấy dữ liệu yêu cầu.',
            $status === 422 => 'Dữ liệu gửi lên không hợp lệ.',
            $status >= 500 => 'Máy chủ API đang gặp sự cố. Vui lòng thử lại sau.',
            default => 'Yêu cầu tới API thất bại (mã '.$status.').',
        };

        return new ShopApiException($status, $message, $body);
    }
}
