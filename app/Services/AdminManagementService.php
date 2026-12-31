<?php

namespace App\Services;

use App\Exceptions\ShopApiException;

class AdminManagementService
{
    public function __construct(
        private readonly ShopApiClient $api,
        private readonly PublicCatalogService $publicCatalog,
    ) {
    }

    /**
     * Tải dữ liệu tổng quan Admin bằng pool (users, stores, orders).
     */
    public function getDashboardData(): array
    {
        $pool = $this->api->getPool([
            'users' => ['path' => '/users', 'withToken' => true],
            'stores' => ['path' => '/stores', 'withToken' => false],
            'orders' => ['path' => '/orders', 'query' => ['limit' => 100, 'offset' => 0], 'withToken' => true],
        ]);

        foreach ($pool as $res) {
            if (is_array($res) && ! ($res['ok'] ?? false)) {
                $ex = $res['exception'] ?? null;
                if ($ex instanceof ShopApiException && $ex->isUnauthorized()) {
                    return ['unauthorized' => true];
                }
            }
        }

        $users = ($pool['users']['ok'] ?? false) && is_array($pool['users']['data'] ?? null)
            ? array_values(array_filter($pool['users']['data'], 'is_array'))
            : [];
        $stores = ($pool['stores']['ok'] ?? false) && is_array($pool['stores']['data'] ?? null)
            ? array_values(array_filter($pool['stores']['data'], 'is_array'))
            : [];
        $orders = ($pool['orders']['ok'] ?? false) && is_array($pool['orders']['data'] ?? null)
            ? array_values(array_filter($pool['orders']['data'], 'is_array'))
            : [];

        $roleCounts = ['user' => 0, 'restaurant' => 0, 'shipper' => 0, 'admin' => 0];
        foreach ($users as $u) {
            $r = mb_strtolower((string) ($u['role'] ?? 'user'));
            $normalized = match ($r) {
                'customer', 'user' => 'user',
                'seller', 'restaurant' => 'restaurant',
                'driver', 'shipper' => 'shipper',
                'admin' => 'admin',
                default => 'user',
            };
            $roleCounts[$normalized]++;
        }

        $orderCounts = ['pending' => 0, 'processing' => 0, 'accepted' => 0, 'shipping' => 0, 'completed' => 0, 'cancelled' => 0];
        foreach ($orders as $o) {
            $st = mb_strtolower((string) ($o['status'] ?? ''));
            if (array_key_exists($st, $orderCounts)) {
                $orderCounts[$st]++;
            }
        }

        return [
            'unauthorized' => false,
            'error' => $this->collectPoolError($pool),
            'totalUsers' => count($users),
            'roleCounts' => $roleCounts,
            'totalStores' => count($stores),
            'orderSampleSize' => count($orders),
            'orderCounts' => $orderCounts,
        ];
    }

    /**
     * Tải danh sách người dùng và danh sách quán (chỉ xem) bằng pool.
     */
    public function getUsersAndStores(): array
    {
        $pool = $this->api->getPool([
            'users' => ['path' => '/users', 'withToken' => true],
            'stores' => ['path' => '/stores', 'withToken' => false],
        ]);

        foreach ($pool as $res) {
            if (is_array($res) && ! ($res['ok'] ?? false)) {
                $ex = $res['exception'] ?? null;
                if ($ex instanceof ShopApiException && $ex->isUnauthorized()) {
                    return ['unauthorized' => true, 'error' => null, 'users' => [], 'stores' => []];
                }
            }
        }

        $users = ($pool['users']['ok'] ?? false) && is_array($pool['users']['data'] ?? null)
            ? array_values(array_filter($pool['users']['data'], 'is_array'))
            : [];
        $stores = ($pool['stores']['ok'] ?? false) && is_array($pool['stores']['data'] ?? null)
            ? array_values(array_filter($pool['stores']['data'], 'is_array'))
            : [];

        return [
            'unauthorized' => false,
            'error' => $this->collectPoolError($pool),
            'users' => $users,
            'stores' => $stores,
        ];
    }

    public function updateUser(string $firebaseUid, string $role, bool $isAvailable): void
    {
        $this->api->patch("/users/{$firebaseUid}", [
            'role' => $role,
            'isAvailable' => $isAvailable,
        ]);
    }

    public function deleteUser(string $firebaseUid): void
    {
        $this->api->delete("/users/{$firebaseUid}");
    }

    /**
     * Tải danh sách khuyến mãi và danh sách quán (để chọn storeId nếu cần).
     */
    public function getPromotionsData(): array
    {
        $pool = $this->api->getPool([
            'promotions' => ['path' => '/promotions', 'withToken' => true],
            'stores' => ['path' => '/stores', 'withToken' => false],
        ]);

        foreach ($pool as $res) {
            if (is_array($res) && ! ($res['ok'] ?? false)) {
                $ex = $res['exception'] ?? null;
                if ($ex instanceof ShopApiException && $ex->isUnauthorized()) {
                    return ['unauthorized' => true, 'error' => null, 'promotions' => [], 'stores' => []];
                }
            }
        }

        $promotions = ($pool['promotions']['ok'] ?? false) && is_array($pool['promotions']['data'] ?? null)
            ? array_values(array_filter($pool['promotions']['data'], 'is_array'))
            : [];
        $stores = ($pool['stores']['ok'] ?? false) && is_array($pool['stores']['data'] ?? null)
            ? array_values(array_filter($pool['stores']['data'], 'is_array'))
            : [];

        return [
            'unauthorized' => false,
            'error' => $this->collectPoolError($pool),
            'promotions' => $promotions,
            'stores' => $stores,
        ];
    }

    public function createPromotion(array $input): void
    {
        $payload = [
            'code' => strtoupper(trim((string) $input['code'])),
            'title' => trim((string) $input['title']),
            'type' => (string) $input['type'],
            'value' => (float) $input['value'],
            'status' => (string) ($input['status'] ?? 'active'),
        ];

        if (! empty($input['store_id'])) {
            $payload['storeId'] = (int) $input['store_id'];
        }
        if (isset($input['description']) && trim((string) $input['description']) !== '') {
            $payload['description'] = trim((string) $input['description']);
        }
        if (isset($input['max_discount']) && $input['max_discount'] !== '' && $input['max_discount'] !== null) {
            $payload['maxDiscount'] = (float) $input['max_discount'];
        }
        if (isset($input['min_order_value']) && $input['min_order_value'] !== '' && $input['min_order_value'] !== null) {
            $payload['minOrderValue'] = (float) $input['min_order_value'];
        }
        if (isset($input['usage_limit']) && $input['usage_limit'] !== '' && $input['usage_limit'] !== null) {
            $payload['usageLimit'] = (int) $input['usage_limit'];
        }
        if (! empty($input['start_date'])) {
            $payload['startDate'] = (string) $input['start_date'];
        }
        if (! empty($input['end_date'])) {
            $payload['endDate'] = (string) $input['end_date'];
        }
        if (! empty($input['image_url'])) {
            $payload['imageUrl'] = trim((string) $input['image_url']);
        }

        $this->api->post('/promotions', $payload);
        $this->publicCatalog->clearCache();
    }

    public function updatePromotionStatus(string $id, string $status): void
    {
        $this->api->patch("/promotions/{$id}", ['status' => $status]);
        $this->publicCatalog->clearCache();
    }

    public function deletePromotion(string $id): void
    {
        $this->api->delete("/promotions/{$id}");
        $this->publicCatalog->clearCache();
    }

    private function collectPoolError(array $pool): ?string
    {
        $errors = [];
        foreach ($pool as $res) {
            if (is_array($res) && ! ($res['ok'] ?? false)) {
                $ex = $res['exception'] ?? null;
                if ($ex instanceof ShopApiException && trim($ex->apiMessage) !== '') {
                    $errors[] = $ex->apiMessage;
                }
            }
        }

        return $errors !== [] ? implode(' ', array_unique($errors)) : null;
    }
}
