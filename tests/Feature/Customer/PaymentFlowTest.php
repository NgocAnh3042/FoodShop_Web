<?php

namespace Tests\Feature\Customer;

use App\Auth\ApiUser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    public function test_payment_return_ignores_url_params_and_shows_pending_until_api_confirms_paid(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/orders/100' => Http::response(['data' => $this->orderPayload([
                'status' => 'PENDING_PAYMENT',
                'isPaid' => false,
                'paymentMethod' => 'PAYOS',
            ])], 200),
            'http://api.foodhub.test/api/payments' => Http::response(['data' => [[
                'id' => '10',
                'orderId' => '100',
                'amount' => 105000,
                'paymentLinkId' => 'link-100',
                'transactionId' => '',
                'paymentMethod' => 'PAYOS',
                'paymentStatus' => 'PROCESSING',
            ]]], 200),
        ]);

        // Giả mạo query status=PAID&code=00 trên URL nhưng API thật vẫn trả PENDING_PAYMENT / isPaid=false
        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->get(route('payment.return', ['orderId' => '100', 'status' => 'PAID', 'code' => '00']))
            ->assertOk()
            ->assertSee('Đang chờ xác nhận thanh toán')
            ->assertSee('Thanh toán lại')
            ->assertSee('payos-auto-reload-hint')
            ->assertDontSee('Đã thanh toán thành công');
    }

    public function test_payment_cancel_still_shows_paid_when_api_reports_order_is_paid(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/orders/100' => Http::response(['data' => $this->orderPayload([
                'status' => 'PENDING',
                'isPaid' => true,
                'paymentMethod' => 'PAYOS',
            ])], 200),
            'http://api.foodhub.test/api/payments' => Http::response(['data' => [[
                'id' => '10',
                'orderId' => '100',
                'amount' => 105000,
                'paymentLinkId' => 'link-100',
                'transactionId' => 'TXN-999',
                'paymentMethod' => 'PAYOS',
                'paymentStatus' => 'PAID',
            ]]], 200),
        ]);

        // Dù URL là /payment/cancel?cancel=true&status=CANCELLED nhưng backend đã paid -> vẫn báo Đã thanh toán
        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->get(route('payment.cancel', ['orderId' => '100', 'cancel' => 'true', 'status' => 'CANCELLED']))
            ->assertOk()
            ->assertSee('Đã thanh toán thành công')
            ->assertDontSee('Đơn hàng đã hủy');
    }

    public function test_payment_return_shows_cancelled_when_api_order_is_cancelled(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/orders/100' => Http::response(['data' => $this->orderPayload([
                'status' => 'CANCELLED',
                'isPaid' => false,
                'paymentMethod' => 'PAYOS',
            ])], 200),
            'http://api.foodhub.test/api/payments' => Http::response(['data' => []], 200),
        ]);

        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->get(route('payment.return', ['orderId' => '100']))
            ->assertOk()
            ->assertSee('Đơn hàng đã hủy');
    }

    public function test_customer_can_retry_payos_payment_from_order_detail(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/payments/create-link' => Http::response([
                'checkoutUrl' => 'https://pay.payos.vn/web/retry-100',
                'paymentLinkId' => 'link-retry-100',
                'qrCode' => 'qr-retry',
            ], 200),
        ]);

        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->post(route('account.orders.pay', '100'))
            ->assertRedirect('https://pay.payos.vn/web/retry-100');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'http://api.foodhub.test/api/payments/create-link'
            && $r['orderId'] === 100
            && $r['platform'] === 'web');
    }

    public function test_order_detail_renders_payment_status_discount_note_options_and_retry_button(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/orders/100' => Http::response(['data' => $this->orderPayload([
                'status' => 'PENDING_PAYMENT',
                'isPaid' => false,
                'paymentMethod' => 'PAYOS',
                'discountAmount' => 10000,
                'note' => 'Ít cay, giao giờ trưa',
            ])], 200),
            'http://api.foodhub.test/api/payments' => Http::response(['data' => [[
                'id' => '10',
                'orderId' => '100',
                'amount' => 105000,
                'paymentLinkId' => 'link-100',
                'transactionId' => 'TXN-WEB-100',
                'paymentMethod' => 'PAYOS',
                'paymentStatus' => 'PROCESSING',
            ]]], 200),
        ]);

        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->get(route('account.orders.show', '100'))
            ->assertOk()
            ->assertSee('Đang chờ thanh toán')
            ->assertSee('TXN-WEB-100')
            ->assertSee('-10.000đ')
            ->assertSee('Ít cay, giao giờ trưa')
            ->assertSee('Thêm trứng (+5.000đ)')
            ->assertSee('Thanh toán lại (PayOS)');
    }

    private function customerUser(): ApiUser
    {
        return ApiUser::fromApiProfile([
            'id' => '1',
            'uid' => 'uid-customer',
            'fullName' => 'Lan Nguyen',
            'phoneNumber' => '0901234567',
            'role' => 'user',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);
    }

    private function orderPayload(array $overrides = []): array
    {
        return array_merge([
            'id' => '100',
            'time' => '2026-12-11T10:00:00',
            'completedAt' => null,
            'status' => 'PENDING_PAYMENT',
            'paymentMethod' => 'PAYOS',
            'isPaid' => false,
            'totalDishPrice' => 100000,
            'shippingFee' => 15000,
            'discountAmount' => 10000,
            'totalPrice' => 105000,
            'note' => '',
            'customerName' => 'Lan Nguyen',
            'customerPhone' => '0901234567',
            'customerAddress' => '120 Hai Bà Trưng',
            'restaurantId' => '1',
            'restaurantName' => 'Bếp Huế Cố Đô',
            'items' => [[
                'dishId' => '10',
                'name' => 'Bún Bò Huế',
                'quantity' => 2,
                'price' => 50000,
                'imageUrl' => '',
                'options' => [[
                    'optionId' => '11',
                    'name' => 'Thêm trứng',
                    'extraPrice' => 5000,
                ]],
            ]],
        ], $overrides);
    }
}
