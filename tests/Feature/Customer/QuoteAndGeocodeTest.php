<?php

namespace Tests\Feature\Customer;

use App\Auth\ApiUser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QuoteAndGeocodeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'services.shop_api.base_url' => 'http://api.foodhub.test/api',
            'services.nominatim.base_url' => 'https://nominatim.test',
            'services.nominatim.user_agent' => 'FoodHubTestAgent/1.0 (+https://foodhub.test)',
        ]);
    }

    public function test_quote_endpoint_forwards_cart_coords_and_voucher_to_spring_boot(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/stores/1*' => Http::response(['data' => [
                'id' => '1', 'name' => 'Bếp Huế Cố Đô', 'shippingFee' => 15000, 'isOpen' => true,
            ]], 200),
            'http://api.foodhub.test/api/dishes?restaurantId=1*' => Http::response(['data' => [
                ['id' => '100', 'name' => 'Bún Bò Huế', 'price' => 50000, 'available' => true, 'restaurantId' => '1'],
            ]], 200),
            'http://api.foodhub.test/api/dishes/100*' => Http::response(['data' => [
                'id' => '100', 'name' => 'Bún Bò Huế', 'price' => 50000, 'available' => true,
                'restaurantId' => '1', 'optionGroups' => [
                    [
                        'id' => '10', 'name' => 'Topping', 'minSelect' => 0, 'maxSelect' => 2,
                        'options' => [
                            ['id' => '1001', 'groupId' => '10', 'name' => 'Thêm trứng', 'extraPrice' => 5000, 'available' => true],
                        ],
                    ],
                ],
            ]], 200),
            'http://api.foodhub.test/api/orders/quote' => Http::response([
                'data' => [
                    'subtotal' => 110000,
                    'shippingFee' => 35000,
                    'serviceFee' => 2000,
                    'discountAmount' => 10000,
                    'totalPrice' => 137000,
                ],
            ], 200),
        ]);

        $this->withSession([
            'api_id_token' => 'customer-token',
            'foodhub_cart' => [
                'restaurantId' => '1',
                'items' => [[
                    'lineId' => 'line-1',
                    'dishId' => '100',
                    'quantity' => 2,
                    'optionIds' => ['1001'],
                    'note' => '',
                ]],
            ],
        ])->actingAs($customer)
            ->postJson(route('cart.quote'), [
                'customer_lat' => '10.776889',
                'customer_lng' => '106.700806',
                'applied_promotion_id' => '50',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'subtotal' => 110000,
                'shippingFee' => 35000,
                'serviceFee' => 2000,
                'discountAmount' => 10000,
                'totalPrice' => 137000,
                'hasCoordinates' => true,
            ]);

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'http://api.foodhub.test/api/orders/quote'
            && $r->hasHeader('Authorization', 'Bearer customer-token')
            && $r['restaurantId'] === 1
            && $r['items'][0]['dishId'] === 100
            && $r['items'][0]['quantity'] === 2
            && $r['items'][0]['optionIds'] === [1001]
            && abs((float) $r['customerLat'] - 10.776889) < 0.000001
            && abs((float) $r['customerLng'] - 106.700806) < 0.000001
            && $r['appliedPromotionId'] === 50);
    }

    public function test_quote_endpoint_returns_clean_error_so_ui_can_fallback_to_estimate(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/stores/1*' => Http::response(['data' => [
                'id' => '1', 'name' => 'Bếp Huế', 'isOpen' => true,
            ]], 200),
            'http://api.foodhub.test/api/dishes?restaurantId=1*' => Http::response(['data' => [
                ['id' => '100', 'name' => 'Bún Bò Huế', 'price' => 50000, 'available' => true, 'restaurantId' => '1'],
            ]], 200),
            'http://api.foodhub.test/api/dishes/100*' => Http::response(['data' => [
                'id' => '100', 'name' => 'Bún Bò Huế', 'price' => 50000, 'available' => true,
                'restaurantId' => '1', 'optionGroups' => [],
            ]], 200),
            'http://api.foodhub.test/api/orders/quote' => Http::response([
                'error' => 'Voucher không còn hiệu lực',
            ], 422),
        ]);

        $this->withSession([
            'api_id_token' => 'customer-token',
            'foodhub_cart' => [
                'restaurantId' => '1',
                'items' => [['lineId' => 'l1', 'dishId' => '100', 'quantity' => 1, 'optionIds' => [], 'note' => '']],
            ],
        ])->actingAs($customer)
            ->postJson(route('cart.quote'), ['applied_promotion_id' => '99'])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'message' => 'Voucher không còn hiệu lực',
            ]);
    }

    public function test_non_customer_cannot_call_quote_endpoint(): void
    {
        $seller = ApiUser::fromApiProfile([
            'id' => '2', 'uid' => 'uid-seller', 'fullName' => 'Seller',
            'role' => 'restaurant', 'status' => 'ACTIVE', 'isAvailable' => true,
        ]);

        $this->actingAs($seller)
            ->postJson(route('cart.quote'), [])
            ->assertForbidden();
    }

    public function test_address_crud_sends_latitude_and_longitude_to_spring_boot(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/addresses' => Http::response(['id' => '91'], 200),
            'http://api.foodhub.test/api/addresses/91' => Http::response(['id' => '91'], 200),
        ]);

        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->post(route('account.addresses.store'), [
                'label' => 'Nhà',
                'receiver_name' => 'Lan',
                'receiver_phone' => '0901234567',
                'address_detail' => '120 Hai Bà Trưng',
                'city' => 'TP.HCM',
                'latitude' => '10.781234',
                'longitude' => '106.698765',
            ])->assertRedirect();

        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->put(route('account.addresses.update', '91'), [
                'label' => 'Công ty',
                'receiver_name' => 'Lan',
                'receiver_phone' => '0901234567',
                'address_detail' => '12 Lê Lợi',
                'latitude' => '10.775555',
                'longitude' => '106.701111',
            ])->assertRedirect();

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'http://api.foodhub.test/api/addresses'
            && abs((float) $r['latitude'] - 10.781234) < 0.000001
            && abs((float) $r['longitude'] - 106.698765) < 0.000001);

        Http::assertSent(fn (Request $r) => $r->method() === 'PUT'
            && $r->url() === 'http://api.foodhub.test/api/addresses/91'
            && abs((float) $r['latitude'] - 10.775555) < 0.000001
            && abs((float) $r['longitude'] - 106.701111) < 0.000001);
    }

    public function test_checkout_page_warns_when_delivery_coordinates_are_missing(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/stores/1*' => Http::response(['data' => [
                'id' => '1', 'name' => 'Bếp Huế Cố Đô', 'shippingFee' => 15000, 'isOpen' => true,
            ]], 200),
            'http://api.foodhub.test/api/dishes?restaurantId=1*' => Http::response(['data' => [
                ['id' => '100', 'name' => 'Bún Bò Huế', 'price' => 50000, 'available' => true, 'restaurantId' => '1'],
            ]], 200),
            'http://api.foodhub.test/api/dishes/100*' => Http::response(['data' => [
                'id' => '100', 'name' => 'Bún Bò Huế', 'price' => 50000, 'available' => true,
                'restaurantId' => '1', 'optionGroups' => [],
            ]], 200),
            'http://api.foodhub.test/api/addresses*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/promotions*' => Http::response(['data' => []], 200),
        ]);

        $this->withSession([
            'api_id_token' => 'customer-token',
            'foodhub_cart' => [
                'restaurantId' => '1',
                'items' => [['lineId' => 'l1', 'dishId' => '100', 'quantity' => 1, 'optionIds' => [], 'note' => '']],
            ],
        ])->actingAs($customer)
            ->get(route('cart'))
            ->assertOk()
            ->assertSee('Chọn vị trí trên bản đồ để tính phí ship chính xác');
    }

    public function test_geocode_search_and_reverse_proxy_send_user_agent_and_cache_results(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'https://nominatim.test/search*' => Http::response([[
                'display_name' => '120 Hai Bà Trưng, Phường Đa Kao, Quận 1, Thành phố Hồ Chí Minh, Việt Nam',
                'lat' => '10.7854321',
                'lon' => '106.6987654',
                'address' => [
                    'house_number' => '120',
                    'road' => 'Hai Bà Trưng',
                    'suburb' => 'Phường Đa Kao',
                    'city_district' => 'Quận 1',
                    'city' => 'Thành phố Hồ Chí Minh',
                ],
            ]], 200),
            'https://nominatim.test/reverse*' => Http::response([
                'display_name' => '12 Lê Lợi, Phường Bến Nghé, Quận 1, TP.HCM',
                'address' => [
                    'house_number' => '12',
                    'road' => 'Lê Lợi',
                    'suburb' => 'Phường Bến Nghé',
                    'city_district' => 'Quận 1',
                    'city' => 'TP.HCM',
                ],
            ], 200),
        ]);

        // Gọi search 2 lần cùng từ khóa -> Nominatim chỉ bị gọi 1 lần nhờ cache
        $this->actingAs($customer)
            ->getJson(route('geocode.search', ['q' => '120 Hai Bà Trưng']))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'results' => [[
                    'lat' => 10.785432,
                    'lng' => 106.698765,
                    'addressDetail' => '120 Hai Bà Trưng',
                    'ward' => 'Phường Đa Kao',
                    'district' => 'Quận 1',
                    'city' => 'Thành phố Hồ Chí Minh',
                ]],
            ]);

        $this->actingAs($customer)
            ->getJson(route('geocode.search', ['q' => '120 Hai Bà Trưng']))
            ->assertOk();

        $this->actingAs($customer)
            ->getJson(route('geocode.reverse', ['lat' => 10.775, 'lng' => 106.701]))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'addressDetail' => '12 Lê Lợi',
                'ward' => 'Phường Bến Nghé',
                'district' => 'Quận 1',
            ]);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'https://nominatim.test/search')
            && $r->hasHeader('User-Agent', 'FoodHubTestAgent/1.0 (+https://foodhub.test)'));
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
}
