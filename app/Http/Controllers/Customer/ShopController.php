<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\PublicCatalogService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function show(Request $request, string $store, PublicCatalogService $catalog): View|Response
    {
        if (! ctype_digit($store)) {
            abort(404);
        }

        try {
            $bundle = $catalog->loadStoreBundle($store);
            $storeObj = $bundle['store'];
            if ($storeObj === null) {
                abort(404);
            }

            $allDishes = $bundle['dishes'];
            $categories = $bundle['categories']
                ->filter(fn (object $cat) => $cat->dishes_count > 0)
                ->values();
        } catch (ShopApiException $exception) {
            return response()->view('customer.api-unavailable', [
                'title' => 'Thông tin quán ăn',
                'message' => $exception->apiMessage,
                'retryUrl' => url()->full(),
            ], 503);
        }

        $allDishesCount = $allDishes->count();

        $requestedCategory = trim((string) $request->query('category', ''));
        $activeCategory = $requestedCategory !== ''
            ? $categories->first(fn (object $cat) => mb_strtolower($cat->name) === mb_strtolower($requestedCategory))
            : null;

        $search = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'default');
        if (! in_array($sort, ['default', 'price_asc', 'price_desc', 'rating'], true)) {
            $sort = 'default';
        }

        $referralCode = trim((string) $request->query('ref', '')) ?: null;
        $showWelcome = $referralCode !== null || $request->boolean('welcome', false);

        // Lọc và sắp xếp món trong quán phía Laravel
        $filteredDishes = $allDishes->filter(function (object $dish) use ($activeCategory, $search): bool {
            if ($activeCategory !== null) {
                if (mb_strtolower((string) ($dish->category_name ?? '')) !== mb_strtolower($activeCategory->name)) {
                    return false;
                }
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $inName = str_contains(mb_strtolower($dish->name), $needle);
                $inDesc = str_contains(mb_strtolower((string) ($dish->description ?? '')), $needle);
                if (! $inName && ! $inDesc) {
                    return false;
                }
            }

            return true;
        })->values();

        $dishes = match ($sort) {
            'price_asc' => $filteredDishes->sortBy([
                ['price', 'asc'],
                fn (object $a, object $b) => (int) $a->id <=> (int) $b->id,
            ])->values(),
            'price_desc' => $filteredDishes->sortBy([
                ['price', 'desc'],
                fn (object $a, object $b) => (int) $a->id <=> (int) $b->id,
            ])->values(),
            'rating' => $filteredDishes->sort(function (object $a, object $b): int {
                $ratingCmp = ((float) ($b->rating_avg ?? 0)) <=> ((float) ($a->rating_avg ?? 0));
                if ($ratingCmp !== 0) {
                    return $ratingCmp;
                }

                return ((int) ($b->rating_count ?? 0)) <=> ((int) ($a->rating_count ?? 0));
            })->values(),
            default => $filteredDishes,
        };

        $signatureDishes = $allDishes
            ->sort(function (object $a, object $b): int {
                $ratingCmp = ((float) ($b->rating_avg ?? 0)) <=> ((float) ($a->rating_avg ?? 0));
                if ($ratingCmp !== 0) {
                    return $ratingCmp;
                }

                return ((int) ($b->rating_count ?? 0)) <=> ((int) ($a->rating_count ?? 0));
            })
            ->take(4)
            ->values();

        // API /api/promotions chưa trả storeId để lọc voucher riêng theo quán
        $storeVouchers = collect();

        return view('customer.shop.show', [
            'store' => $storeObj,
            'categories' => $categories,
            'dishes' => $dishes,
            'signatureDishes' => $signatureDishes,
            'allDishesCount' => $allDishesCount,
            'activeCategory' => $activeCategory,
            'search' => $search,
            'sort' => $sort,
            'storeVouchers' => $storeVouchers,
            'referralCode' => $referralCode,
            'showWelcome' => $showWelcome,
        ]);
    }
}
