<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\PublicCatalogService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request, PublicCatalogService $catalog): View|Response
    {
        $search = trim((string) $request->query('q', ''));

        $rawCategories = $request->query('categories', []);
        if (! is_array($rawCategories)) {
            $rawCategories = [$rawCategories];
        }
        $singleCategory = trim((string) $request->query('category', ''));
        if ($singleCategory !== '') {
            $rawCategories[] = $singleCategory;
        }
        $selectedCategories = collect($rawCategories)
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $selectedCategoriesLower = array_map(fn (string $name) => mb_strtolower($name), $selectedCategories);

        $storeId = $request->integer('store') ?: null;
        $minPrice = $request->filled('min_price') ? max(0, $request->integer('min_price')) : null;
        $maxPrice = $request->filled('max_price') ? max(0, $request->integer('max_price')) : null;
        $minRating = $request->filled('min_rating') ? (float) $request->query('min_rating') : null;
        $sort = (string) $request->query('sort', 'popular');
        if (! in_array($sort, ['popular', 'price_asc', 'price_desc', 'newest'], true)) {
            $sort = 'popular';
        }

        try {
            $bundle = $catalog->loadCatalogBundle(includeCategories: true);
            $stores = $bundle['stores'];
            $storesById = $stores->keyBy('id')->all();

            $allDishes = $bundle['dishes'];
            $categories = $bundle['categories']->take(12)->values();
            $vouchers = $bundle['promotions'];
        } catch (ShopApiException $exception) {
            return response()->view('customer.api-unavailable', [
                'title' => 'Thực đơn món ngon',
                'message' => $exception->apiMessage,
                'retryUrl' => url()->full(),
            ], 503);
        }

        $totalDishesCount = $allDishes->count();

        // Lọc dữ liệu phía Laravel trên tập món trả về từ API
        $filtered = $allDishes->filter(function (object $dish) use (
            $search,
            $selectedCategoriesLower,
            $storeId,
            $minPrice,
            $maxPrice,
            $minRating
        ): bool {
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystacks = [
                    mb_strtolower($dish->name),
                    mb_strtolower((string) ($dish->description ?? '')),
                    mb_strtolower((string) ($dish->store?->name ?? '')),
                    mb_strtolower((string) ($dish->category_name ?? '')),
                ];
                $matched = false;
                foreach ($haystacks as $haystack) {
                    if ($haystack !== '' && str_contains($haystack, $needle)) {
                        $matched = true;
                        break;
                    }
                }
                if (! $matched) {
                    return false;
                }
            }

            if ($selectedCategoriesLower !== []) {
                $catLower = mb_strtolower((string) ($dish->category_name ?? ''));
                if ($catLower === '' || ! in_array($catLower, $selectedCategoriesLower, true)) {
                    return false;
                }
            }

            if ($storeId !== null && $dish->store_id !== (string) $storeId) {
                return false;
            }

            if ($minPrice !== null && $dish->price < $minPrice) {
                return false;
            }

            if ($maxPrice !== null && $dish->price > $maxPrice) {
                return false;
            }

            if ($minRating !== null && $minRating > 0) {
                if ($dish->rating_avg === null || $dish->rating_avg < $minRating) {
                    return false;
                }
            }

            return true;
        })->values();

        // Sắp xếp kết quả phía Laravel
        $sorted = match ($sort) {
            'price_asc' => $filtered->sortBy([
                ['price', 'asc'],
                fn (object $a, object $b) => (int) $b->id <=> (int) $a->id,
            ])->values(),
            'price_desc' => $filtered->sortBy([
                ['price', 'desc'],
                fn (object $a, object $b) => (int) $b->id <=> (int) $a->id,
            ])->values(),
            'newest' => $filtered->sortByDesc(fn (object $dish) => (int) $dish->id)->values(),
            default => $filtered->sort(function (object $a, object $b): int {
                $ratingCmp = ((float) ($b->rating_avg ?? 0)) <=> ((float) ($a->rating_avg ?? 0));
                if ($ratingCmp !== 0) {
                    return $ratingCmp;
                }
                $countCmp = ((int) ($b->rating_count ?? 0)) <=> ((int) ($a->rating_count ?? 0));

                return $countCmp !== 0 ? $countCmp : ((int) $b->id <=> (int) $a->id);
            })->values(),
        };

        $perPage = 12;
        $currentPage = max(1, (int) $request->query('page', 1));
        $dishes = new LengthAwarePaginator(
            $sorted->forPage($currentPage, $perPage)->values(),
            $sorted->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $featuredVoucher = $vouchers->sortByDesc('discount_value')->first();
        $selectedStore = $storeId !== null ? ($storesById[(string) $storeId] ?? null) : null;

        return view('customer.menu', [
            'dishes' => $dishes,
            'categories' => $categories,
            'featuredVoucher' => $featuredVoucher,
            'totalDishesCount' => $totalDishesCount,
            'selectedStore' => $selectedStore,
            'filters' => [
                'q' => $search,
                'categories' => $selectedCategories,
                'store' => $storeId,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'min_rating' => $minRating,
                'sort' => $sort,
            ],
        ]);
    }
}
