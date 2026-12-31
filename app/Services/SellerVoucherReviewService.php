<?php

namespace App\Services;

use App\Exceptions\ShopApiException;

class SellerVoucherReviewService
{
    public function __construct(
        private readonly ShopApiClient $api,
        private readonly PublicCatalogService $publicCatalog,
    ) {
    }

    /**
     * Tải danh sách voucher riêng của quán qua GET /api/stores/mine/vouchers.
     *
     * @return array{unauthorized: bool, error: ?string, vouchers: array<int, array>}
     */
    public function listVouchers(): array
    {
        try {
            $raw = $this->api->get('/stores/mine/vouchers');
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return ['unauthorized' => true, 'error' => null, 'vouchers' => []];
            }

            return ['unauthorized' => false, 'error' => $exception->apiMessage, 'vouchers' => []];
        }

        return [
            'unauthorized' => false,
            'error' => null,
            'vouchers' => is_array($raw) ? array_values(array_filter($raw, 'is_array')) : [],
        ];
    }

    public function createVoucher(array $input): void
    {
        $payload = [
            'code' => strtoupper(trim((string) $input['code'])),
            'title' => trim((string) $input['title']),
            'type' => (string) $input['type'],
            'value' => (float) $input['value'],
            'status' => (string) ($input['status'] ?? 'active'),
        ];

        if (! empty($input['description'])) {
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

        $this->api->post('/stores/mine/vouchers', $payload);
        $this->publicCatalog->clearCache();
    }

    public function updateVoucherStatus(string $id, string $status): void
    {
        $this->api->patch("/stores/mine/vouchers/{$id}", ['status' => $status]);
        $this->publicCatalog->clearCache();
    }

    public function deleteVoucher(string $id): void
    {
        $this->api->delete("/stores/mine/vouchers/{$id}");
        $this->publicCatalog->clearCache();
    }

    /**
     * Tải danh sách đánh giá của quán qua GET /api/stores/mine + GET /api/reviews.
     *
     * @return array{unauthorized: bool, error: ?string, store: ?array, reviews: array<int, array>}
     */
    public function listReviews(): array
    {
        try {
            $store = $this->api->get('/stores/mine');
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return ['unauthorized' => true, 'error' => null, 'store' => null, 'reviews' => []];
            }

            return ['unauthorized' => false, 'error' => $exception->apiMessage, 'store' => null, 'reviews' => []];
        }

        $storeData = is_array($store) ? $store : [];
        $storeId = (string) ($storeData['id'] ?? '');

        if ($storeId === '') {
            return ['unauthorized' => false, 'error' => 'Không tìm thấy cửa hàng của bạn.', 'store' => null, 'reviews' => []];
        }

        try {
            $rawReviews = $this->api->get('/reviews', ['restaurantId' => $storeId]);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return ['unauthorized' => true, 'error' => null, 'store' => null, 'reviews' => []];
            }

            return ['unauthorized' => false, 'error' => $exception->apiMessage, 'store' => $storeData, 'reviews' => []];
        }

        return [
            'unauthorized' => false,
            'error' => null,
            'store' => $storeData,
            'reviews' => is_array($rawReviews) ? array_values(array_filter($rawReviews, 'is_array')) : [],
        ];
    }

    public function replyReview(string $reviewId, string $sellerReply, ?string $reviewType = null): void
    {
        $payload = ['sellerReply' => trim($sellerReply)];
        if ($reviewType !== null && trim($reviewType) !== '') {
            $payload['reviewType'] = trim($reviewType);
        }

        $this->api->post("/reviews/{$reviewId}/reply", $payload);
    }
}
