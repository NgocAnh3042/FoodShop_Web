<?php

namespace App\Http\Controllers\Seller;

use App\Exceptions\ShopApiException;
use App\Http\Controllers\Concerns\HandlesApiMutations;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\HandlesApiAuthExpiry;
use App\Services\SellerVoucherReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    use HandlesApiAuthExpiry;
    use HandlesApiMutations;

    private const SUBMIT_TOKEN_KEY = 'seller_reviews_submit_token';

    public function index(Request $request, SellerVoucherReviewService $service): View|RedirectResponse
    {
        $data = $service->listReviews();
        if ($data['unauthorized']) {
            return $this->handleApiUnauthorized($request, route('seller.reviews.index'));
        }

        $allReviews = $data['reviews'];
        $totalReviews = count($allReviews);
        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $sumRating = 0;

        foreach ($allReviews as $rev) {
            $stars = (int) ($rev['storeRating'] ?? $rev['rating'] ?? 0);
            if ($stars >= 1 && $stars <= 5) {
                $distribution[$stars]++;
                $sumRating += $stars;
            }
        }

        $avgRating = $totalReviews > 0 ? round($sumRating / $totalReviews, 1) : 0.0;
        $starFilter = (int) $request->query('star', 0);

        $filteredReviews = ($starFilter >= 1 && $starFilter <= 5)
            ? array_values(array_filter($allReviews, static fn (array $r): bool => (int) ($r['storeRating'] ?? $r['rating'] ?? 0) === $starFilter))
            : $allReviews;

        $submitToken = $this->issueSubmitToken($request, self::SUBMIT_TOKEN_KEY);

        return view('seller.reviews.index', [
            'store' => $data['store'],
            'reviews' => $filteredReviews,
            'totalReviews' => $totalReviews,
            'avgRating' => $avgRating,
            'distribution' => $distribution,
            'starFilter' => $starFilter,
            'apiError' => $data['error'],
            'submitToken' => $submitToken,
        ]);
    }

    public function reply(Request $request, string $reviewId, SellerVoucherReviewService $service): RedirectResponse
    {
        if (! $this->consumeSubmitToken($request, self::SUBMIT_TOKEN_KEY)) {
            return redirect()
                ->route('seller.reviews.index')
                ->withErrors(['reviews' => 'Yêu cầu đang được xử lý hoặc phiên bấm nút đã hết hạn. Vui lòng thử lại.']);
        }

        $validated = $request->validate([
            'seller_reply' => ['required', 'string', 'min:2', 'max:1000'],
            'review_type' => ['nullable', 'string', 'max:32'],
        ], [
            'seller_reply.required' => 'Nội dung phản hồi không được để trống.',
            'seller_reply.min' => 'Nội dung phản hồi phải có ít nhất 2 ký tự.',
            'seller_reply.max' => 'Nội dung phản hồi tối đa 1000 ký tự.',
        ]);

        try {
            $service->replyReview($reviewId, $validated['seller_reply'], $validated['review_type'] ?? null);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return $this->handleApiUnauthorized($request, route('seller.reviews.index'));
            }

            return redirect()
                ->route('seller.reviews.index')
                ->withInput()
                ->withErrors(['reviews' => $this->friendlyApiError($exception, 'Không thể gửi phản hồi đánh giá.')]);
        }

        return redirect()
            ->route('seller.reviews.index')
            ->with('status', 'Đã gửi phản hồi đánh giá thành công.');
    }
}
