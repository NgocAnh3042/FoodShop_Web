<?php

namespace Tests\Feature\SellerAdmin;

use App\Auth\ApiUser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SellerShopTest extends TestCase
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
            'fullName' => 'Chủ Quán Huế',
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

    private function sampleStorePayload(): array
    {
        return [
            'id' => '5',
            'name' => 'Bếp Huế Cũ',
            'storeStatus' => 'active',
            'address' => '12 Lê Lợi',
            'avgPrepMinutes' => 15,
            'description' => 'Mô tả cũ',
            'coverImage' => 'https://cdn.example.com/cover.jpg',
            'avatarUrl' => 'https://cdn.example.com/avatar.jpg',
            'email' => 'owner@hue.vn',
            'phone' => '0901234567',
            'openTime' => '07:00',
            'closeTime' => '22:00',
            'operationalStatus' => 'OPEN',
            'operationalStatusLabel' => 'Đang nhận đơn',
            'isAcceptingImmediate' => true,
            'orderNotify' => true,
            'soundNotify' => false,
            'pushNotify' => true,
            'emailNotify' => true,
            'promoNotify' => false,
            'latitude' => 16.4637,
            'longitude' => 107.5909,
            'isOpen' => true,
        ];
    }

    public function test_seller_shop_edit_displays_store_and_hours_from_api_and_hides_printer_sound(): void
    {
        $auth = $this->sellerSession();

        Http::fake([
            'http://api.foodhub.test/api/stores/mine' => Http::response(['data' => $this->sampleStorePayload()], 200),
            'http://api.foodhub.test/api/stores/mine/hours' => Http::response([
                'data' => [
                    ['weekday' => 1, 'isClosed' => false, 'openTime' => '07:30', 'closeTime' => '21:30'],
                ],
            ], 200),
        ]);

        $response = $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.shop.edit'));

        $response->assertOk()
            ->assertSee('Bếp Huế Cũ')
            ->assertSee('12 Lê Lợi')
            ->assertDontSee('Máy in &amp; POS', false)
            ->assertDontSee('Âm báo đơn mới', false);
    }

    public function test_seller_can_update_store_and_preserve_unmodified_fields_without_nulls(): void
    {
        $auth = $this->sellerSession();
        $capturedPayload = null;

        Http::fake(function (Request $request) use (&$capturedPayload) {
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/stores/mine')) {
                return Http::response(['data' => $this->sampleStorePayload()], 200);
            }
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/stores/mine/hours')) {
                return Http::response(['data' => []], 200);
            }
            if ($request->method() === 'PUT' && str_ends_with($request->url(), '/stores/mine')) {
                $capturedPayload = $request->data();

                return Http::response(['data' => array_merge($this->sampleStorePayload(), ['name' => 'Bếp Huế Mới'])], 200);
            }

            return Http::response([], 404);
        });

        $this->withSession($auth['session'])->actingAs($auth['user'])->get(route('seller.shop.edit'))->assertOk();
        $submitToken = session('seller_shop_submit_token');

        $response = $this->withSession(array_merge($auth['session'], ['seller_shop_submit_token' => $submitToken]))
            ->actingAs($auth['user'])
            ->put(route('seller.shop.update'), [
                '_submit_token' => $submitToken,
                'name' => 'Bếp Huế Mới',
                'address' => '99 Hùng Vương',
                'phone' => '0909998888',
                'open_time' => '08:00',
                'close_time' => '21:00',
                'avg_prep_minutes' => 20,
                'description' => 'Mô tả mới',
                'is_open' => '1',
            ]);

        $response->assertRedirect(route('seller.shop.edit'))
            ->assertSessionHas('status', 'Đã lưu thông tin cửa hàng thành công.');

        $this->assertIsArray($capturedPayload);
        $this->assertSame('Bếp Huế Mới', $capturedPayload['name']);
        $this->assertSame(16.4637, $capturedPayload['latitude']);
        $this->assertSame(107.5909, $capturedPayload['longitude']);
        $this->assertSame('owner@hue.vn', $capturedPayload['email']);
        $this->assertSame('https://cdn.example.com/cover.jpg', $capturedPayload['coverImage']);
        $this->assertSame('https://cdn.example.com/avatar.jpg', $capturedPayload['avatarUrl']);
        foreach ($capturedPayload as $value) {
            $this->assertNotNull($value);
        }
    }

    public function test_seller_can_update_weekly_hours_and_pause_store(): void
    {
        $auth = $this->sellerSession();
        $capturedHours = null;
        $capturedPause = null;

        Http::fake(function (Request $request) use (&$capturedHours, &$capturedPause) {
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/stores/mine')) {
                return Http::response(['data' => $this->sampleStorePayload()], 200);
            }
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/stores/mine/hours')) {
                return Http::response(['data' => []], 200);
            }
            if ($request->method() === 'PUT' && str_ends_with($request->url(), '/stores/mine/hours')) {
                $capturedHours = $request->data();

                return Http::response(['data' => []], 200);
            }
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/stores/mine/pause')) {
                $capturedPause = $request->data();

                return Http::response([
                    'data' => [
                        'ok' => true,
                        'operationalStatus' => 'PAUSED',
                        'operationalStatusLabel' => 'Tạm nghỉ đến 12:30',
                    ],
                ], 200);
            }

            return Http::response([], 404);
        });

        $this->withSession($auth['session'])->actingAs($auth['user'])->get(route('seller.shop.edit'))->assertOk();
        $token1 = session('seller_shop_submit_token');

        $this->withSession(array_merge($auth['session'], ['seller_shop_submit_token' => $token1]))
            ->actingAs($auth['user'])
            ->put(route('seller.shop.hours.update'), [
                '_submit_token' => $token1,
                'weekly_hours' => [
                    1 => ['weekday' => 1, 'open_time' => '08:00', 'close_time' => '22:00', 'is_closed' => '0'],
                ],
            ])
            ->assertRedirect(route('seller.shop.edit'))
            ->assertSessionHas('status', 'Đã cập nhật lịch mở cửa hàng tuần.');

        $this->assertSame(1, $capturedHours['weeklyHours'][0]['weekday']);
        $this->assertSame('08:00', $capturedHours['weeklyHours'][0]['openTime']);

        $token2 = session('seller_shop_submit_token');

        $this->withSession(array_merge($auth['session'], ['seller_shop_submit_token' => $token2]))
            ->actingAs($auth['user'])
            ->post(route('seller.shop.pause'), [
                '_submit_token' => $token2,
                'preset' => '30m',
                'reason' => 'Quá tải đơn trưa',
            ])
            ->assertRedirect(route('seller.shop.edit'))
            ->assertSessionHas('status', 'Tạm nghỉ đến 12:30');

        $this->assertSame(['preset' => '30m', 'reason' => 'Quá tải đơn trưa'], $capturedPause);
    }

    public function test_non_seller_cannot_access_seller_shop(): void
    {
        $customer = ApiUser::fromApiProfile(['id' => '1', 'uid' => 'c1', 'role' => 'user']);
        $this->withSession(['api_id_token' => 't', 'api_user' => $customer->toSessionArray()])
            ->actingAs($customer)
            ->get(route('seller.shop.edit'))
            ->assertForbidden();
    }

    public function test_seller_shop_handles_422_error_and_double_submit(): void
    {
        $auth = $this->sellerSession();

        Http::fake([
            'http://api.foodhub.test/api/stores/mine' => Http::sequence()
                ->push(['data' => $this->sampleStorePayload()], 200)
                ->push(['data' => $this->sampleStorePayload()], 200)
                ->push(['error' => 'Tên cửa hàng không hợp lệ'], 422),
            'http://api.foodhub.test/api/stores/mine/hours' => Http::response(['data' => []], 200),
        ]);

        $this->withSession($auth['session'])->actingAs($auth['user'])->get(route('seller.shop.edit'))->assertOk();
        $token = session('seller_shop_submit_token');

        $this->withSession(array_merge($auth['session'], ['seller_shop_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->put(route('seller.shop.update'), [
                '_submit_token' => $token,
                'name' => 'Quán ABC',
            ])
            ->assertRedirect(route('seller.shop.edit'))
            ->assertSessionHasErrors('shop');

        // Double submit cùng token cũ bị chặn (chỉ 3 request: GET stores/mine, GET hours, GET+PUT stores/mine)
        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->put(route('seller.shop.update'), [
                '_submit_token' => $token,
                'name' => 'Quán ABC',
            ])
            ->assertRedirect(route('seller.shop.edit'))
            ->assertSessionHasErrors('shop');

        Http::assertSentCount(4);
    }

    public function test_seller_shop_logs_out_on_401(): void
    {
        $auth = $this->sellerSession();

        Http::fake([
            'http://api.foodhub.test/api/stores/mine' => Http::response(['error' => 'Unauthorized'], 401),
            'http://api.foodhub.test/api/stores/mine/hours' => Http::response(['error' => 'Unauthorized'], 401),
        ]);

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.shop.edit'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('api_id_token');
    }
}
