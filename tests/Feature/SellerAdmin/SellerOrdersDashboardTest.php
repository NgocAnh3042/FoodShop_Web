<?php

namespace Tests\Feature\SellerAdmin;

use App\Auth\ApiUser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SellerOrdersDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    private function sellerSession(): array
    {
        $seller = ApiUser::fromApiProfile([
            'id' => '20',
            'uid' => 'uid-seller',
            'fullName' => 'Chủ Quán',
            'role' => 'restaurant',
            'status' => 'ACTIVE',
        ]);

        return [
            'user' => $seller,
            'session' => [
                'api_id_token' => 'seller-token',
                'api_user' => $seller->toSessionArray(),
            ],
        ];
    }

    private function sampleOrders(): array
    {
        $today = now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s');

        return [
            [
                'id' => '301',
                'code' => 'FH-301',
                'time' => $today,
                'status' => 'pending',
                'paymentMethod' => 'cod',
                'paymentStatus' => 'pending',
                'isPaid' => false,
                'customerName' => 'Nguyễn A',
                'customerPhone' => '0901112223',
                'customerAddress' => '10 Lê Lợi',
                'totalDishPrice' => 80000,
                'shippingFee' => 15000,
                'serviceFee' => 3000,
                'discountAmount' => 5000,
                'totalPrice' => 93000,
                'note' => 'Ít cay',
                'items' => [
                    ['dishId' => '1', 'name' => 'Bún bò Huế', 'quantity' => 2, 'price' => 40000, 'optionsSummary' => 'Thêm chả', 'note' => 'Không hành'],
                ],
            ],
            [
                'id' => '302',
                'code' => 'FH-302',
                'time' => $today,
                'completedAt' => $today,
                'status' => 'completed',
                'paymentMethod' => 'payos',
                'paymentStatus' => 'paid',
                'isPaid' => true,
                'customerName' => 'Trần B',
                'totalDishPrice' => 120000,
                'totalPrice' => 135000,
                'items' => [],
            ],
        ];
    }

    public function test_seller_orders_displays_list_detail_and_state_machine_buttons(): void
    {
        $auth = $this->sellerSession();
        $orders = $this->sampleOrders();

        Http::fake([
            'http://api.foodhub.test/api/orders/301' => Http::response(['data' => $orders[0]], 200),
            'http://api.foodhub.test/api/orders/302' => Http::response(['data' => $orders[1]], 200),
            'http://api.foodhub.test/api/orders*' => Http::response(['data' => $orders], 200),
        ]);

        // Đơn pending: hiện nút Nhận đơn + Hủy đơn
        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.orders.index', ['order_id' => '301']))
            ->assertOk()
            ->assertSee('FH-301')
            ->assertSee('Thêm chả')
            ->assertSee('Ít cay')
            ->assertSee('Nhận đơn (Chuyển sang Đang chuẩn bị)')
            ->assertSee('Hủy đơn')
            ->assertDontSee('Món xong (Sẵn sàng giao)');

        // Đơn completed: không hiện nút thao tác
        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.orders.index', ['order_id' => '302']))
            ->assertOk()
            ->assertSee('FH-302')
            ->assertDontSee('Nhận đơn (Chuyển sang Đang chuẩn bị)')
            ->assertDontSee('Món xong (Sẵn sàng giao)')
            ->assertDontSee('Hủy đơn');
    }

    public function test_seller_can_transition_order_statuses_and_cancel_with_reason(): void
    {
        $auth = $this->sellerSession();
        $sentPayloads = [];

        Http::fake(function (Request $request) use (&$sentPayloads) {
            if ($request->method() === 'GET' && str_contains($request->url(), '/orders')) {
                return Http::response(['data' => $this->sampleOrders()], 200);
            }
            if ($request->method() === 'PATCH' && str_ends_with($request->url(), '/orders/301')) {
                $sentPayloads[] = $request->data();

                return Http::response(['ok' => true], 200);
            }

            return Http::response([], 404);
        });

        $this->withSession($auth['session'])->actingAs($auth['user'])->get(route('seller.orders.index'))->assertOk();
        $token = session('seller_orders_submit_token');

        // 1. pending -> processing
        $this->withSession(array_merge($auth['session'], ['seller_orders_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->patch(route('seller.orders.update', ['orderId' => '301']), [
                '_submit_token' => $token,
                'status' => 'processing',
            ])
            ->assertRedirect();

        // 2. processing -> accepted
        $token = session('seller_orders_submit_token');
        $this->withSession(array_merge($auth['session'], ['seller_orders_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->patch(route('seller.orders.update', ['orderId' => '301']), [
                '_submit_token' => $token,
                'status' => 'accepted',
            ])
            ->assertRedirect();

        // 3. cancel with reason
        $token = session('seller_orders_submit_token');
        $this->withSession(array_merge($auth['session'], ['seller_orders_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->patch(route('seller.orders.update', ['orderId' => '301']), [
                '_submit_token' => $token,
                'status' => 'cancelled',
                'cancel_reason' => 'Hết nguyên liệu',
            ])
            ->assertRedirect();

        $this->assertSame(['status' => 'processing'], $sentPayloads[0]);
        $this->assertSame(['status' => 'accepted'], $sentPayloads[1]);
        $this->assertSame(['status' => 'cancelled', 'cancelReason' => 'Hết nguyên liệu'], $sentPayloads[2]);
    }

    public function test_seller_cancel_without_reason_409_double_submit_wrong_role_and_401(): void
    {
        $customer = ApiUser::fromApiProfile(['id' => '1', 'uid' => 'c1', 'role' => 'user']);
        $this->withSession(['api_id_token' => 't', 'api_user' => $customer->toSessionArray()])
            ->actingAs($customer)
            ->get(route('seller.orders.index'))
            ->assertForbidden();

        $auth = $this->sellerSession();
        Http::fake(function (Request $request) {
            if ($request->method() === 'GET' && str_contains($request->url(), '/orders')) {
                return Http::response(['data' => $this->sampleOrders()], 200);
            }
            if ($request->method() === 'PATCH') {
                return Http::response(['error' => 'Trạng thái đơn đã thay đổi'], 409);
            }

            return Http::response([], 404);
        });

        $this->withSession($auth['session'])->actingAs($auth['user'])->get(route('seller.orders.index'))->assertOk();
        $token = session('seller_orders_submit_token');

        // Hủy thiếu lý do -> validation fail
        $this->withSession(array_merge($auth['session'], ['seller_orders_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->patch(route('seller.orders.update', ['orderId' => '301']), [
                '_submit_token' => $token,
                'status' => 'cancelled',
                'cancel_reason' => '',
            ])
            ->assertSessionHasErrors('cancel_reason');

        // 409 từ API
        $token = session('seller_orders_submit_token');
        $this->withSession(array_merge($auth['session'], ['seller_orders_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->patch(route('seller.orders.update', ['orderId' => '301']), [
                '_submit_token' => $token,
                'status' => 'processing',
            ])
            ->assertSessionHasErrors('order');

        // Double submit bị chặn
        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->patch(route('seller.orders.update', ['orderId' => '301']), [
                '_submit_token' => $token,
                'status' => 'processing',
            ])
            ->assertSessionHasErrors('order');
    }

    public function test_seller_orders_logs_out_on_401_and_dashboard_shows_kpis(): void
    {
        $auth = $this->sellerSession();

        Http::fake([
            'http://api.foodhub.test/api/stores/mine' => Http::response(['data' => ['id' => '55', 'name' => 'Quán Huế']], 200),
            'http://api.foodhub.test/api/orders*' => Http::response(['data' => $this->sampleOrders()], 200),
            'http://api.foodhub.test/api/dishes*' => Http::response(['data' => [['id' => '1', 'name' => 'Bún bò Huế', 'price' => 40000, 'available' => true]]], 200),
        ]);

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->assertSee('trong 2 đơn gần nhất')
            ->assertSee('120.000đ');

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.orders.poll'))
            ->assertOk()
            ->assertJson(['ok' => true, 'pendingCount' => 1, 'totalCount' => 2]);
    }

    public function test_seller_orders_logs_out_on_401(): void
    {
        $auth = $this->sellerSession();

        Http::fake([
            'http://api.foodhub.test/api/orders*' => Http::response(['error' => 'Unauthorized'], 401),
        ]);

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.orders.index'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('api_id_token');
    }
}
