<?php

namespace App\Services;

use App\Exceptions\ShopApiException;
use Carbon\Carbon;

class SellerOrderService
{
    public function __construct(private readonly ShopApiClient $api)
    {
    }

    /**
     * Lấy danh sách đơn hàng của quán qua GET /api/orders (Spring tự lọc theo store của seller).
     *
     * @return array{unauthorized: bool, error: ?string, orders: array<int, array>}
     */
    public function listOrders(int $limit = 100): array
    {
        try {
            $raw = $this->api->get('/orders', ['limit' => $limit, 'offset' => 0]);
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return ['unauthorized' => true, 'error' => null, 'orders' => []];
            }

            return ['unauthorized' => false, 'error' => $exception->apiMessage, 'orders' => []];
        }

        $orders = is_array($raw) ? array_values(array_filter($raw, 'is_array')) : [];

        return ['unauthorized' => false, 'error' => null, 'orders' => $orders];
    }

    /**
     * Lấy chi tiết đơn hàng qua GET /api/orders/{id}.
     *
     * @return array{unauthorized: bool, error: ?string, order: ?array}
     */
    public function getOrder(string $orderId): array
    {
        try {
            $raw = $this->api->get("/orders/{$orderId}");
        } catch (ShopApiException $exception) {
            if ($exception->isUnauthorized()) {
                return ['unauthorized' => true, 'error' => null, 'order' => null];
            }

            return ['unauthorized' => false, 'error' => $exception->apiMessage, 'order' => null];
        }

        return [
            'unauthorized' => false,
            'error' => null,
            'order' => is_array($raw) ? $raw : null,
        ];
    }

    /**
     * Chuyển trạng thái đơn hàng theo state machine Seller (không retry).
     */
    public function updateStatus(string $orderId, string $status, ?string $cancelReason = null): void
    {
        $payload = ['status' => $status];
        $reason = trim((string) $cancelReason);
        if ($status === 'cancelled' && $reason !== '') {
            $payload['cancelReason'] = $reason;
        }

        $this->api->patch("/orders/{$orderId}", $payload);
    }

    /**
     * Tải dữ liệu tổng quan Seller bằng pool (GET /stores/mine + GET /orders).
     */
    public function getDashboardData(): array
    {
        $pool = $this->api->getPool([
            'store' => ['path' => '/stores/mine', 'withToken' => true],
            'orders' => ['path' => '/orders', 'query' => ['limit' => 100, 'offset' => 0], 'withToken' => true],
        ]);

        foreach ($pool as $res) {
            if (is_array($res) && ! ($res['ok'] ?? false)) {
                $ex = $res['exception'] ?? null;
                if ($ex instanceof ShopApiException && $ex->isUnauthorized()) {
                    return ['unauthorized' => true];
                }
            }
        }

        $storeRes = $pool['store'] ?? null;
        $ordersRes = $pool['orders'] ?? null;

        $store = ($storeRes['ok'] ?? false) && is_array($storeRes['data'] ?? null) ? $storeRes['data'] : [];
        $orders = ($ordersRes['ok'] ?? false) && is_array($ordersRes['data'] ?? null)
            ? array_values(array_filter($ordersRes['data'], 'is_array'))
            : [];

        $errors = [];
        if (! ($storeRes['ok'] ?? false) && ($storeRes['exception'] ?? null) instanceof ShopApiException) {
            $errors[] = $storeRes['exception']->apiMessage;
        }
        if (! ($ordersRes['ok'] ?? false) && ($ordersRes['exception'] ?? null) instanceof ShopApiException) {
            $errors[] = $ordersRes['exception']->apiMessage;
        }

        $dishes = [];
        if (! empty($store['id'])) {
            try {
                $rawDishes = $this->api->get('/dishes', ['restaurantId' => $store['id'], 'includeUnavailable' => 1]);
                if (is_array($rawDishes)) {
                    $dishes = array_values(array_filter($rawDishes, 'is_array'));
                }
            } catch (ShopApiException $exception) {
                if ($exception->isUnauthorized()) {
                    return ['unauthorized' => true];
                }
            }
        }

        $kpis = $this->computeKpis($orders);

        return [
            'unauthorized' => false,
            'error' => $errors !== [] ? implode(' ', $errors) : null,
            'store' => $store,
            'orders' => $orders,
            'dishes' => $dishes,
            'kpis' => $kpis,
        ];
    }

    /**
     * Tính KPI từ danh sách đơn thực tế trả về (trong N đơn gần nhất).
     *
     * @param  array<int, array>  $orders
     */
    public function computeKpis(array $orders): array
    {
        $tz = 'Asia/Ho_Chi_Minh';
        $now = Carbon::now($tz);
        $todayStr = $now->toDateString();
        $sevenDaysAgo = $now->copy()->subDays(6)->startOfDay();

        $pendingCount = 0;
        $processingCount = 0;
        $acceptedCount = 0;
        $todayRevenue = 0.0;
        $weekRevenue = 0.0;
        $dailyTotals = [];

        for ($i = 6; $i >= 0; $i--) {
            $d = $now->copy()->subDays($i)->toDateString();
            $dailyTotals[$d] = 0.0;
        }

        foreach ($orders as $order) {
            $status = mb_strtolower((string) ($order['status'] ?? ''));
            if ($status === 'pending') {
                $pendingCount++;
            } elseif ($status === 'processing') {
                $processingCount++;
            } elseif ($status === 'accepted') {
                $acceptedCount++;
            } elseif ($status === 'completed') {
                $amount = (float) ($order['totalDishPrice'] ?? $order['totalPrice'] ?? 0);
                $rawTime = (string) ($order['completedAt'] ?? $order['time'] ?? '');
                if ($rawTime !== '') {
                    try {
                        $dt = Carbon::parse($rawTime, $tz)->setTimezone($tz);
                        $dayKey = $dt->toDateString();
                        if ($dayKey === $todayStr) {
                            $todayRevenue += $amount;
                        }
                        if ($dt->greaterThanOrEqualTo($sevenDaysAgo)) {
                            $weekRevenue += $amount;
                            if (array_key_exists($dayKey, $dailyTotals)) {
                                $dailyTotals[$dayKey] += $amount;
                            }
                        }
                    } catch (\Throwable) {
                        // Bỏ qua nếu định dạng thời gian không parse được
                    }
                }
            }
        }

        return [
            'sampleSize' => count($orders),
            'pendingCount' => $pendingCount,
            'processingCount' => $processingCount,
            'acceptedCount' => $acceptedCount,
            'todayRevenue' => $todayRevenue,
            'weekRevenue' => $weekRevenue,
            'dailyRevenue' => $dailyTotals,
        ];
    }
}
