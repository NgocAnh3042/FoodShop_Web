<?php

namespace App\Services;

use App\Exceptions\ShopApiException;
use Illuminate\Support\Facades\Session;

class CartService
{
    public const SESSION_KEY = 'foodhub_cart';

    private ?string $resolvedSignature = null;

    private ?array $resolvedCart = null;

    public function __construct(private readonly PublicCatalogService $catalog)
    {
    }

    /**
     * Đọc giỏ hàng thô từ session (không lưu giá).
     */
    public function raw(): array
    {
        $cart = Session::get(self::SESSION_KEY, []);
        if (! is_array($cart) || empty($cart['items']) || ! is_array($cart['items'])) {
            return ['restaurantId' => null, 'items' => []];
        }

        return [
            'restaurantId' => isset($cart['restaurantId']) ? (string) $cart['restaurantId'] : null,
            'items' => array_values($cart['items']),
        ];
    }

    /**
     * Đếm tổng số lượng món trong giỏ từ session mà không gọi API.
     */
    public function count(): int
    {
        $cart = $this->raw();
        $total = 0;

        foreach ($cart['items'] as $item) {
            $total += max(0, (int) ($item['quantity'] ?? 0));
        }

        return $total;
    }

    public function clear(): void
    {
        Session::forget(self::SESSION_KEY);
        $this->resolvedSignature = null;
        $this->resolvedCart = null;
    }

    /**
     * Thêm món vào giỏ; kiểm tra món thuộc một quán và validate optionGroups từ API.
     */
    public function addItem(
        string $restaurantId,
        string $dishId,
        int $quantity,
        array $optionIds = [],
        string $note = '',
        bool $confirmReplace = false
    ): array {
        $restaurantId = trim($restaurantId);
        $dishId = trim($dishId);
        $quantity = max(1, min(99, $quantity));
        $note = mb_substr(trim($note), 0, 500);

        if ($restaurantId === '' || ! ctype_digit($restaurantId) || $dishId === '' || ! ctype_digit($dishId)) {
            return ['status' => 'error', 'code' => 422, 'message' => 'Thông tin món ăn hoặc cửa hàng không hợp lệ.'];
        }

        $cart = $this->raw();
        if (! empty($cart['items']) && $cart['restaurantId'] !== null && $cart['restaurantId'] !== $restaurantId) {
            if (! $confirmReplace) {
                $currentStoreName = null;
                try {
                    $currentStoreName = $this->catalog->store($cart['restaurantId'])?->name;
                } catch (ShopApiException) {
                    $currentStoreName = null;
                }

                return [
                    'status' => 'conflict',
                    'code' => 409,
                    'currentRestaurantId' => $cart['restaurantId'],
                    'currentRestaurantName' => $currentStoreName,
                    'message' => 'Giỏ hàng hiện đang có món của quán khác. Bạn có muốn xóa giỏ cũ để thêm món này không?',
                ];
            }

            $cart = ['restaurantId' => null, 'items' => []];
        }

        $dish = $this->catalog->dish($dishId);
        if ($dish === null || ! $dish->is_available) {
            return ['status' => 'error', 'code' => 422, 'message' => 'Món ăn này hiện đã ngừng bán hoặc không tồn tại.'];
        }

        if ((string) $dish->store_id !== $restaurantId) {
            return ['status' => 'error', 'code' => 422, 'message' => 'Món ăn không thuộc cửa hàng đang chọn.'];
        }

        $normalizedOptionIds = $this->normalizeOptionIds($optionIds);
        $validationError = $this->validateDishOptions($dish, $normalizedOptionIds);
        if ($validationError !== null) {
            return ['status' => 'error', 'code' => 422, 'message' => $validationError];
        }

        $lineId = md5($dishId.'|'.implode(',', $normalizedOptionIds).'|'.mb_strtolower($note));
        $items = $cart['items'];
        $found = false;

        foreach ($items as &$item) {
            if (($item['lineId'] ?? '') === $lineId) {
                $item['quantity'] = min(99, max(1, (int) ($item['quantity'] ?? 1) + $quantity));
                $found = true;
                break;
            }
        }
        unset($item);

        if (! $found) {
            // Chỉ lưu ID, số lượng, tùy chọn, cờ có option và ghi chú — tuyệt đối không lưu giá
            $items[] = [
                'lineId' => $lineId,
                'dishId' => $dishId,
                'quantity' => $quantity,
                'optionIds' => $normalizedOptionIds,
                'hasOptions' => ($dish->option_groups ?? collect())->isNotEmpty(),
                'note' => $note,
            ];
        }

        Session::put(self::SESSION_KEY, [
            'restaurantId' => $restaurantId,
            'items' => array_values($items),
        ]);
        $this->resolvedSignature = null;
        $this->resolvedCart = null;

        return [
            'status' => 'ok',
            'count' => $this->count(),
            'lineId' => $lineId,
        ];
    }

    public function updateQuantity(string $lineId, int $quantity): array
    {
        $cart = $this->raw();
        if (empty($cart['items'])) {
            return ['status' => 'ok', 'count' => 0];
        }

        if ($quantity <= 0) {
            return $this->removeItem($lineId);
        }

        $quantity = min(99, $quantity);
        $updated = false;
        foreach ($cart['items'] as &$item) {
            if (($item['lineId'] ?? '') === $lineId) {
                $item['quantity'] = $quantity;
                $updated = true;
                break;
            }
        }
        unset($item);

        if (! $updated) {
            return ['status' => 'error', 'code' => 404, 'message' => 'Không tìm thấy món trong giỏ hàng.'];
        }

        Session::put(self::SESSION_KEY, $cart);
        $this->resolvedSignature = null;
        $this->resolvedCart = null;

        return ['status' => 'ok', 'count' => $this->count()];
    }

    public function removeItem(string $lineId): array
    {
        $cart = $this->raw();
        $remaining = array_values(array_filter(
            $cart['items'],
            fn (array $item) => ($item['lineId'] ?? '') !== $lineId
        ));

        if ($remaining === []) {
            $this->clear();

            return ['status' => 'ok', 'count' => 0];
        }

        Session::put(self::SESSION_KEY, [
            'restaurantId' => $cart['restaurantId'],
            'items' => $remaining,
        ]);
        $this->resolvedSignature = null;
        $this->resolvedCart = null;

        return ['status' => 'ok', 'count' => $this->count()];
    }

    /**
     * Lấy lại tên, giá, tùy chọn mới nhất từ PublicCatalogService khi hiển thị giỏ.
     * Tải GET /api/dishes?restaurantId=... một lượt (qua cache) và chỉ gọi GET /api/dishes/{id} cho món có optionGroups.
     */
    public function resolve(): array
    {
        $cart = $this->raw();
        $restaurantId = $cart['restaurantId'];
        if ($restaurantId === null || empty($cart['items'])) {
            return [
                'restaurantId' => null,
                'store' => null,
                'items' => collect(),
                'validItems' => collect(),
                'subtotal' => 0.0,
                'totalQuantity' => 0,
                'invalidCount' => 0,
                'canCheckout' => false,
                'storeClosed' => false,
            ];
        }

        $signature = md5((string) json_encode($cart));
        if ($this->resolvedSignature === $signature && $this->resolvedCart !== null) {
            return $this->resolvedCart;
        }

        ['store' => $store, 'dishes' => $storeDishes] = $this->catalog->loadStoreAndDishes($restaurantId);
        $storeDishesById = $storeDishes->keyBy('id')->all();

        $detailDishIds = [];
        foreach ($cart['items'] as $line) {
            $dishId = (string) ($line['dishId'] ?? '');
            $optionIds = $this->normalizeOptionIds($line['optionIds'] ?? []);
            $needsOptionGroups = $optionIds !== [] || (bool) ($line['hasOptions'] ?? false);

            if ($dishId !== '' && ($needsOptionGroups || ! array_key_exists($dishId, $storeDishesById))) {
                $detailDishIds[] = $dishId;
            }
        }

        $detailDishes = $detailDishIds !== [] ? $this->catalog->dishesByIds($detailDishIds) : [];

        $resolvedItems = [];
        $subtotal = 0.0;
        $totalQuantity = 0;
        $invalidCount = 0;

        foreach ($cart['items'] as $line) {
            $dishId = (string) ($line['dishId'] ?? '');
            $quantity = max(1, min(99, (int) ($line['quantity'] ?? 1)));
            $optionIds = $this->normalizeOptionIds($line['optionIds'] ?? []);
            $note = (string) ($line['note'] ?? '');
            $lineId = (string) ($line['lineId'] ?? '');

            $dish = array_key_exists($dishId, $detailDishes)
                ? $detailDishes[$dishId]
                : ($storeDishesById[$dishId] ?? null);

            if ($dish === null || ! $dish->is_available || (string) $dish->store_id !== $restaurantId) {
                $invalidCount++;
                $resolvedItems[] = (object) [
                    'line_id' => $lineId,
                    'dish_id' => $dishId,
                    'name' => $dish?->name ?? 'Món #'.$dishId,
                    'image_url' => $dish?->image_url,
                    'quantity' => $quantity,
                    'option_ids' => $optionIds,
                    'selected_options' => collect(),
                    'note' => $note,
                    'unit_price' => 0.0,
                    'line_total' => 0.0,
                    'available' => false,
                    'issue' => 'Món ăn hiện đã ngừng bán hoặc không còn tồn tại.',
                ];
                continue;
            }

            $optionError = $this->validateDishOptions($dish, $optionIds);
            if ($optionError !== null) {
                $invalidCount++;
                $resolvedItems[] = (object) [
                    'line_id' => $lineId,
                    'dish_id' => $dishId,
                    'name' => $dish->name,
                    'image_url' => $dish->image_url,
                    'quantity' => $quantity,
                    'option_ids' => $optionIds,
                    'selected_options' => collect(),
                    'note' => $note,
                    'unit_price' => 0.0,
                    'line_total' => 0.0,
                    'available' => false,
                    'issue' => 'Một số tùy chọn của món hiện không còn khả dụng. Vui lòng xóa và chọn lại.',
                ];
                continue;
            }

            $selectedOptions = $this->collectSelectedOptions($dish, $optionIds);
            $extraTotal = (float) $selectedOptions->sum('extra_price');
            $unitPrice = (float) $dish->price + $extraTotal;
            $lineTotal = $unitPrice * $quantity;

            $subtotal += $lineTotal;
            $totalQuantity += $quantity;

            $resolvedItems[] = (object) [
                'line_id' => $lineId,
                'dish_id' => $dishId,
                'name' => $dish->name,
                'image_url' => $dish->image_url,
                'quantity' => $quantity,
                'option_ids' => $optionIds,
                'selected_options' => $selectedOptions,
                'note' => $note,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'available' => true,
                'issue' => null,
            ];
        }

        $itemsCollection = collect($resolvedItems);
        $validItems = $itemsCollection->where('available', true)->values();
        $storeClosed = $store === null || $store->is_open === false;

        $resolvedCart = [
            'restaurantId' => $restaurantId,
            'store' => $store,
            'items' => $itemsCollection,
            'validItems' => $validItems,
            'subtotal' => $subtotal,
            'totalQuantity' => $totalQuantity,
            'invalidCount' => $invalidCount,
            'storeClosed' => $storeClosed,
            'canCheckout' => $validItems->isNotEmpty() && $invalidCount === 0 && ! $storeClosed,
        ];

        $this->resolvedSignature = $signature;
        $this->resolvedCart = $resolvedCart;

        return $resolvedCart;
    }

    private function normalizeOptionIds(array $optionIds): array
    {
        $ids = [];
        foreach ($optionIds as $id) {
            $str = trim((string) $id);
            if ($str !== '' && ctype_digit($str) && (int) $str > 0) {
                $ids[(int) $str] = (string) ((int) $str);
            }
        }
        ksort($ids);

        return array_values($ids);
    }

    private function validateDishOptions(object $dish, array $optionIds): ?string
    {
        $groups = $dish->option_groups ?? collect();
        $optionToGroup = [];
        $groupCounts = [];

        foreach ($groups as $group) {
            $groupId = (string) $group->id;
            $groupCounts[$groupId] = 0;
            foreach ($group->options as $option) {
                if ($option->available) {
                    $optionToGroup[(string) $option->id] = $groupId;
                }
            }
        }

        foreach ($optionIds as $optionId) {
            if (! isset($optionToGroup[$optionId])) {
                return 'Tùy chọn món không hợp lệ hoặc đã hết hàng.';
            }
            $groupId = $optionToGroup[$optionId];
            $groupCounts[$groupId]++;
        }

        foreach ($groups as $group) {
            $groupId = (string) $group->id;
            $count = $groupCounts[$groupId] ?? 0;
            $min = max(0, (int) $group->min_select);
            $max = max(0, (int) $group->max_select);

            if ($min > 0 && $count < $min) {
                return 'Vui lòng chọn ít nhất '.$min.' tùy chọn cho mục "'.$group->name.'".';
            }
            if ($max > 0 && $count > $max) {
                return 'Chỉ được chọn tối đa '.$max.' tùy chọn cho mục "'.$group->name.'".';
            }
        }

        return null;
    }

    private function collectSelectedOptions(object $dish, array $optionIds)
    {
        if ($optionIds === []) {
            return collect();
        }

        $lookup = [];
        foreach (($dish->option_groups ?? collect()) as $group) {
            foreach ($group->options as $option) {
                $lookup[(string) $option->id] = (object) [
                    'id' => (string) $option->id,
                    'group_name' => $group->name,
                    'name' => $option->name,
                    'extra_price' => (float) $option->extra_price,
                ];
            }
        }

        $selected = [];
        foreach ($optionIds as $id) {
            if (isset($lookup[$id])) {
                $selected[] = $lookup[$id];
            }
        }

        return collect($selected);
    }
}
