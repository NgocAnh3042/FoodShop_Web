<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\CartService;
use App\Services\PublicCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Lấy chi tiết món ăn kèm optionGroups từ API cho modal chọn món.
     */
    public function dishDetail(string $dish, PublicCatalogService $catalog): JsonResponse
    {
        if (! ctype_digit($dish)) {
            return response()->json(['message' => 'Mã món ăn không hợp lệ.'], 404);
        }

        try {
            $detail = $catalog->dish($dish);
        } catch (ShopApiException $exception) {
            return response()->json(['message' => $exception->apiMessage], $exception->status);
        }

        if ($detail === null || ! $detail->is_available) {
            return response()->json(['message' => 'Món ăn hiện đã ngừng bán hoặc không tồn tại.'], 404);
        }

        $groups = collect($detail->option_groups ?? [])->map(function (object $group): array {
            return [
                'id' => $group->id,
                'name' => $group->name,
                'minSelect' => $group->min_select,
                'maxSelect' => $group->max_select,
                'required' => $group->required,
                'options' => collect($group->options ?? [])->map(fn (object $opt): array => [
                    'id' => $opt->id,
                    'groupId' => $opt->group_id,
                    'name' => $opt->name,
                    'extraPrice' => $opt->extra_price,
                    'available' => $opt->available,
                ])->values()->all(),
            ];
        })->values()->all();

        return response()->json([
            'id' => $detail->id,
            'restaurantId' => $detail->store_id,
            'restaurantName' => $detail->store?->name ?? 'Quán đối tác',
            'name' => $detail->name,
            'price' => $detail->price,
            'originalPrice' => $detail->original_price,
            'imageUrl' => $detail->image_url ?? '',
            'description' => $detail->description ?? '',
            'optionGroups' => $groups,
        ]);
    }

    public function add(Request $request, CartService $cart): JsonResponse
    {
        $validated = $request->validate([
            'restaurant_id' => ['required', 'string', 'max:32'],
            'dish_id' => ['required', 'string', 'max:32'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'option_ids' => ['nullable', 'array'],
            'option_ids.*' => ['nullable', 'string', 'max:32'],
            'note' => ['nullable', 'string', 'max:500'],
            'confirm_replace' => ['nullable', 'boolean'],
        ]);

        try {
            $result = $cart->addItem(
                restaurantId: (string) $validated['restaurant_id'],
                dishId: (string) $validated['dish_id'],
                quantity: (int) ($validated['quantity'] ?? 1),
                optionIds: (array) ($validated['option_ids'] ?? []),
                note: (string) ($validated['note'] ?? ''),
                confirmReplace: (bool) ($validated['confirm_replace'] ?? false),
            );
        } catch (ShopApiException $exception) {
            return response()->json(['message' => $exception->apiMessage], $exception->status);
        }

        if ($result['status'] === 'conflict') {
            return response()->json([
                'status' => 'conflict',
                'currentRestaurantId' => $result['currentRestaurantId'],
                'currentRestaurantName' => $result['currentRestaurantName'],
                'message' => $result['message'],
            ], 409);
        }

        if ($result['status'] === 'error') {
            return response()->json(['message' => $result['message']], (int) ($result['code'] ?? 422));
        }

        return response()->json([
            'ok' => true,
            'count' => $result['count'],
            'lineId' => $result['lineId'],
            'message' => 'Đã thêm món vào giỏ hàng.',
        ]);
    }

    public function update(Request $request, string $lineId, CartService $cart): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $result = $cart->updateQuantity($lineId, (int) $validated['quantity']);

        if ($request->expectsJson()) {
            if (($result['status'] ?? '') === 'error') {
                return response()->json(['message' => $result['message']], (int) ($result['code'] ?? 404));
            }

            return response()->json(['ok' => true, 'count' => $result['count']]);
        }

        if (($result['status'] ?? '') === 'error') {
            return redirect()->route('cart')->withErrors(['cart' => $result['message']]);
        }

        return redirect()->route('cart')->with('status', 'Đã cập nhật giỏ hàng.');
    }

    public function remove(Request $request, string $lineId, CartService $cart): JsonResponse|RedirectResponse
    {
        $result = $cart->removeItem($lineId);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'count' => $result['count']]);
        }

        return redirect()->route('cart')->with('status', 'Đã xóa món khỏi giỏ hàng.');
    }

    public function clear(Request $request, CartService $cart): JsonResponse|RedirectResponse
    {
        $cart->clear();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'count' => 0]);
        }

        return redirect()->route('cart')->with('status', 'Đã làm trống giỏ hàng.');
    }
}
