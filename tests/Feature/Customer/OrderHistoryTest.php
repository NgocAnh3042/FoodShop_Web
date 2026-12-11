<?php

namespace Tests\Feature\Customer;

use App\Auth\ApiUser;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderHistoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    public function test_orders_list_displays_vietnamese_statuses_and_tab_filters(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/orders*' => Http::response(['data' => [
                [
                    'id' => '101',
                    'time' => '2026-12-11 10:00:00',
                    'status' => 'PENDING',
                    'paymentMethod' => 'CASH',
                    'isPaid' => false,
                    'totalDishPrice' => 50000,
                    'shippingFee' => 15000,
                    'totalPrice' => 65000,
                    'restaurantId' => '1',
                    'restaurantName' => 'Bếp Huế Cố Đô',
                    'items' => [
                        ['dishId' => '10', 'name' => 'Bún Bò Huế', 'quantity' => 1, 'price' => 50000],
                    ],
                ],
                [
                    'id' => '102',
                    'time' => '2026-12-10 12:00:00',
                    'status' => 'COMPLETED',
                    'paymentMethod' => 'CASH',
                    'isPaid' => true,
                    'totalDishPrice' => 40000,
                    'shippingFee' => 15000,
                    'totalPrice' => 55000,
                    'restaurantId' => '2',
                    'restaurantName' => 'Quán Cơm Tấm',
                    'items' => [
                        ['dishId' => '11', 'name' => 'Cơm Sườn', 'quantity' => 1, 'price' => 40000],
                    ],
                ],
            ]], 200),
        ]);

        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->get(route('account.orders'))
            ->assertOk()
            ->assertSee('Chờ quán xác nhận')
            ->assertSee('Hoàn thành')
            ->assertSee('Bếp Huế Cố Đô')
            ->assertSee('Quán Cơm Tấm');

        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->get(route('account.orders', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Quán Cơm Tấm')
            ->assertDontSee('Bếp Huế Cố Đô');
    }

    public function test_order_detail_shows_cancel_button_only_for_cancellable_statuses_and_can_cancel(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/orders/101' => Http::sequence()
                ->push(['data' => [
                    'id' => '101',
                    'time' => '2026-12-11 10:00:00',
                    'status' => 'PENDING',
                    'paymentMethod' => 'CASH',
                    'isPaid' => false,
                    'totalDishPrice' => 50000,
                    'shippingFee' => 15000,
                    'totalPrice' => 65000,
                    'customerName' => 'Lan',
                    'customerPhone' => '0901',
                    'customerAddress' => '120 Hai Bà Trưng',
                    'restaurantId' => '1',
                    'restaurantName' => 'Bếp Huế Cố Đô',
                    'items' => [
                        ['dishId' => '10', 'name' => 'Bún Bò Huế', 'quantity' => 1, 'price' => 50000],
                    ],
                ]], 200)
                ->push(['ok' => true], 200),
                'http://api.foodhub.test/api/orders/102' => Http::response(['data' => [
                'id' => '102',
                'time' => '2026-12-10 12:00:00',
                'status' => 'PROCESSING',
                'paymentMethod' => 'CASH',
                'isPaid' => false,
                'totalDishPrice' => 40000,
                'shippingFee' => 15000,
                'serviceFee' => 2000,
                'totalPrice' => 57000,
                'customerName' => 'Lan',
                'customerPhone' => '0901',
                'customerAddress' => '120 Hai Bà Trưng',
                'restaurantId' => '2',
                'restaurantName' => 'Quán Cơm Tấm',
                'items' => [],
            ]], 200),
            'http://api.foodhub.test/api/orders/103' => Http::response(['data' => [
                'id' => '103',
                'time' => '2026-12-10 12:30:00',
                'status' => 'ACCEPTED',
                'paymentMethod' => 'CASH',
                'isPaid' => false,
                'totalDishPrice' => 40000,
                'shippingFee' => 15000,
                'totalPrice' => 55000,
                'customerName' => 'Lan',
                'customerPhone' => '0901',
                'customerAddress' => '120 Hai Bà Trưng',
                'restaurantId' => '2',
                'restaurantName' => 'Quán Cơm Tấm',
                'items' => [],
            ]], 200),
            'http://api.foodhub.test/api/payments' => Http::response(['data' => []], 200),
        ]);

        // Đơn PENDING hiển thị nút hủy với mô tả quyền mới
        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->get(route('account.orders.show', '101'))
            ->assertOk()
            ->assertSee('Chờ quán xác nhận')
            ->assertSee('Bạn chỉ có thể hủy đơn khi đơn đang chờ thanh toán hoặc chờ quán xác nhận.')
            ->assertSee('Xác nhận hủy đơn');

        // Gửi hủy đơn gọi PATCH /api/orders/101
        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->post(route('account.orders.cancel', '101'), [
                'cancel_reason' => 'Đặt nhầm món',
            ])
            ->assertRedirect(route('account.orders.show', '101'));

        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH'
            && $r->url() === 'http://api.foodhub.test/api/orders/101'
            && $r['status'] === 'cancelled'
            && $r['cancelReason'] === 'Đặt nhầm món');

        // Đơn PROCESSING hiển thị Phí dịch vụ (2.000đ), nhãn mới và KHÔNG hiển thị nút hủy
        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->get(route('account.orders.show', '102'))
            ->assertOk()
            ->assertSee('Quán đang chuẩn bị món')
            ->assertSee('Phí dịch vụ')
            ->assertSee('2.000đ')
            ->assertDontSee('Xác nhận hủy đơn');

        // Đơn ACCEPTED hiển thị nhãn chờ tài xế và KHÔNG hiển thị nút hủy
        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->get(route('account.orders.show', '103'))
            ->assertOk()
            ->assertSee('Quán làm xong, chờ tài xế')
            ->assertDontSee('Xác nhận hủy đơn');
    }

    public function test_orders_page_handles_api_timeout_gracefully(): void
    {
        $customer = $this->customerUser();

        Http::fake(function (): void {
            throw new ConnectionException('Timeout');
        });

        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->get(route('account.orders'))
            ->assertOk()
            ->assertSee('Không tải được danh sách đơn hàng')
            ->assertSee('Thử lại');
    }

    private function customerUser(): ApiUser
    {
        return ApiUser::fromApiProfile([
            'id' => '1',
            'uid' => 'uid-customer',
            'fullName' => 'Lan Nguyen',
            'role' => 'user',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);
    }
}
