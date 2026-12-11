<?php

namespace App\Services;

use App\Exceptions\ShopApiException;
use Carbon\Carbon;
use Throwable;

class CustomerOrderService
{
    public function __construct(private readonly ShopApiClient $api)
    {
    }

    /**
     * Lấy danh sách địa chỉ giao hàng của tài khoản hiện tại.
     */
    public function addresses(): array
    {
        return $this->normalizeAddressList($this->api->get('/api/addresses'));
    }

    public function normalizeAddressList(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (mixed $row) => is_array($row) ? $this->normalizeAddress($row) : null,
            $rows
        )));
    }

    public function createAddress(array $payload): string
    {
        $result = $this->api->post('/api/addresses', $payload);

        return is_array($result) ? (string) ($result['id'] ?? '') : '';
    }

    public function updateAddress(string $id, array $payload): string
    {
        $result = $this->api->put('/api/addresses/'.$id, $payload);

        return is_array($result) ? (string) ($result['id'] ?? $id) : $id;
    }

    public function deleteAddress(string $id): void
    {
        $this->api->delete('/api/addresses/'.$id);
    }

    /**
     * Gọi POST /api/orders/quote để lấy báo giá chính xác (subtotal, phí ship, phí dịch vụ, giảm giá, tổng) trước khi đặt.
     */
    public function quoteOrder(array $payload): array
    {
        $result = $this->api->post('/api/orders/quote', $payload);
        if (! is_array($result)) {
            return [
                'subtotal' => 0.0,
                'shippingFee' => 0.0,
                'serviceFee' => 0.0,
                'discountAmount' => 0.0,
                'totalPrice' => 0.0,
            ];
        }

        return [
            'subtotal' => (float) ($result['subtotal'] ?? 0),
            'shippingFee' => (float) ($result['shippingFee'] ?? 0),
            'serviceFee' => (float) ($result['serviceFee'] ?? 0),
            'discountAmount' => (float) ($result['discountAmount'] ?? 0),
            'totalPrice' => (float) ($result['totalPrice'] ?? 0),
        ];
    }

    /**
     * Gửi yêu cầu tạo đơn hàng mới tới Spring Boot POST /api/orders.
     */
    public function createOrder(array $payload): array
    {
        $result = $this->api->post('/api/orders', $payload);

        return is_array($result) ? $result : [];
    }

    /**
     * Lấy lịch sử đơn hàng của người dùng hiện tại.
     */
    public function orders(int $limit = 50, int $offset = 0): array
    {
        $rows = $this->api->get('/api/orders', [
            'limit' => $limit,
            'offset' => $offset,
        ]);

        if (! is_array($rows)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (mixed $row) => is_array($row) ? $this->normalizeOrder($row) : null,
            $rows
        )));
    }

    /**
     * Lấy chi tiết một đơn hàng; trả về null nếu không tìm thấy.
     */
    public function order(string $id): ?array
    {
        try {
            $row = $this->api->get('/api/orders/'.$id);
        } catch (ShopApiException $exception) {
            if ($exception->isNotFound()) {
                return null;
            }

            throw $exception;
        }

        if (! is_array($row) || empty($row['id'])) {
            return null;
        }

        return $this->normalizeOrder($row);
    }

    public function cancelOrder(string $id, string $cancelReason = ''): void
    {
        $payload = ['status' => 'cancelled'];
        if (trim($cancelReason) !== '') {
            $payload['cancelReason'] = trim($cancelReason);
        }

        $this->api->patch('/api/orders/'.$id, $payload);
    }

    /**
     * Gọi POST /api/payments/create-link với platform=web để lấy checkoutUrl PayOS.
     */
    public function createPayosLink(string $orderId): array
    {
        $result = $this->api->post('/api/payments/create-link', [
            'orderId' => (int) $orderId,
            'platform' => 'web',
        ]);

        return is_array($result) ? [
            'checkoutUrl' => trim((string) ($result['checkoutUrl'] ?? '')),
            'paymentLinkId' => trim((string) ($result['paymentLinkId'] ?? '')),
            'qrCode' => trim((string) ($result['qrCode'] ?? '')),
        ] : [
            'checkoutUrl' => '',
            'paymentLinkId' => '',
            'qrCode' => '',
        ];
    }

    /**
     * Lấy lịch sử giao dịch thanh toán của tài khoản hiện tại (GET /api/payments).
     */
    public function payments(): array
    {
        $rows = $this->api->get('/api/payments');
        if (! is_array($rows)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (mixed $row) => is_array($row) ? $this->normalizePayment($row) : null,
            $rows
        )));
    }

    /**
     * Tải song song chi tiết đơn hàng và danh sách giao dịch thanh toán (không cache).
     *
     * @return array{order: ?array, payment: ?array, paymentError: ?string, paymentUnauthorized: bool}
     */
    public function orderWithPayment(string $id): array
    {
        $pool = $this->api->getPool([
            'order' => ['path' => '/api/orders/'.$id],
            'payments' => ['path' => '/api/payments'],
        ]);

        $orderResult = $pool['order'] ?? null;
        $order = null;
        if (is_array($orderResult) && ($orderResult['ok'] ?? false)) {
            $row = $orderResult['data'] ?? null;
            $order = is_array($row) && ! empty($row['id']) ? $this->normalizeOrder($row) : null;
        } else {
            $orderException = $orderResult['exception'] ?? null;
            if ($orderException instanceof ShopApiException) {
                if (! $orderException->isNotFound()) {
                    throw $orderException;
                }
            } else {
                $order = $this->order($id);
            }
        }

        $payment = null;
        $paymentError = null;
        $paymentUnauthorized = false;

        if ($order !== null) {
            $paymentsResult = $pool['payments'] ?? null;
            if (is_array($paymentsResult) && ($paymentsResult['ok'] ?? false)) {
                $rows = $paymentsResult['data'] ?? null;
                if (is_array($rows)) {
                    foreach ($rows as $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $normalized = $this->normalizePayment($row);
                        if ($normalized['orderId'] === $id) {
                            $payment = $normalized;
                            break;
                        }
                    }
                }
            } else {
                $payException = $paymentsResult['exception'] ?? null;
                if ($payException instanceof ShopApiException) {
                    if ($payException->isUnauthorized()) {
                        $paymentUnauthorized = true;
                    } else {
                        $paymentError = $payException->apiMessage;
                    }
                }
            }
        }

        return [
            'order' => $order,
            'payment' => $payment,
            'paymentError' => $paymentError,
            'paymentUnauthorized' => $paymentUnauthorized,
        ];
    }

    /**
     * Tìm giao dịch thanh toán gắn với orderId từ GET /api/payments.
     */
    public function paymentForOrder(string $orderId): ?array
    {
        foreach ($this->payments() as $payment) {
            if ($payment['orderId'] === $orderId) {
                return $payment;
            }
        }

        return null;
    }

    public static function paymentStatusMeta(string $status): array
    {
        return match (strtoupper(trim($status))) {
            'PAID' => [
                'label' => 'Đã thanh toán',
                'badge' => 'bg-tertiary/15 text-tertiary',
            ],
            'PROCESSING' => [
                'label' => 'Đang chờ thanh toán',
                'badge' => 'bg-secondary-fixed text-on-secondary-fixed',
            ],
            'PENDING' => [
                'label' => 'Chưa thanh toán',
                'badge' => 'bg-secondary-fixed text-on-secondary-fixed',
            ],
            'FAILED' => [
                'label' => 'Thanh toán thất bại',
                'badge' => 'bg-error-container/60 text-error',
            ],
            'CANCELLED' => [
                'label' => 'Đã hủy thanh toán',
                'badge' => 'bg-error-container/60 text-error',
            ],
            'REFUNDED' => [
                'label' => 'Đã hoàn tiền',
                'badge' => 'bg-surface-container text-on-surface-variant',
            ],
            default => [
                'label' => $status !== '' ? $status : 'Chưa rõ',
                'badge' => 'bg-surface-container text-on-surface-variant',
            ],
        };
    }

    public static function statusMeta(string $status): array
    {
        return match (strtoupper(trim($status))) {
            'PENDING_PAYMENT' => [
                'label' => 'Chờ thanh toán',
                'badge' => 'bg-secondary-fixed text-on-secondary-fixed',
                'group' => 'active',
            ],
            'PENDING' => [
                'label' => 'Chờ quán xác nhận',
                'badge' => 'bg-secondary-fixed text-on-secondary-fixed',
                'group' => 'active',
            ],
            'ACCEPTED' => [
                'label' => 'Quán làm xong, chờ tài xế',
                'badge' => 'bg-primary-fixed text-on-primary-fixed',
                'group' => 'active',
            ],
            'PROCESSING' => [
                'label' => 'Quán đang chuẩn bị món',
                'badge' => 'bg-primary-fixed text-on-primary-fixed',
                'group' => 'active',
            ],
            'SHIPPING' => [
                'label' => 'Đang giao hàng',
                'badge' => 'bg-tertiary-fixed text-on-tertiary-fixed',
                'group' => 'active',
            ],
            'COMPLETED' => [
                'label' => 'Hoàn thành',
                'badge' => 'bg-tertiary/15 text-tertiary',
                'group' => 'completed',
            ],
            'CANCELLED' => [
                'label' => 'Đã hủy',
                'badge' => 'bg-error-container/60 text-error',
                'group' => 'cancelled',
            ],
            default => [
                'label' => $status,
                'badge' => 'bg-surface-container text-on-surface-variant',
                'group' => 'active',
            ],
        };
    }

    public static function canCustomerCancel(string $status): bool
    {
        return in_array(strtoupper(trim($status)), ['PENDING_PAYMENT', 'PENDING'], true);
    }

    public static function paymentMethodLabel(string $method): string
    {
        return match (strtoupper(trim($method))) {
            'CASH' => 'Tiền mặt khi nhận hàng (COD)',
            'PAYOS', 'ONLINE' => 'Thanh toán trực tuyến (PayOS)',
            default => $method,
        };
    }

    private function normalizeAddress(array $row): array
    {
        $addressDetail = trim((string) ($row['addressDetail'] ?? $row['address'] ?? ''));
        $parts = array_filter([
            $addressDetail,
            trim((string) ($row['ward'] ?? '')),
            trim((string) ($row['district'] ?? '')),
            trim((string) ($row['city'] ?? '')),
        ], fn (string $part) => $part !== '');

        return [
            'id' => (string) ($row['id'] ?? ''),
            'label' => trim((string) ($row['label'] ?? 'Địa chỉ')),
            'receiverName' => trim((string) ($row['receiverName'] ?? $row['name'] ?? '')),
            'receiverPhone' => trim((string) ($row['receiverPhone'] ?? $row['phone'] ?? '')),
            'addressDetail' => $addressDetail,
            'ward' => trim((string) ($row['ward'] ?? '')),
            'district' => trim((string) ($row['district'] ?? '')),
            'city' => trim((string) ($row['city'] ?? '')),
            'fullAddress' => implode(', ', $parts),
            'latitude' => isset($row['latitude']) && is_numeric($row['latitude']) ? (float) $row['latitude'] : null,
            'longitude' => isset($row['longitude']) && is_numeric($row['longitude']) ? (float) $row['longitude'] : null,
            'isDefault' => (bool) ($row['isDefault'] ?? false),
        ];
    }

    private function normalizeOrder(array $row): array
    {
        $status = strtoupper(trim((string) ($row['status'] ?? 'PENDING')));
        $meta = self::statusMeta($status);

        $items = [];
        foreach (($row['items'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $price = (float) ($item['price'] ?? 0);

            $options = [];
            foreach (($item['options'] ?? []) as $opt) {
                if (! is_array($opt)) {
                    continue;
                }
                $optName = trim((string) ($opt['name'] ?? ''));
                if ($optName === '') {
                    continue;
                }
                $options[] = [
                    'optionId' => (string) ($opt['optionId'] ?? ''),
                    'name' => $optName,
                    'extraPrice' => (float) ($opt['extraPrice'] ?? 0),
                ];
            }

            $items[] = [
                'dishId' => (string) ($item['dishId'] ?? ''),
                'name' => (string) ($item['name'] ?? ''),
                'quantity' => $qty,
                'price' => $price,
                'lineTotal' => $price * $qty,
                'imageUrl' => trim((string) ($item['imageUrl'] ?? '')),
                'options' => $options,
            ];
        }

        $paymentMethod = strtoupper(trim((string) ($row['paymentMethod'] ?? 'CASH')));
        $isPaid = (bool) ($row['isPaid'] ?? false);

        return [
            'id' => (string) ($row['id'] ?? ''),
            'time' => $this->formatDateTime($row['time'] ?? null),
            'completedAt' => $this->formatDateTime($row['completedAt'] ?? null),
            'status' => $status,
            'statusLabel' => $meta['label'],
            'statusBadge' => $meta['badge'],
            'statusGroup' => $meta['group'],
            'canCancel' => self::canCustomerCancel($status),
            'canRetryPayos' => $paymentMethod === 'PAYOS' && ! $isPaid && $status === 'PENDING_PAYMENT',
            'paymentMethod' => $paymentMethod,
            'paymentMethodLabel' => self::paymentMethodLabel($paymentMethod),
            'isPaid' => $isPaid,
            'totalDishPrice' => (float) ($row['totalDishPrice'] ?? 0),
            'shippingFee' => (float) ($row['shippingFee'] ?? 0),
            'serviceFee' => (float) ($row['serviceFee'] ?? 0),
            'discountAmount' => (float) ($row['discountAmount'] ?? 0),
            'totalPrice' => (float) ($row['totalPrice'] ?? 0),
            'note' => trim((string) ($row['note'] ?? '')),
            'customerName' => (string) ($row['customerName'] ?? ''),
            'customerPhone' => (string) ($row['customerPhone'] ?? ''),
            'customerAddress' => (string) ($row['customerAddress'] ?? ''),
            'restaurantId' => (string) ($row['restaurantId'] ?? ''),
            'restaurantName' => (string) ($row['restaurantName'] ?? ''),
            'restaurantCoverImage' => (string) ($row['restaurantCoverImage'] ?? ''),
            'items' => $items,
        ];
    }

    private function normalizePayment(array $row): array
    {
        $status = strtoupper(trim((string) ($row['paymentStatus'] ?? 'PENDING')));
        $meta = self::paymentStatusMeta($status);

        return [
            'id' => (string) ($row['id'] ?? ''),
            'orderId' => (string) ($row['orderId'] ?? ''),
            'amount' => (float) ($row['amount'] ?? 0),
            'paymentLinkId' => trim((string) ($row['paymentLinkId'] ?? '')),
            'transactionId' => trim((string) ($row['transactionId'] ?? '')),
            'paymentMethod' => strtoupper(trim((string) ($row['paymentMethod'] ?? 'PAYOS'))),
            'description' => trim((string) ($row['description'] ?? '')),
            'paymentStatus' => $status,
            'paymentStatusLabel' => $meta['label'],
            'paymentStatusBadge' => $meta['badge'],
            'createdAt' => (int) ($row['createdAt'] ?? 0),
            'updatedAt' => (int) ($row['updatedAt'] ?? 0),
        ];
    }

    private function formatDateTime(mixed $raw): string
    {
        if (! is_string($raw) || trim($raw) === '') {
            return '';
        }

        try {
            return Carbon::parse($raw)->format('d/m/Y H:i');
        } catch (Throwable) {
            return trim($raw);
        }
    }
}
