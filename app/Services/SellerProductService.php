<?php

namespace App\Services;

use App\Exceptions\ShopApiException;

class SellerProductService
{
    public function __construct(
        private readonly ShopApiClient $api,
        private readonly PublicCatalogService $publicCatalog,
    ) {
    }

    /**
     * Tải thông tin quán, danh mục từ GET /api/categories và danh sách món của quán.
     *
     * @return array{unauthorized: bool, error: ?string, store: ?array, categories: array<int, array>, dishes: array<int, array>}
     */
    public function getMenuData(): array
    {
        $pool = $this->api->getPool([
            'store' => ['path' => '/stores/mine', 'withToken' => true],
            'categories' => ['path' => '/categories', 'withToken' => false],
        ]);

        foreach ($pool as $res) {
            if (is_array($res) && ! ($res['ok'] ?? false)) {
                $ex = $res['exception'] ?? null;
                if ($ex instanceof ShopApiException && $ex->isUnauthorized()) {
                    return [
                        'unauthorized' => true,
                        'error' => null,
                        'store' => null,
                        'categories' => [],
                        'dishes' => [],
                    ];
                }
            }
        }

        $storeRes = $pool['store'] ?? null;
        if (! ($storeRes['ok'] ?? false)) {
            $ex = $storeRes['exception'] ?? null;

            return [
                'unauthorized' => false,
                'error' => $ex instanceof ShopApiException ? $ex->apiMessage : 'Không thể tải thông tin cửa hàng.',
                'store' => null,
                'categories' => [],
                'dishes' => [],
            ];
        }

        $store = is_array($storeRes['data'] ?? null) ? $storeRes['data'] : [];
        $storeId = (string) ($store['id'] ?? '');

        $categoriesRes = $pool['categories'] ?? null;
        $categories = ($categoriesRes['ok'] ?? false) && is_array($categoriesRes['data'] ?? null)
            ? array_values(array_filter($categoriesRes['data'], 'is_array'))
            : [];

        $dishes = [];
        if ($storeId !== '') {
            try {
                $rawDishes = $this->api->get('/dishes', [
                    'restaurantId' => $storeId,
                    'includeUnavailable' => 1,
                ]);
                if (is_array($rawDishes)) {
                    $dishes = array_values(array_filter($rawDishes, 'is_array'));
                }
            } catch (ShopApiException $exception) {
                if ($exception->isUnauthorized()) {
                    return [
                        'unauthorized' => true,
                        'error' => null,
                        'store' => null,
                        'categories' => [],
                        'dishes' => [],
                    ];
                }

                return [
                    'unauthorized' => false,
                    'error' => $exception->apiMessage,
                    'store' => $store,
                    'categories' => $categories,
                    'dishes' => [],
                ];
            }
        }

        return [
            'unauthorized' => false,
            'error' => null,
            'store' => $store,
            'categories' => $categories,
            'dishes' => $dishes,
        ];
    }

    public function createDish(array $input): string
    {
        $storeId = $this->requireStoreId();
        $payload = $this->buildDishPayload($storeId, $input);

        $created = $this->api->post('/dishes', $payload);
        $this->publicCatalog->clearCache();

        if (is_array($created) && isset($created['id'])) {
            return (string) $created['id'];
        }

        return '';
    }

    public function updateDish(string $dishId, array $input): void
    {
        $storeId = $this->requireStoreId();
        $payload = $this->buildDishPayload($storeId, $input);

        $this->api->put("/dishes/{$dishId}", $payload);
        $this->publicCatalog->clearCache();
    }

    public function toggleAvailability(string $dishId, bool $available): void
    {
        $dish = $this->api->get("/dishes/{$dishId}");
        $dishData = is_array($dish) ? $dish : [];

        $storeId = isset($dishData['restaurantId']) && (int) $dishData['restaurantId'] > 0
            ? (int) $dishData['restaurantId']
            : $this->requireStoreId();

        $payload = $this->buildDishPayload($storeId, [
            'name' => $dishData['name'] ?? '',
            'category' => $dishData['category'] ?? '',
            'price' => $dishData['price'] ?? 0,
            'original_price' => $dishData['originalPrice'] ?? null,
            'image_url' => $dishData['imageUrl'] ?? ($dishData['image_url'] ?? ''),
            'description' => $dishData['description'] ?? '',
            'prep_minutes' => $dishData['prepMinutes'] ?? null,
            'available' => $available,
        ]);

        $this->api->put("/dishes/{$dishId}", $payload);
        $this->publicCatalog->clearCache();
    }

    public function deleteDish(string $dishId): void
    {
        $this->api->delete("/dishes/{$dishId}");
        $this->publicCatalog->clearCache();
    }

    /**
     * @return array<int, array>
     */
    public function getOptionGroups(string $dishId): array
    {
        $groups = $this->api->get("/dishes/{$dishId}/option-groups", [
            'includeUnavailable' => 1,
        ]);

        return is_array($groups) ? array_values(array_filter($groups, 'is_array')) : [];
    }

    /**
     * Lưu toàn bộ danh sách nhóm topping qua PUT /api/dishes/{id}/option-groups.
     *
     * @param  array<int, array>  $groups
     * @return array<int, array>
     */
    public function saveOptionGroups(string $dishId, array $groups): array
    {
        $payload = [
            'optionGroups' => $this->normalizeOptionGroups($groups),
        ];

        $saved = $this->api->put("/dishes/{$dishId}/option-groups", $payload);
        $this->publicCatalog->clearCache();

        return is_array($saved) ? array_values(array_filter($saved, 'is_array')) : [];
    }

    /**
     * Thêm một nhóm mới bằng cách đọc toàn bộ nhóm hiện có rồi gửi lại đầy đủ để không bị ghi đè mất.
     *
     * @return array<int, array>
     */
    public function appendOptionGroup(string $dishId, array $newGroup): array
    {
        $existing = $this->getOptionGroups($dishId);
        $existing[] = $newGroup;

        return $this->saveOptionGroups($dishId, $existing);
    }

    private function requireStoreId(): int
    {
        $store = $this->api->get('/stores/mine');
        $storeId = is_array($store) ? (int) ($store['id'] ?? 0) : 0;

        if ($storeId <= 0) {
            throw new ShopApiException(404, 'Không tìm thấy cửa hàng của bạn.');
        }

        return $storeId;
    }

    private function buildDishPayload(int $storeId, array $input): array
    {
        $payload = [
            'restaurantId' => $storeId,
            'name' => trim((string) ($input['name'] ?? '')),
            'price' => (int) ($input['price'] ?? 0),
            'available' => (bool) ($input['available'] ?? true),
        ];

        $category = trim((string) ($input['category'] ?? ''));
        if ($category !== '') {
            $payload['category'] = $category;
        }

        $imageUrl = trim((string) ($input['image_url'] ?? ''));
        if ($imageUrl !== '') {
            $payload['imageUrl'] = $imageUrl;
        }

        $description = trim((string) ($input['description'] ?? ''));
        if ($description !== '') {
            $payload['description'] = $description;
        }

        if (isset($input['original_price']) && $input['original_price'] !== '' && $input['original_price'] !== null) {
            $payload['originalPrice'] = (int) $input['original_price'];
        }

        if (isset($input['prep_minutes']) && $input['prep_minutes'] !== '' && $input['prep_minutes'] !== null) {
            $payload['prepMinutes'] = (int) $input['prep_minutes'];
        }

        return $payload;
    }

    /**
     * @param  array<int, array>  $groups
     * @return array<int, array>
     */
    private function normalizeOptionGroups(array $groups): array
    {
        $normalized = [];

        foreach ($groups as $group) {
            if (! is_array($group)) {
                continue;
            }

            $options = [];
            foreach (($group['options'] ?? []) as $opt) {
                if (! is_array($opt)) {
                    continue;
                }
                $optPayload = [
                    'name' => trim((string) ($opt['name'] ?? '')),
                    'extraPrice' => (float) ($opt['extraPrice'] ?? $opt['extra_price'] ?? 0),
                    'available' => array_key_exists('available', $opt) ? (bool) $opt['available'] : true,
                ];
                if (! empty($opt['id']) && (int) $opt['id'] > 0) {
                    $optPayload['id'] = (int) $opt['id'];
                }
                $options[] = $optPayload;
            }

            $groupPayload = [
                'name' => trim((string) ($group['name'] ?? '')),
                'minSelect' => max(0, (int) ($group['minSelect'] ?? $group['min_select'] ?? 0)),
                'maxSelect' => max(1, (int) ($group['maxSelect'] ?? $group['max_select'] ?? 1)),
                'options' => $options,
            ];
            if (! empty($group['id']) && (int) $group['id'] > 0) {
                $groupPayload['id'] = (int) $group['id'];
            }

            $normalized[] = $groupPayload;
        }

        return $normalized;
    }
}
