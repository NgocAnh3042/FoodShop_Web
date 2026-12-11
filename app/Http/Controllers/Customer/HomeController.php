<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\PublicCatalogService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(PublicCatalogService $catalog): View|Response
    {
        try {
            $bundle = $catalog->loadCatalogBundle(includeCategories: true);
            $dishes = $bundle['dishes'];
            $stores = $catalog->enrichStoresWithDishes($bundle['stores'], $dishes);
            $allCategories = $bundle['categories'];
            $vouchers = $bundle['promotions'];
        } catch (ShopApiException $exception) {
            return response()->view('customer.api-unavailable', [
                'title' => 'Trang chủ',
                'message' => $exception->apiMessage,
                'retryUrl' => url()->full(),
            ], 503);
        }

        $rankedDishes = $dishes
            ->sort(function (object $a, object $b): int {
                $ratingCmp = ((float) ($b->rating_avg ?? 0)) <=> ((float) ($a->rating_avg ?? 0));
                if ($ratingCmp !== 0) {
                    return $ratingCmp;
                }
                $countCmp = ((int) ($b->rating_count ?? 0)) <=> ((int) ($a->rating_count ?? 0));

                return $countCmp !== 0 ? $countCmp : ((int) $a->id <=> (int) $b->id);
            })
            ->values();

        $heroDishes = $rankedDishes
            ->filter(fn (object $dish) => ! empty($dish->image_url))
            ->take(2)
            ->values();

        $quickSuggestions = $rankedDishes
            ->pluck('name')
            ->filter()
            ->unique()
            ->take(5)
            ->values();

        // Ưu tiên món có giảm giá thật (originalPrice > price), sau đó theo đánh giá cao
        $flashDeals = $rankedDishes
            ->sort(function (object $a, object $b): int {
                $aHasDiscount = ($a->original_price !== null && $a->original_price > $a->price) ? 0 : 1;
                $bHasDiscount = ($b->original_price !== null && $b->original_price > $b->price) ? 0 : 1;

                return $aHasDiscount <=> $bHasDiscount;
            })
            ->take(3)
            ->values();

        $totalCategoriesCount = $allCategories->count();
        $categories = $allCategories->take(6)->values();

        $featuredStores = $stores
            ->sort(function (object $a, object $b): int {
                $openCmp = (($b->is_open ?? false) ? 1 : 0) <=> (($a->is_open ?? false) ? 1 : 0);
                if ($openCmp !== 0) {
                    return $openCmp;
                }
                $ratingCmp = ((float) ($b->rating_avg ?? 0)) <=> ((float) ($a->rating_avg ?? 0));

                return $ratingCmp !== 0 ? $ratingCmp : ((int) $a->id <=> (int) $b->id);
            })
            ->take(8)
            ->values();

        $bestSellerDishes = $rankedDishes->take(8)->values();

        $bestSellerCategories = $bestSellerDishes
            ->pluck('category_name')
            ->filter()
            ->unique()
            ->take(4)
            ->values();

        $stats = [
            'stores' => $stores->count(),
            'dishes' => $dishes->count(),
            'vouchers' => $vouchers->count(),
        ];

        return view('customer.home', compact(
            'heroDishes',
            'quickSuggestions',
            'flashDeals',
            'categories',
            'totalCategoriesCount',
            'featuredStores',
            'bestSellerDishes',
            'bestSellerCategories',
            'stats'
        ));
    }
}
