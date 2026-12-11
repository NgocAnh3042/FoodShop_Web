<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Controller;
use App\Services\PublicCatalogService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DealsController extends Controller
{
    public function index(PublicCatalogService $catalog): View|Response
    {
        try {
            $bundle = $catalog->loadCatalogBundle(includeCategories: false);
            $stores = $bundle['stores'];
            $dishes = $bundle['dishes'];
            $vouchers = $bundle['promotions']
                ->sort(function (object $a, object $b): int {
                    $aHasEnd = $a->ends_at !== null ? 0 : 1;
                    $bHasEnd = $b->ends_at !== null ? 0 : 1;
                    if ($aHasEnd !== $bHasEnd) {
                        return $aHasEnd <=> $bHasEnd;
                    }
                    if ($a->ends_at !== null && $b->ends_at !== null) {
                        $cmp = $a->ends_at->getTimestamp() <=> $b->ends_at->getTimestamp();
                        if ($cmp !== 0) {
                            return $cmp;
                        }
                    }

                    return $b->discount_value <=> $a->discount_value;
                })
                ->values();
        } catch (ShopApiException $exception) {
            return response()->view('customer.api-unavailable', [
                'title' => 'Khuyến mãi & Voucher',
                'message' => $exception->apiMessage,
                'retryUrl' => url()->full(),
            ], 503);
        }

        $heroVoucher = $vouchers->first();

        $comboDishes = $dishes
            ->sort(function (object $a, object $b): int {
                $aHasDiscount = ($a->original_price !== null && $a->original_price > $a->price) ? 0 : 1;
                $bHasDiscount = ($b->original_price !== null && $b->original_price > $b->price) ? 0 : 1;
                if ($aHasDiscount !== $bHasDiscount) {
                    return $aHasDiscount <=> $bHasDiscount;
                }
                $ratingCmp = ((float) ($b->rating_avg ?? 0)) <=> ((float) ($a->rating_avg ?? 0));

                return $ratingCmp !== 0 ? $ratingCmp : ($b->price <=> $a->price);
            })
            ->take(4)
            ->values();

        $heroDish = $dishes
            ->filter(fn (object $dish) => ! empty($dish->image_url))
            ->sort(function (object $a, object $b): int {
                $ratingCmp = ((float) ($b->rating_avg ?? 0)) <=> ((float) ($a->rating_avg ?? 0));

                return $ratingCmp !== 0 ? $ratingCmp : (((int) ($b->rating_count ?? 0)) <=> ((int) ($a->rating_count ?? 0)));
            })
            ->first();

        $storesCount = $stores->count();

        return view('customer.deals', compact(
            'vouchers',
            'heroVoucher',
            'comboDishes',
            'heroDish',
            'storesCount'
        ));
    }
}
