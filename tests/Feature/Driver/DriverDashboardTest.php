<?php

namespace Tests\Feature\Driver;

use App\Auth\ApiUser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DriverDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    public function test_guest_is_redirected_to_login_from_driver_dashboard(): void
    {
        $this->get(route('driver.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_non_driver_user_receives_403_on_driver_routes(): void
    {
        $customer = ApiUser::fromApiProfile([
            'id' => '10',
            'uid' => 'uid-customer',
            'fullName' => 'Khách Hàng',
            'role' => 'user',
            'status' => 'ACTIVE',
        ]);

        $this->withSession([
            'api_id_token' => 'cust-token',
            'api_user' => $customer->toSessionArray(),
        ])
            ->actingAs($customer)
            ->get(route('driver.dashboard'))
            ->assertForbidden();

        $this->withSession([
            'api_id_token' => 'cust-token',
            'api_user' => $customer->toSessionArray(),
        ])
            ->actingAs($customer)
            ->post(route('driver.deliveries.accept', '901'))
            ->assertForbidden();
    }

    public function test_driver_dashboard_displays_profile_available_active_and_history_orders_via_api(): void
    {
        $driver = $this->driverUser();

        Http::fake([
            'http://api.foodhub.test/api/drivers/me' => Http::response([
                'data' => [
                    'id' => '5',
                    'vehicleType' => 'Xe máy',
                    'vehicleModel' => 'Honda AirBlade',
                    'licensePlate' => '59P1-882.34',
                    'workStatus' => 'available',
                    'approvalStatus' => 'approved',
                    'ratingAvg' => 4.95,
                    'completedTrips' => 148,
                    'isAvailable' => true,
                ],
            ], 200),
            'http://api.foodhub.test/api/orders/available' => Http::response([
                'data' => [
                    [
                        'id' => '501',
                        'code' => 'FH-501',
                        'status' => 'ready',
                        'restaurantName' => 'Bếp Huế Cố Đô',
                        'restaurantAddress' => '120 Hai Bà Trưng, Q.1',
                        'receiverName' => 'Trần Minh',
                        'receiverPhone' => '0909111222',
                        'deliveryAddress' => '45 Lê Lợi, Q.1',
                        'paymentMethod' => 'cash',
                        'isPaid' => false,
                        'shippingFee' => 15000,
                        'totalPrice' => 125000,
                    ],
                ],
            ], 200),
            'http://api.foodhub.test/api/orders*' => Http::response([
                'data' => [
                    [
                        'id' => '502',
                        'code' => 'FH-502',
                        'status' => 'shipping',
                        'restaurantName' => 'Cơm Tấm Cali',
                        'deliveryAddress' => '10 Nguyễn Huệ, Q.1',
                        'paymentMethod' => 'payos',
                        'isPaid' => true,
                        'shippingFee' => 18000,
                        'totalPrice' => 98000,
                    ],
                    [
                        'id' => '503',
                        'code' => 'FH-503',
                        'status' => 'completed',
                        'restaurantName' => 'Phở Thìn',
                        'deliveryAddress' => '88 Đồng Khởi, Q.1',
                        'paymentMethod' => 'cash',
                        'isPaid' => true,
                        'shippingFee' => 15000,
                        'totalPrice' => 80000,
                    ],
                ],
            ], 200),
        ]);

        $this->withSession([
            'api_id_token' => 'driver-token',
            'api_user' => $driver->toSessionArray(),
        ])
            ->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('59P1-882.34')
            ->assertSee('Honda AirBlade')
            ->assertSee('FH-501')
            ->assertSee('Bếp Huế Cố Đô')
            ->assertSee('120 Hai Bà Trưng, Q.1')
            ->assertSee('45 Lê Lợi, Q.1')
            ->assertSee('Thu hộ (COD): 125.000đ');

        // Active tab shows shipping order
        $this->withSession([
            'api_id_token' => 'driver-token',
            'api_user' => $driver->toSessionArray(),
        ])
            ->actingAs($driver)
            ->get(route('driver.dashboard', ['tab' => 'active']))
            ->assertOk()
            ->assertSee('FH-502')
            ->assertSee('Hoàn tất giao');

        // History tab shows completed order
        $this->withSession([
            'api_id_token' => 'driver-token',
            'api_user' => $driver->toSessionArray(),
        ])
            ->actingAs($driver)
            ->get(route('driver.dashboard', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('FH-503')
            ->assertSee('Đã hoàn tất');
    }

    public function test_driver_can_toggle_availability(): void
    {
        $driver = $this->driverUser();

        Http::fake([
            'http://api.foodhub.test/api/drivers/me' => Http::response([
                'data' => [
                    'id' => '5',
                    'isAvailable' => false,
                ],
            ], 200),
        ]);

        $this->withSession([
            'api_id_token' => 'driver-token',
            'api_user' => $driver->toSessionArray(),
        ])
            ->actingAs($driver)
            ->patch(route('driver.availability.update'), [
                'is_available' => '0',
            ])
            ->assertRedirect(route('driver.dashboard', ['tab' => 'available']))
            ->assertSessionHas('status', 'Đã tạm tắt nhận đơn.');

        $this->assertFalse(session('api_user')['is_available']);

        Http::assertSent(function (Request $request) {
            return $request->method() === 'PATCH'
                && $request->url() === 'http://api.foodhub.test/api/drivers/me'
                && $request['isAvailable'] === false;
        });
    }

    public function test_driver_can_accept_order_and_blocks_double_submit(): void
    {
        $driver = $this->driverUser();

        Http::fake([
            'http://api.foodhub.test/api/deliveries/501/accept' => Http::response([
                'data' => ['orderId' => '501', 'status' => 'accepted'],
            ], 200),
        ]);

        $this->withSession([
            'api_id_token' => 'driver-token',
            'api_user' => $driver->toSessionArray(),
            'driver_submit_token' => 'tok-123',
        ])
            ->actingAs($driver)
            ->post(route('driver.deliveries.accept', '501'), [
                '_submit_token' => 'tok-123',
            ])
            ->assertRedirect(route('driver.dashboard', ['tab' => 'active']))
            ->assertSessionHas('status', 'Đã nhận đơn #501 thành công.');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'http://api.foodhub.test/api/deliveries/501/accept');

        // Reusing old token (double click) is rejected without calling API again
        $this->actingAs($driver)
            ->post(route('driver.deliveries.accept', '501'), [
                '_submit_token' => 'tok-123',
            ])
            ->assertRedirect(route('driver.dashboard', ['tab' => 'available']))
            ->assertSessionHasErrors('driver');

        Http::assertSentCount(1);
    }

    public function test_driver_accept_handles_409_conflict_with_vietnamese_message(): void
    {
        $driver = $this->driverUser();

        Http::fake([
            'http://api.foodhub.test/api/deliveries/501/accept' => Http::response([
                'message' => 'Conflict',
            ], 409),
        ]);

        $this->withSession([
            'api_id_token' => 'driver-token',
            'api_user' => $driver->toSessionArray(),
            'driver_submit_token' => 'tok-409',
        ])
            ->actingAs($driver)
            ->post(route('driver.deliveries.accept', '501'), [
                '_submit_token' => 'tok-409',
            ])
            ->assertRedirect(route('driver.dashboard', ['tab' => 'available']))
            ->assertSessionHasErrors([
                'driver' => 'Đơn đã có tài xế khác nhận.',
            ]);
    }

    public function test_driver_can_complete_order_via_api(): void
    {
        $driver = $this->driverUser();

        Http::fake([
            'http://api.foodhub.test/api/orders/502' => Http::response([
                'data' => ['id' => '502', 'status' => 'completed'],
            ], 200),
        ]);

        $this->withSession([
            'api_id_token' => 'driver-token',
            'api_user' => $driver->toSessionArray(),
            'driver_submit_token' => 'tok-done',
        ])
            ->actingAs($driver)
            ->patch(route('driver.orders.update', '502'), [
                '_submit_token' => 'tok-done',
                'status' => 'completed',
            ])
            ->assertRedirect(route('driver.dashboard', ['tab' => 'history']))
            ->assertSessionHas('status', 'Đã hoàn tất giao đơn #502.');

        Http::assertSent(fn (Request $r) => $r->method() === 'PATCH'
            && $r->url() === 'http://api.foodhub.test/api/orders/502'
            && $r['status'] === 'completed');
    }

    public function test_driver_dashboard_and_actions_log_out_on_401(): void
    {
        $driver = $this->driverUser();

        Http::fake([
            'http://api.foodhub.test/api/*' => Http::response([
                'message' => 'Unauthorized',
            ], 401),
        ]);

        $this->withSession([
            'api_id_token' => 'expired-token',
            'api_user' => $driver->toSessionArray(),
        ])
            ->actingAs($driver)
            ->get(route('driver.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('auth');

        $this->assertGuest();
        $this->assertNull(session('api_user'));
        $this->assertNull(session('api_id_token'));
    }

    private function driverUser(): ApiUser
    {
        return ApiUser::fromApiProfile([
            'id' => '5',
            'uid' => 'uid-driver-5',
            'fullName' => 'Trần Quốc Bảo',
            'email' => 'driver@foodhub.test',
            'role' => 'shipper',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);
    }
}
