<?php

namespace App\Services;

use App\Exceptions\ShopApiException;
use Illuminate\Support\Arr;

class SellerStoreService
{
    public function __construct(private readonly ShopApiClient $api)
    {
    }

    /**
     * Tải đồng thời thông tin quán và lịch mở cửa hàng tuần bằng pool.
     *
     * @return array{unauthorized: bool, error: ?string, store: ?array, hours: array<int, array>}
     */
    public function getStoreAndHours(): array
    {
        $results = $this->api->getPool([
            'store' => ['path' => '/stores/mine', 'withToken' => true],
            'hours' => ['path' => '/stores/mine/hours', 'withToken' => true],
        ]);

        $storeRes = $results['store'] ?? null;
        $hoursRes = $results['hours'] ?? null;

        foreach ([$storeRes, $hoursRes] as $res) {
            if (is_array($res) && ! ($res['ok'] ?? false)) {
                $ex = $res['exception'] ?? null;
                if ($ex instanceof ShopApiException && $ex->isUnauthorized()) {
                    return [
                        'unauthorized' => true,
                        'error' => null,
                        'store' => null,
                        'hours' => [],
                    ];
                }
            }
        }

        if (! ($storeRes['ok'] ?? false)) {
            $ex = $storeRes['exception'] ?? null;

            return [
                'unauthorized' => false,
                'error' => $ex instanceof ShopApiException ? $ex->apiMessage : 'Không thể tải thông tin cửa hàng.',
                'store' => null,
                'hours' => [],
            ];
        }

        $store = is_array($storeRes['data'] ?? null) ? $storeRes['data'] : [];
        $hours = ($hoursRes['ok'] ?? false) && is_array($hoursRes['data'] ?? null)
            ? array_values(array_filter($hoursRes['data'], 'is_array'))
            : (is_array($store['weeklyHours'] ?? null) ? $store['weeklyHours'] : []);

        return [
            'unauthorized' => false,
            'error' => null,
            'store' => $store,
            'hours' => $hours,
        ];
    }

    /**
     * Cập nhật thông tin quán qua PUT /api/stores/mine, giữ nguyên các trường hiện có nếu form không sửa.
     */
    public function updateStore(array $input): array
    {
        $current = $this->api->get('/stores/mine');
        $currentData = is_array($current) ? $current : [];

        $payload = $this->buildStoreUpdatePayload($currentData, $input);

        $updated = $this->api->put('/stores/mine', $payload);

        return is_array($updated) ? $updated : [];
    }

    /**
     * Ghép dữ liệu mới với dữ liệu hiện tại từ GET /api/stores/mine, không gửi null cho trường không hiển thị.
     */
    public function buildStoreUpdatePayload(array $current, array $input): array
    {
        $preservedFields = [
            'name',
            'description',
            'address',
            'phone',
            'email',
            'openTime',
            'closeTime',
            'coverImage',
            'avatarUrl',
            'isOpen',
            'orderNotify',
            'soundNotify',
            'pushNotify',
            'emailNotify',
            'promoNotify',
            'latitude',
            'longitude',
            'avgPrepMinutes',
        ];

        $payload = [];
        foreach ($preservedFields as $field) {
            if (array_key_exists($field, $current) && $current[$field] !== null) {
                $payload[$field] = $current[$field];
            }
        }

        $payload['name'] = trim((string) ($input['name'] ?? ($payload['name'] ?? '')));

        foreach ([
            'address' => 'address',
            'phone' => 'phone',
            'description' => 'description',
            'open_time' => 'openTime',
            'close_time' => 'closeTime',
        ] as $formKey => $apiKey) {
            if (array_key_exists($formKey, $input) && $input[$formKey] !== null) {
                $val = trim((string) $input[$formKey]);
                if ($val !== '' || array_key_exists($apiKey, $payload)) {
                    $payload[$apiKey] = $val;
                }
            }
        }

        foreach (['cover_image' => 'coverImage', 'avatar_url' => 'avatarUrl'] as $formKey => $apiKey) {
            if (array_key_exists($formKey, $input)) {
                $val = trim((string) ($input[$formKey] ?? ''));
                if ($val !== '') {
                    $payload[$apiKey] = $val;
                }
            }
        }

        if (array_key_exists('avg_prep_minutes', $input) && $input['avg_prep_minutes'] !== null && $input['avg_prep_minutes'] !== '') {
            $payload['avgPrepMinutes'] = (int) $input['avg_prep_minutes'];
        }

        if (array_key_exists('is_open', $input)) {
            $payload['isOpen'] = (bool) $input['is_open'];
        }

        return Arr::where($payload, static fn ($value) => $value !== null);
    }

    /**
     * Cập nhật lịch mở cửa hàng tuần qua PUT /api/stores/mine/hours.
     */
    public function updateHours(array $weeklyHours, ?int $avgPrepMinutes = null): array
    {
        $payload = [
            'weeklyHours' => array_values($weeklyHours),
        ];

        if ($avgPrepMinutes !== null) {
            $payload['avgPrepMinutes'] = $avgPrepMinutes;
        }

        $result = $this->api->put('/stores/mine/hours', $payload);

        return is_array($result) ? $result : [];
    }

    /**
     * Tạm nghỉ hoặc mở lại nhận đơn qua POST /api/stores/mine/pause.
     */
    public function pauseStore(string $preset, ?string $reason = null): array
    {
        $payload = ['preset' => $preset];
        $cleanReason = trim((string) $reason);
        if ($cleanReason !== '') {
            $payload['reason'] = $cleanReason;
        }

        $result = $this->api->post('/stores/mine/pause', $payload);

        return is_array($result) ? $result : [];
    }
}
