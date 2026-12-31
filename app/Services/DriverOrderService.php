<?php

namespace App\Services;

use App\Exceptions\ShopApiException;

class DriverOrderService
{
    public function __construct(private readonly ShopApiClient $api)
    {
    }

    /**
     * Tải đồng thời hồ sơ tài xế, đơn chờ nhận và đơn của tài xế qua Http::pool.
     *
     * @return array{
     *     driver: ?array,
     *     availableOrders: array<int, array>,
     *     activeOrders: array<int, array>,
     *     historyOrders: array<int, array>,
     *     unauthorized: bool,
     *     error: ?string,
     * }
     */
    public function dashboardData(): array
    {
        $results = $this->api->getPool([
            'driver' => ['path' => '/api/drivers/me'],
            'available' => ['path' => '/api/orders/available'],
            'myOrders' => ['path' => '/api/orders', 'query' => ['limit' => 50, 'offset' => 0]],
        ]);

        foreach (['driver', 'available', 'myOrders'] as $key) {
            $res = $results[$key] ?? null;
            if ($res && ! $res['ok'] && ($res['status'] ?? 0) === 401) {
                return [
                    'driver' => null,
                    'availableOrders' => [],
                    'activeOrders' => [],
                    'historyOrders' => [],
                    'unauthorized' => true,
                    'error' => null,
                ];
            }
        }

        $errors = [];

        $driver = null;
        $driverRes = $results['driver'] ?? null;
        if ($driverRes && $driverRes['ok'] && is_array($driverRes['data'] ?? null)) {
            $driver = $this->normalizeDriver($driverRes['data']);
        } elseif ($driverRes && ! $driverRes['ok'] && ($driverRes['status'] ?? 0) !== 404) {
            $errors[] = $driverRes['exception']->apiMessage ?? 'Không tải được hồ sơ tài xế.';
        }

        $availableOrders = [];
        $availRes = $results['available'] ?? null;
        if ($availRes && $availRes['ok']) {
            $availableOrders = $this->normalizeOrderList($availRes['data'] ?? []);
        } elseif ($availRes && ! $availRes['ok']) {
            $errors[] = $availRes['exception']->apiMessage ?? 'Không tải được danh sách đơn chờ nhận.';
        }

        $myOrders = [];
        $myRes = $results['myOrders'] ?? null;
        if ($myRes && $myRes['ok']) {
            $myOrders = $this->normalizeOrderList($myRes['data'] ?? []);
        } elseif ($myRes && ! $myRes['ok']) {
            $errors[] = $myRes['exception']->apiMessage ?? 'Không tải được danh sách đơn của bạn.';
        }

        $activeOrders = array_values(array_filter(
            $myOrders,
            fn (array $o) => in_array($o['status'], ['pending', 'accepted', 'processing', 'ready', 'shipping'], true)
        ));

        $historyOrders = array_values(array_filter(
            $myOrders,
            fn (array $o) => in_array($o['status'], ['completed', 'cancelled'], true)
        ));

        return [
            'driver' => $driver,
            'availableOrders' => $availableOrders,
            'activeOrders' => $activeOrders,
            'historyOrders' => $historyOrders,
            'unauthorized' => false,
            'error' => $errors !== [] ? implode(' ', array_unique($errors)) : null,
        ];
    }

    /**
     * Lấy danh sách đơn chờ nhận (dùng cho polling 30 giây).
     *
     * @return array<int, array>
     * @throws ShopApiException
     */
    public function availableOrders(): array
    {
        return $this->normalizeOrderList($this->api->get('/api/orders/available'));
    }

    /**
     * Bật/tắt trạng thái nhận đơn của tài xế.
     *
     * @throws ShopApiException
     */
    public function toggleAvailability(bool $isAvailable): array
    {
        $result = $this->api->patch('/api/drivers/me', [
            'isAvailable' => $isAvailable,
        ]);

        return is_array($result) ? $this->normalizeDriver($result) : ['isAvailable' => $isAvailable];
    }

    /**
     * Nhận đơn giao hàng.
     *
     * @throws ShopApiException
     */
    public function acceptOrder(string $orderId): mixed
    {
        return $this->api->post('/api/deliveries/'.$orderId.'/accept');
    }

    /**
     * Cập nhật trạng thái đơn hàng (shipping | completed).
     *
     * @throws ShopApiException
     */
    public function updateOrderStatus(string $orderId, string $status): mixed
    {
        return $this->api->patch('/api/orders/'.$orderId, [
            'status' => $status,
        ]);
    }

    private function normalizeDriver(array $row): array
    {
        $workStatus = mb_strtolower(trim((string) ($row['workStatus'] ?? $row['work_status'] ?? '')));
        $isAvailable = array_key_exists('isAvailable', $row)
            ? (bool) $row['isAvailable']
            : (array_key_exists('is_available', $row) ? (bool) $row['is_available'] : $workStatus === 'available');

        return [
            'id' => (string) ($row['id'] ?? ''),
            'vehicleType' => $this->nullableString($row['vehicleType'] ?? $row['vehicle_type'] ?? null),
            'vehicleModel' => $this->nullableString($row['vehicleModel'] ?? $row['vehicle_model'] ?? null),
            'licensePlate' => $this->nullableString($row['licensePlate'] ?? $row['license_plate'] ?? null),
            'workStatus' => $workStatus !== '' ? $workStatus : ($isAvailable ? 'available' : 'offline'),
            'approvalStatus' => mb_strtolower(trim((string) ($row['approvalStatus'] ?? $row['approval_status'] ?? 'approved'))),
            'ratingAvg' => isset($row['ratingAvg']) ? (float) $row['ratingAvg'] : (isset($row['rating_avg']) ? (float) $row['rating_avg'] : null),
            'completedTrips' => isset($row['completedTrips']) ? (int) $row['completedTrips'] : (isset($row['completed_trips']) ? (int) $row['completed_trips'] : null),
            'isAvailable' => $isAvailable,
        ];
    }

    /**
     * @return array<int, array>
     */
    private function normalizeOrderList(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (mixed $row) => is_array($row) ? $this->normalizeOrder($row) : null,
            $rows
        )));
    }

    private function normalizeOrder(array $row): array
    {
        $id = (string) ($row['id'] ?? '');
        $code = trim((string) ($row['code'] ?? ''));
        $status = mb_strtolower(trim((string) ($row['status'] ?? 'pending')));
        $paymentMethod = mb_strtolower(trim((string) ($row['paymentMethod'] ?? $row['payment_method'] ?? 'cash')));
        $isPaid = (bool) ($row['isPaid'] ?? ($row['paymentStatus'] ?? '') === 'paid');
        $totalPrice = (float) ($row['totalPrice'] ?? $row['totalAmount'] ?? $row['total_amount'] ?? 0);
        $shippingFee = (float) ($row['shippingFee'] ?? $row['deliveryFee'] ?? $row['delivery_fee'] ?? 0);
        $isCod = $paymentMethod === 'cash' && ! $isPaid;

        return [
            'id' => $id,
            'code' => $code !== '' ? $code : '#'.$id,
            'status' => $status,
            'statusLabel' => $this->statusLabel($status),
            'restaurantName' => $this->nullableString($row['restaurantName'] ?? $row['storeName'] ?? ($row['store']['name'] ?? null)),
            'restaurantAddress' => $this->nullableString($row['restaurantAddress'] ?? $row['storeAddress'] ?? ($row['store']['address'] ?? $row['store']['address_line'] ?? null)),
            'receiverName' => $this->nullableString($row['receiverName'] ?? $row['receiver_name'] ?? null),
            'receiverPhone' => $this->nullableString($row['receiverPhone'] ?? $row['receiver_phone'] ?? null),
            'deliveryAddress' => $this->nullableString($row['deliveryAddress'] ?? $row['delivery_address'] ?? $row['address'] ?? null),
            'paymentMethod' => $paymentMethod,
            'isPaid' => $isPaid,
            'isCod' => $isCod,
            'codAmount' => $isCod ? $totalPrice : 0.0,
            'totalPrice' => $totalPrice,
            'shippingFee' => $shippingFee,
            'time' => $this->nullableString($row['time'] ?? $row['placedAt'] ?? $row['createdAt'] ?? null),
        ];
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'pending_payment' => 'Chờ thanh toán',
            'pending' => 'Chờ xác nhận',
            'accepted' => 'Đã nhận đơn',
            'processing' => 'Quán đang chuẩn bị',
            'ready' => 'Sẵn sàng lấy hàng',
            'shipping' => 'Đang giao hàng',
            'completed' => 'Đã hoàn tất',
            'cancelled' => 'Đã hủy',
            default => strtoupper($status),
        };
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
