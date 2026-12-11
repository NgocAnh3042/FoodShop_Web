<?php

namespace App\Services;

use App\Exceptions\ShopApiException;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

class PublicCatalogService
{
    public const STORES_TTL_SECONDS = 300;

    public const CATEGORIES_TTL_SECONDS = 300;

    public const PROMOTIONS_TTL_SECONDS = 300;

    public const DISHES_TTL_SECONDS = 120;

    private const TRACKED_KEYS_CACHE_KEY = 'public_catalog:tracked_keys';

    private const PAGE_LIMIT = 200;

    private const MAX_PAGES = 5;

    public function __construct(private readonly ShopApiClient $api)
    {
    }

    /**
     * Xóa toàn bộ cache catalog công khai (theo từng endpoint, không ảnh hưởng dữ liệu phiên/user).
     */
    public function clearCache(): int
    {
        $fixedKeys = [
            'public_catalog:stores',
            'public_catalog:dishes:all',
            'public_catalog:categories:all',
            'public_catalog:promotions',
        ];

        $tracked = Cache::get(self::TRACKED_KEYS_CACHE_KEY, []);
        $allKeys = array_values(array_unique(array_merge(
            $fixedKeys,
            is_array($tracked) ? array_filter($tracked, 'is_string') : []
        )));

        $cleared = 0;
        foreach ($allKeys as $key) {
            if (Cache::forget($key)) {
                $cleared++;
            }
        }
        Cache::forget(self::TRACKED_KEYS_CACHE_KEY);

        return $cleared;
    }

    /**
     * Tải song song danh sách cửa hàng, món ăn, danh mục và khuyến mãi (dùng cho Home/Menu/Deals).
     *
     * @return array{stores: Collection, dishes: Collection, categories: Collection, promotions: Collection}
     */
    public function loadCatalogBundle(bool $includeCategories = true): array
    {
        $poolRequests = [];
        $cachedStores = Cache::get('public_catalog:stores');
        $cachedRawDishes = Cache::get('public_catalog:dishes:all');
        $cachedCategories = $includeCategories ? Cache::get('public_catalog:categories:all') : collect();
        $cachedPromotions = Cache::get('public_catalog:promotions');

        if (! $cachedStores instanceof Collection) {
            $poolRequests['stores'] = [
                'path' => '/api/stores',
                'query' => ['limit' => self::PAGE_LIMIT, 'offset' => 0],
                'withToken' => false,
            ];
        }
        if (! is_array($cachedRawDishes)) {
            $poolRequests['dishes'] = [
                'path' => '/api/dishes',
                'query' => ['limit' => self::PAGE_LIMIT, 'offset' => 0],
                'withToken' => false,
            ];
        }
        if ($includeCategories && ! $cachedCategories instanceof Collection) {
            $poolRequests['categories'] = [
                'path' => '/api/categories',
                'query' => ['limit' => self::PAGE_LIMIT, 'offset' => 0],
                'withToken' => false,
            ];
        }
        if (! $cachedPromotions instanceof Collection) {
            $poolRequests['promotions'] = [
                'path' => '/api/promotions',
                'query' => [],
                'withToken' => false,
            ];
        }

        $poolResults = $poolRequests !== []
            ? $this->api->withoutToken()->getPool($poolRequests)
            : [];

        $stores = $cachedStores instanceof Collection
            ? $cachedStores
            : $this->cacheStoresFromFirstPage($this->resolvePoolResult($poolResults['stores'], '/api/stores', [
                'limit' => self::PAGE_LIMIT,
                'offset' => 0,
            ]));

        $storesById = $stores->keyBy('id')->all();

        $rawDishes = is_array($cachedRawDishes)
            ? $cachedRawDishes
            : $this->cacheDishesFromFirstPage(null, $this->resolvePoolResult($poolResults['dishes'], '/api/dishes', [
                'limit' => self::PAGE_LIMIT,
                'offset' => 0,
            ]));

        $dishes = $this->normalizeDishRows($rawDishes, $storesById);

        $categories = $includeCategories
            ? ($cachedCategories instanceof Collection
                ? $cachedCategories
                : $this->cacheCategoriesFromFirstPage(null, $this->resolvePoolResult($poolResults['categories'], '/api/categories', [
                    'limit' => self::PAGE_LIMIT,
                    'offset' => 0,
                ])))
            : collect();

        $promotions = $cachedPromotions instanceof Collection
            ? $cachedPromotions
            : $this->cachePromotionsFromRaw($this->resolvePoolResult($poolResults['promotions'], '/api/promotions', []));

        return [
            'stores' => $stores,
            'dishes' => $dishes,
            'categories' => $categories,
            'promotions' => $promotions,
        ];
    }

    /**
     * Tải song song chi tiết quán, món của quán và danh mục của quán (dùng cho /shop/{id}).
     *
     * @return array{store: ?object, dishes: Collection, categories: Collection}
     */
    public function loadStoreBundle(string $storeId): array
    {
        $storeCacheKey = 'public_catalog:store:'.$storeId;
        $dishesCacheKey = 'public_catalog:dishes:'.$storeId;
        $categoriesCacheKey = 'public_catalog:categories:'.$storeId;

        $cachedStore = Cache::get($storeCacheKey);
        $cachedRawDishes = Cache::get($dishesCacheKey);
        $cachedCategories = Cache::get($categoriesCacheKey);

        $poolRequests = [];
        if (! is_object($cachedStore)) {
            $poolRequests['store'] = [
                'path' => '/api/stores/'.$storeId,
                'query' => [],
                'withToken' => false,
            ];
        }
        if (! is_array($cachedRawDishes)) {
            $poolRequests['dishes'] = [
                'path' => '/api/dishes',
                'query' => ['restaurantId' => $storeId, 'limit' => self::PAGE_LIMIT, 'offset' => 0],
                'withToken' => false,
            ];
        }
        if (! $cachedCategories instanceof Collection) {
            $poolRequests['categories'] = [
                'path' => '/api/categories',
                'query' => ['restaurantId' => $storeId, 'limit' => self::PAGE_LIMIT, 'offset' => 0],
                'withToken' => false,
            ];
        }

        $poolResults = $poolRequests !== []
            ? $this->api->withoutToken()->getPool($poolRequests)
            : [];

        $store = is_object($cachedStore) ? $cachedStore : null;
        if (! is_object($cachedStore)) {
            try {
                $row = $this->resolvePoolResult($poolResults['store'], '/api/stores/'.$storeId, []);
                $store = is_array($row) ? $this->cacheStoreFromRaw($storeId, $row) : null;
            } catch (ShopApiException $exception) {
                if ($exception->isNotFound()) {
                    return ['store' => null, 'dishes' => collect(), 'categories' => collect()];
                }

                throw $exception;
            }
        }

        if ($store === null) {
            return ['store' => null, 'dishes' => collect(), 'categories' => collect()];
        }

        $rawDishes = is_array($cachedRawDishes)
            ? $cachedRawDishes
            : $this->cacheDishesFromFirstPage($storeId, $this->resolvePoolResult($poolResults['dishes'], '/api/dishes', [
                'restaurantId' => $storeId,
                'limit' => self::PAGE_LIMIT,
                'offset' => 0,
            ]), ['restaurantId' => $storeId]);

        $dishes = $this->normalizeDishRows($rawDishes, [$store->id => $store]);

        $categories = $cachedCategories instanceof Collection
            ? $cachedCategories
            : $this->cacheCategoriesFromFirstPage($storeId, $this->resolvePoolResult($poolResults['categories'], '/api/categories', [
                'restaurantId' => $storeId,
                'limit' => self::PAGE_LIMIT,
                'offset' => 0,
            ]), ['restaurantId' => $storeId]);

        return [
            'store' => $store,
            'dishes' => $dishes,
            'categories' => $categories,
        ];
    }

    /**
     * Tải song song danh sách chi tiết nhiều món ăn theo ID (dùng cho món có optionGroups trong giỏ).
     *
     * @param  array<int, string>  $dishIds
     * @return array<string, ?object>
     */
    public function dishesByIds(array $dishIds): array
    {
        $uniqueIds = array_values(array_unique(array_filter(
            array_map(fn ($id) => trim((string) $id), $dishIds),
            fn (string $id) => $id !== ''
        )));

        if ($uniqueIds === []) {
            return [];
        }

        $resolved = [];
        $poolRequests = [];

        foreach ($uniqueIds as $id) {
            $cached = Cache::get('public_catalog:dish:'.$id);
            if (is_object($cached)) {
                $resolved[$id] = $cached;
            } else {
                $poolRequests['dish:'.$id] = [
                    'path' => '/api/dishes/'.$id,
                    'query' => [],
                    'withToken' => false,
                ];
            }
        }

        if ($poolRequests === []) {
            return $resolved;
        }

        $poolResults = $this->api->withoutToken()->getPool($poolRequests);

        foreach ($uniqueIds as $id) {
            if (array_key_exists($id, $resolved)) {
                continue;
            }

            try {
                $row = $this->resolvePoolResult($poolResults['dish:'.$id] ?? null, '/api/dishes/'.$id, []);
                $resolved[$id] = is_array($row) ? $this->cacheDishFromRaw($id, $row) : null;
            } catch (ShopApiException $exception) {
                if ($exception->isNotFound()) {
                    $resolved[$id] = null;
                    continue;
                }

                throw $exception;
            }
        }

        return $resolved;
    }

    public function hasStoreCache(string $id): bool
    {
        return is_object(Cache::get('public_catalog:store:'.$id));
    }

    public function hasDishesCache(?string $restaurantId = null): bool
    {
        $scope = $restaurantId !== null && $restaurantId !== '' ? $restaurantId : 'all';

        return is_array(Cache::get('public_catalog:dishes:'.$scope));
    }

    public function hasDishCache(string $id): bool
    {
        return is_object(Cache::get('public_catalog:dish:'.$id));
    }

    public function hasPromotionsCache(): bool
    {
        return Cache::get('public_catalog:promotions') instanceof Collection;
    }

    /**
     * Tải song song chi tiết quán và danh sách món của quán (dùng khi resolve giỏ hàng).
     *
     * @return array{store: ?object, dishes: Collection}
     */
    public function loadStoreAndDishes(string $storeId): array
    {
        $storeCacheKey = 'public_catalog:store:'.$storeId;
        $dishesCacheKey = 'public_catalog:dishes:'.$storeId;

        $cachedStore = Cache::get($storeCacheKey);
        $cachedRawDishes = Cache::get($dishesCacheKey);

        $poolRequests = [];
        if (! is_object($cachedStore)) {
            $poolRequests['store'] = [
                'path' => '/api/stores/'.$storeId,
                'query' => [],
                'withToken' => false,
            ];
        }
        if (! is_array($cachedRawDishes)) {
            $poolRequests['dishes'] = [
                'path' => '/api/dishes',
                'query' => ['restaurantId' => $storeId, 'limit' => self::PAGE_LIMIT, 'offset' => 0],
                'withToken' => false,
            ];
        }

        $poolResults = $poolRequests !== []
            ? $this->api->withoutToken()->getPool($poolRequests)
            : [];

        $store = is_object($cachedStore) ? $cachedStore : null;
        if (! is_object($cachedStore)) {
            try {
                $row = $this->resolvePoolResult($poolResults['store'] ?? null, '/api/stores/'.$storeId, []);
                $store = $this->cacheStoreFromRaw($storeId, $row);
            } catch (ShopApiException $exception) {
                if (! $exception->isNotFound()) {
                    throw $exception;
                }
            }
        }

        $rawDishes = is_array($cachedRawDishes)
            ? $cachedRawDishes
            : $this->cacheDishesFromFirstPage($storeId, $this->resolvePoolResult($poolResults['dishes'] ?? null, '/api/dishes', [
                'restaurantId' => $storeId,
                'limit' => self::PAGE_LIMIT,
                'offset' => 0,
            ]), ['restaurantId' => $storeId]);

        $storesById = $store !== null ? [$store->id => $store] : [];

        return [
            'store' => $store,
            'dishes' => $this->normalizeDishRows($rawDishes, $storesById),
        ];
    }

    public function cacheStoreFromRaw(string $id, mixed $row): ?object
    {
        if (! is_array($row)) {
            return null;
        }

        $store = $this->normalizeStore($row, true);
        $this->putTrackedCache('public_catalog:store:'.$id, $store, self::STORES_TTL_SECONDS);

        return $store;
    }

    public function cacheDishFromRaw(string $id, mixed $row): ?object
    {
        if (! is_array($row)) {
            return null;
        }

        $dish = $this->normalizeDish($row);
        $this->putTrackedCache('public_catalog:dish:'.$id, $dish, self::DISHES_TTL_SECONDS);

        return $dish;
    }

    public function cacheDishesFromFirstPage(?string $restaurantId, mixed $firstBatch, array $extraQuery = []): array
    {
        $rows = $this->completePaginatedRows('/api/dishes', $firstBatch, $extraQuery);
        $scope = $restaurantId !== null && $restaurantId !== '' ? $restaurantId : 'all';
        $this->putTrackedCache('public_catalog:dishes:'.$scope, $rows, self::DISHES_TTL_SECONDS);

        return $rows;
    }

    public function cachePromotionsFromRaw(mixed $rows): Collection
    {
        $normalized = $this->normalizePromotions($rows);
        Cache::put('public_catalog:promotions', $normalized, now()->addSeconds(self::PROMOTIONS_TTL_SECONDS));

        return $normalized;
    }

    /**
     * Lấy danh sách cửa hàng công khai (có cache 300 giây).
     */
    public function stores(): Collection
    {
        return Cache::remember('public_catalog:stores', now()->addSeconds(self::STORES_TTL_SECONDS), function () {
            $rows = $this->fetchAllPages('/api/stores');

            return collect($rows)
                ->filter(fn (mixed $row) => is_array($row))
                ->map(fn (array $row) => $this->normalizeStore($row, false))
                ->values();
        });
    }

    /**
     * Lấy chi tiết 1 cửa hàng theo ID; trả về null nếu không tìm thấy (404).
     */
    public function store(string $id): ?object
    {
        $cacheKey = 'public_catalog:store:'.$id;
        $cached = Cache::get($cacheKey);
        if (is_object($cached)) {
            return $cached;
        }

        try {
            $row = $this->fetchPublic('/api/stores/'.$id);
        } catch (ShopApiException $exception) {
            if ($exception->isNotFound()) {
                return null;
            }

            throw $exception;
        }

        return $this->cacheStoreFromRaw($id, $row);
    }

    /**
     * Lấy danh sách món ăn đang mở bán (toàn hệ thống hoặc theo restaurantId, cache 120 giây).
     */
    public function dishes(?string $restaurantId = null, array $storesById = []): Collection
    {
        $scope = $restaurantId !== null && $restaurantId !== '' ? $restaurantId : 'all';
        $cacheKey = 'public_catalog:dishes:'.$scope;
        $rawRows = Cache::get($cacheKey);

        if (! is_array($rawRows)) {
            $query = [];
            if ($restaurantId !== null && $restaurantId !== '') {
                $query['restaurantId'] = $restaurantId;
            }

            $rawRows = $this->fetchAllPages('/api/dishes', $query);
            $this->putTrackedCache($cacheKey, $rawRows, self::DISHES_TTL_SECONDS);
        }

        return $this->normalizeDishRows($rawRows, $storesById);
    }

    /**
     * Lấy chi tiết 1 món ăn theo ID; trả về null nếu không tìm thấy (404).
     */
    public function dish(string $id): ?object
    {
        $cacheKey = 'public_catalog:dish:'.$id;
        $cached = Cache::get($cacheKey);
        if (is_object($cached)) {
            return $cached;
        }

        try {
            $row = $this->fetchPublic('/api/dishes/'.$id);
        } catch (ShopApiException $exception) {
            if ($exception->isNotFound()) {
                return null;
            }

            throw $exception;
        }

        return $this->cacheDishFromRaw($id, $row);
    }

    /**
     * Lấy danh mục món ăn (toàn hệ thống hoặc theo cửa hàng, cache 300 giây).
     */
    public function categories(?string $restaurantId = null): Collection
    {
        $scope = $restaurantId !== null && $restaurantId !== '' ? $restaurantId : 'all';
        $cacheKey = 'public_catalog:categories:'.$scope;
        $cached = Cache::get($cacheKey);

        if ($cached instanceof Collection) {
            return $cached;
        }

        $query = [];
        if ($restaurantId !== null && $restaurantId !== '') {
            $query['restaurantId'] = $restaurantId;
        }

        $rows = $this->fetchAllPages('/api/categories', $query);

        $categories = collect($rows)
            ->filter(fn (mixed $row) => is_array($row) && trim((string) ($row['name'] ?? '')) !== '')
            ->map(fn (array $row) => $this->normalizeCategory($row))
            ->values();

        $this->putTrackedCache($cacheKey, $categories, self::CATEGORIES_TTL_SECONDS);

        return $categories;
    }

    /**
     * Lấy danh sách khuyến mãi / voucher đang còn hiệu lực (cache 300 giây).
     */
    public function promotions(): Collection
    {
        return Cache::remember('public_catalog:promotions', now()->addSeconds(self::PROMOTIONS_TTL_SECONDS), function () {
            return $this->normalizePromotions($this->fetchPublic('/api/promotions'));
        });
    }

    /**
     * Bổ sung số món thật và danh mục thật từ danh sách món vào từng cửa hàng.
     */
    public function enrichStoresWithDishes(Collection $stores, Collection $dishes): Collection
    {
        $grouped = $dishes->groupBy('store_id');

        return $stores->map(function (object $store) use ($grouped) {
            $storeDishes = $grouped->get($store->id, collect());
            $store->dishes_count = $storeDishes->count();
            $store->categories = $storeDishes
                ->pluck('category_name')
                ->filter(fn (?string $name) => $name !== null && $name !== '')
                ->unique()
                ->map(fn (string $name) => (object) ['name' => $name])
                ->values();

            return $store;
        });
    }

    private function cacheStoresFromFirstPage(mixed $firstBatch): Collection
    {
        $rows = $this->completePaginatedRows('/api/stores', $firstBatch);
        $stores = collect($rows)
            ->filter(fn (mixed $row) => is_array($row))
            ->map(fn (array $row) => $this->normalizeStore($row, false))
            ->values();

        Cache::put('public_catalog:stores', $stores, now()->addSeconds(self::STORES_TTL_SECONDS));

        return $stores;
    }

    private function cacheCategoriesFromFirstPage(?string $restaurantId, mixed $firstBatch, array $extraQuery = []): Collection
    {
        $rows = $this->completePaginatedRows('/api/categories', $firstBatch, $extraQuery);
        $categories = collect($rows)
            ->filter(fn (mixed $row) => is_array($row) && trim((string) ($row['name'] ?? '')) !== '')
            ->map(fn (array $row) => $this->normalizeCategory($row))
            ->values();

        $scope = $restaurantId !== null && $restaurantId !== '' ? $restaurantId : 'all';
        $this->putTrackedCache('public_catalog:categories:'.$scope, $categories, self::CATEGORIES_TTL_SECONDS);

        return $categories;
    }

    private function normalizeDishRows(array $rawRows, array $storesById = []): Collection
    {
        return collect($rawRows)
            ->filter(fn (mixed $row) => is_array($row) && ($row['available'] ?? true) === true)
            ->map(fn (array $row) => $this->normalizeDish($row, $storesById))
            ->values();
    }

    private function normalizePromotions(mixed $rows): Collection
    {
        if (! is_array($rows)) {
            return collect();
        }

        $now = now();

        return collect($rows)
            ->filter(fn (mixed $row) => is_array($row))
            ->map(fn (array $row) => $this->normalizeVoucher($row))
            ->filter(function (object $voucher) use ($now): bool {
                if ($voucher->status !== 'active') {
                    return false;
                }
                if ($voucher->starts_at !== null && $voucher->starts_at->isAfter($now)) {
                    return false;
                }
                if ($voucher->ends_at !== null && $voucher->ends_at->isBefore($now)) {
                    return false;
                }

                return true;
            })
            ->values();
    }

    private function putTrackedCache(string $key, mixed $value, int $ttlSeconds): void
    {
        Cache::put($key, $value, now()->addSeconds($ttlSeconds));

        $tracked = Cache::get(self::TRACKED_KEYS_CACHE_KEY, []);
        if (! is_array($tracked)) {
            $tracked = [];
        }
        if (! in_array($key, $tracked, true)) {
            $tracked[] = $key;
            Cache::put(self::TRACKED_KEYS_CACHE_KEY, $tracked, now()->addDay());
        }
    }

    private function resolvePoolResult(?array $result, string $path, array $query = []): mixed
    {
        if (! is_array($result)) {
            return $this->fetchPublic($path, $query);
        }

        if ($result['ok'] ?? false) {
            return $result['data'] ?? null;
        }

        $exception = $result['exception'] ?? null;
        if ($exception instanceof ShopApiException) {
            if ($exception->isUnauthorized()) {
                return $this->api->withoutToken()->get($path, $query);
            }

            throw $exception;
        }

        throw new ShopApiException(503, 'Không thể kết nối máy chủ API. Vui lòng thử lại sau.');
    }

    private function completePaginatedRows(string $path, mixed $firstBatch, array $extraQuery = []): array
    {
        if (! is_array($firstBatch)) {
            return [];
        }

        $items = array_values($firstBatch);
        if (count($items) < self::PAGE_LIMIT) {
            return $items;
        }

        for ($page = 1; $page < self::MAX_PAGES; $page++) {
            $query = array_merge($extraQuery, [
                'limit' => self::PAGE_LIMIT,
                'offset' => $page * self::PAGE_LIMIT,
            ]);

            $batch = $this->fetchPublic($path, $query);
            if (! is_array($batch)) {
                break;
            }

            $batchItems = array_values($batch);
            $items = array_merge($items, $batchItems);

            if (count($batchItems) < self::PAGE_LIMIT) {
                break;
            }
        }

        return $items;
    }

    /**
     * Gọi endpoint công khai không token; nếu nhận 401 thì thử lại 1 lần không token.
     */
    private function fetchPublic(string $path, array $query = []): mixed
    {
        try {
            return $this->api->withoutToken()->get($path, $query);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->api->withoutToken()->get($path, $query);
            }

            throw $exception;
        }
    }

    /**
     * Tải toàn bộ danh sách qua limit/offset (tối đa MAX_PAGES trang).
     */
    private function fetchAllPages(string $path, array $extraQuery = []): array
    {
        $items = [];

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $query = array_merge($extraQuery, [
                'limit' => self::PAGE_LIMIT,
                'offset' => $page * self::PAGE_LIMIT,
            ]);

            $batch = $this->fetchPublic($path, $query);
            if (! is_array($batch)) {
                break;
            }

            $batchItems = array_values($batch);
            $items = array_merge($items, $batchItems);

            if (count($batchItems) < self::PAGE_LIMIT) {
                break;
            }
        }

        return $items;
    }

    private function normalizeStore(array $row, bool $isDetail): object
    {
        $rawDelivery = trim((string) ($row['deliveryTime'] ?? ''));
        $deliveryTime = null;
        if ($rawDelivery !== '') {
            $deliveryTime = ctype_digit($rawDelivery) ? $rawDelivery.' phút' : $rawDelivery;
        }

        $rating = isset($row['rating']) && is_numeric($row['rating']) && (float) $row['rating'] > 0
            ? (float) $row['rating']
            : null;

        return (object) [
            'id' => (string) ($row['id'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'description' => $this->nullableString($row['description'] ?? null),
            'cover_url' => $this->nullableString($row['coverImage'] ?? null),
            'logo_url' => $this->nullableString($row['avatarUrl'] ?? null),
            'address_line' => $this->nullableString($row['address'] ?? null),
            'district' => null,
            'city' => null,
            'phone' => $this->nullableString($row['phone'] ?? null),
            'email' => $this->nullableString($row['email'] ?? null),
            'open_time' => $this->nullableString($row['openTime'] ?? null),
            'close_time' => $this->nullableString($row['closeTime'] ?? null),
            'delivery_time' => $deliveryTime,
            'shipping_fee' => isset($row['shippingFee']) && is_numeric($row['shippingFee'])
                ? (float) $row['shippingFee']
                : null,
            'avg_prep_minutes' => null,
            'rating_avg' => $rating,
            'rating_count' => null,
            'is_open' => array_key_exists('isOpen', $row) && $row['isOpen'] !== null
                ? (bool) $row['isOpen']
                : null,
            'merchant' => null,
            'categories' => collect(),
            'dishes_count' => null,
        ];
    }

    private function normalizeDish(array $row, array $storesById = []): object
    {
        $storeId = (string) ($row['restaurantId'] ?? '');
        $categoryName = $this->nullableString($row['category'] ?? null);
        $store = $storesById[$storeId] ?? null;
        $storeName = $this->nullableString($row['storeName'] ?? $row['restaurantName'] ?? null);

        if ($store === null && $storeName !== null) {
            $store = (object) [
                'id' => $storeId,
                'name' => $storeName,
            ];
        }

        $optionGroups = collect($row['optionGroups'] ?? [])
            ->filter(fn (mixed $group) => is_array($group))
            ->map(function (array $group): object {
                $options = collect($group['options'] ?? [])
                    ->filter(fn (mixed $option) => is_array($option))
                    ->map(fn (array $option): object => (object) [
                        'id' => (string) ($option['id'] ?? ''),
                        'group_id' => (string) ($option['groupId'] ?? ($group['id'] ?? '')),
                        'name' => (string) ($option['name'] ?? ''),
                        'extra_price' => (float) ($option['extraPrice'] ?? 0),
                        'available' => (bool) ($option['available'] ?? true),
                        'sort_order' => (int) ($option['sortOrder'] ?? 0),
                    ])
                    ->values();

                return (object) [
                    'id' => (string) ($group['id'] ?? ''),
                    'name' => (string) ($group['name'] ?? ''),
                    'min_select' => (int) ($group['minSelect'] ?? 0),
                    'max_select' => (int) ($group['maxSelect'] ?? 1),
                    'required' => (bool) ($group['required'] ?? ((int) ($group['minSelect'] ?? 0) > 0)),
                    'sort_order' => (int) ($group['sortOrder'] ?? 0),
                    'options' => $options,
                ];
            })
            ->values();

        return (object) [
            'id' => (string) ($row['id'] ?? ''),
            'store_id' => $storeId,
            'name' => (string) ($row['name'] ?? ''),
            'price' => (float) ($row['price'] ?? 0),
            'original_price' => isset($row['originalPrice']) && is_numeric($row['originalPrice'])
                ? (float) $row['originalPrice']
                : null,
            'image_url' => $this->nullableString($row['imageUrl'] ?? null),
            'description' => $this->nullableString($row['description'] ?? null),
            'is_available' => (bool) ($row['available'] ?? true),
            'rating_avg' => array_key_exists('ratingAvg', $row) && $row['ratingAvg'] !== null && is_numeric($row['ratingAvg'])
                ? (float) $row['ratingAvg']
                : null,
            'rating_count' => array_key_exists('ratingCount', $row) && $row['ratingCount'] !== null && is_numeric($row['ratingCount'])
                ? (int) $row['ratingCount']
                : null,
            'prep_minutes' => null,
            'stock_quantity' => null,
            'category_name' => $categoryName,
            'category' => $categoryName !== null ? (object) ['name' => $categoryName] : null,
            'store' => $store,
            'option_groups' => $optionGroups,
        ];
    }

    private function normalizeCategory(array $row): object
    {
        $name = trim((string) ($row['name'] ?? ''));
        $count = (int) ($row['dishCount'] ?? 0);

        return (object) [
            'id' => $name,
            'name' => $name,
            'dish_count' => $count,
            'dishes_count' => $count,
        ];
    }

    private function normalizeVoucher(array $row): object
    {
        $maxDiscount = isset($row['maxDiscount']) && is_numeric($row['maxDiscount']) && (float) $row['maxDiscount'] > 0
            ? (float) $row['maxDiscount']
            : null;

        return (object) [
            'id' => (string) ($row['id'] ?? ''),
            'code' => (string) ($row['code'] ?? ''),
            'title' => (string) ($row['title'] ?? ''),
            'description' => $this->nullableString($row['description'] ?? null),
            'image_url' => $this->nullableString($row['imageUrl'] ?? null),
            'discount_type' => (string) ($row['type'] ?? 'fixed'),
            'discount_value' => (float) ($row['value'] ?? 0),
            'max_discount' => $maxDiscount,
            'min_order_amount' => (float) ($row['minOrderValue'] ?? 0),
            'status' => mb_strtolower(trim((string) ($row['status'] ?? 'active'))),
            'starts_at' => $this->parseDate($row['startDate'] ?? null),
            'ends_at' => $this->parseDate($row['endDate'] ?? null),
            'store' => null,
        ];
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
