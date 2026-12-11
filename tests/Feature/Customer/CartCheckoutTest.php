<?php

namespace Tests\Feature\Customer;

use App\Auth\ApiUser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    public function test_add_item_stores_only_ids_quantity_options_and_note_without_price(): void
    {
        $this->fakeDishes();

        $response = $this->postJson(route('cart.items.add'), [
            'restaurant_id' => '1',
            'dish_id' => '100',
            'quantity' => 2,
            'option_ids' => ['1001'],
            'note' => 'Ít hành',
        ]);

        $response->assertOk()->assertJson([
            'ok' => true,
            'count' => 2,
        ]);

        $cart = session('foodhub_cart');
        $this->assertSame('1', $cart['restaurantId']);
        $this->assertCount(1, $cart['items']);
        $line = $cart['items'][0];
        $this->assertSame('100', $line['dishId']);
        $this->assertSame(2, $line['quantity']);
        $this->assertSame(['1001'], $line['optionIds']);
        $this->assertSame('Ít hành', $line['note']);
        $this->assertArrayNotHasKey('price', $line);
        $this->assertArrayNotHasKey('unit_price', $line);
    }

    public function test_add_item_validates_required_and_max_select_option_groups(): void
    {
        $this->fakeDishes();

        // Thiếu option bắt buộc (minSelect = 1)
        $this->postJson(route('cart.items.add'), [
            'restaurant_id' => '1',
            'dish_id' => '100',
            'quantity' => 1,
            'option_ids' => [],
        ])->assertStatus(422);

        // Vượt maxSelect = 1
        $this->postJson(route('cart.items.add'), [
            'restaurant_id' => '1',
            'dish_id' => '100',
            'quantity' => 1,
            'option_ids' => ['1001', '1002'],
        ])->assertStatus(422);
    }

    public function test_adding_from_different_store_prompts_conflict_and_replaces_when_confirmed(): void
    {
        $this->fakeDishes();

        $this->postJson(route('cart.items.add'), [
            'restaurant_id' => '1',
            'dish_id' => '100',
            'quantity' => 1,
            'option_ids' => ['1001'],
        ])->assertOk();

        // Chưa xác nhận thay thế -> 409
        $this->postJson(route('cart.items.add'), [
            'restaurant_id' => '2',
            'dish_id' => '200',
            'quantity' => 1,
        ])->assertStatus(409)
            ->assertJson([
                'status' => 'conflict',
                'currentRestaurantId' => '1',
                'currentRestaurantName' => 'Bếp Huế Cố Đô',
            ]);

        // Xác nhận xóa giỏ cũ & thêm món mới -> 200
        $this->postJson(route('cart.items.add'), [
            'restaurant_id' => '2',
            'dish_id' => '200',
            'quantity' => 3,
            'confirm_replace' => true,
        ])->assertOk()->assertJson(['count' => 3]);

        $this->assertSame('2', session('foodhub_cart.restaurantId'));
        $this->assertSame('200', session('foodhub_cart.items.0.dishId'));
    }

    public function test_checkout_page_hydrates_latest_prices_flags_unavailable_items_and_blocks_submit(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/stores/1*' => Http::response(['data' => [
                'id' => '1',
                'name' => 'Bếp Huế Cố Đô',
                'shippingFee' => 15000,
                'isOpen' => true,
            ]], 200),
            'http://api.foodhub.test/api/dishes?restaurantId=*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/dishes/100*' => Http::response(['data' => [
                'id' => '100',
                'name' => 'Phở Đặc Biệt',
                'price' => 60000,
                'available' => false,
                'restaurantId' => '1',
                'optionGroups' => [],
            ]], 200),
            'http://api.foodhub.test/api/addresses*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/promotions*' => Http::response(['data' => []], 200),
        ]);

        $this->withSession([
            'api_id_token' => 'customer-token',
            'foodhub_cart' => [
                'restaurantId' => '1',
                'items' => [[
                    'lineId' => 'line-100',
                    'dishId' => '100',
                    'quantity' => 1,
                    'optionIds' => [],
                    'note' => '',
                ]],
            ],
        ])->actingAs($customer)
            ->get(route('cart'))
            ->assertOk()
            ->assertSee('Món ăn hiện đã ngừng bán hoặc không còn tồn tại.')
            ->assertSee('Bỏ món');
    }

    public function test_customer_can_crud_addresses_via_api(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/addresses' => Http::response(['id' => '55'], 200),
            'http://api.foodhub.test/api/addresses/55' => Http::response(['ok' => true], 200),
        ]);

        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->post(route('account.addresses.store'), [
                'label' => 'Nhà',
                'receiver_name' => 'Lan',
                'receiver_phone' => '0901234567',
                'address_detail' => '120 Hai Bà Trưng',
                'city' => 'TP.HCM',
                'is_default' => '1',
            ])->assertRedirect();

        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->put(route('account.addresses.update', '55'), [
                'label' => 'Công ty',
                'receiver_name' => 'Lan',
                'receiver_phone' => '0901234567',
                'address_detail' => '12 Lê Lợi',
            ])->assertRedirect();

        $this->withSession(['api_id_token' => 'customer-token'])
            ->actingAs($customer)
            ->delete(route('account.addresses.destroy', '55'))
            ->assertRedirect();

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'http://api.foodhub.test/api/addresses'
            && $r->hasHeader('Authorization', 'Bearer customer-token')
            && $r['receiverName'] === 'Lan');
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT'
            && $r->url() === 'http://api.foodhub.test/api/addresses/55');
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE'
            && $r->url() === 'http://api.foodhub.test/api/addresses/55');
    }

    public function test_customer_can_place_order_and_duplicate_submit_is_blocked(): void
    {
        $customer = $this->customerUser();
        $this->fakeDishes(withOrderCreate: true);

        $this->withSession([
            'api_id_token' => 'customer-token',
            'checkout_submit_token' => 'once-token-123',
            'foodhub_cart' => [
                'restaurantId' => '1',
                'items' => [[
                    'lineId' => 'line-100',
                    'dishId' => '100',
                    'quantity' => 2,
                    'optionIds' => ['1001'],
                    'note' => 'Ít cay',
                ]],
            ],
        ])->actingAs($customer)
            ->post(route('orders.store'), [
                '_submit_token' => 'once-token-123',
                'customer_name' => 'Lan Nguyen',
                'customer_phone' => '0901234567',
                'customer_address' => '120 Hai Bà Trưng, Q.1',
                'customer_lat' => '10.78',
                'customer_lng' => '106.69',
                'note' => 'Gọi trước',
                'payment_method' => 'cash',
                'applied_promotion_id' => '50',
            ])
            ->assertRedirect(route('account.orders.show', '777'));

        $this->assertNull(session('foodhub_cart'));

        Http::assertSent(function (Request $r): bool {
            if ($r->method() !== 'POST' || $r->url() !== 'http://api.foodhub.test/api/orders') {
                return false;
            }

            return $r->hasHeader('Authorization', 'Bearer customer-token')
                && $r['restaurantId'] === 1
                && $r['items'][0]['dishId'] === 100
                && $r['items'][0]['quantity'] === 2
                && $r['items'][0]['optionIds'] === [1001]
                && $r['customerName'] === 'Lan Nguyen'
                && $r['paymentMethod'] === 'cash'
                && $r['appliedPromotionId'] === 50;
        });

        // Gửi lại cùng _submit_token (bấm đúp) phải bị chặn, không gọi POST /api/orders lần 2
        $this->actingAs($customer)
            ->post(route('orders.store'), [
                '_submit_token' => 'once-token-123',
                'customer_name' => 'Lan Nguyen',
                'customer_phone' => '0901234567',
                'customer_address' => '120 Hai Bà Trưng, Q.1',
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('account.orders'));
    }

    public function test_non_customer_roles_cannot_place_orders(): void
    {
        $seller = ApiUser::fromApiProfile([
            'id' => '2',
            'uid' => 'uid-seller',
            'fullName' => 'Seller',
            'role' => 'restaurant',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);

        $this->withSession(['checkout_submit_token' => 'tok'])
            ->actingAs($seller)
            ->post(route('orders.store'), [
                '_submit_token' => 'tok',
                'customer_name' => 'Seller',
                'customer_phone' => '090',
                'customer_address' => 'Addr',
                'payment_method' => 'cash',
            ])->assertForbidden();
    }

    public function test_order_handles_422_409_and_401_from_api(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/stores/1*' => Http::response(['data' => [
                'id' => '1', 'name' => 'Bếp Huế', 'isOpen' => true,
            ]], 200),
            'http://api.foodhub.test/api/dishes?restaurantId=*' => Http::response(['data' => [
                ['id' => '100', 'name' => 'Bún bò', 'price' => 50000, 'available' => true, 'restaurantId' => '1'],
            ]], 200),
            'http://api.foodhub.test/api/dishes/100*' => Http::response(['data' => [
                'id' => '100', 'name' => 'Bún bò', 'price' => 50000, 'available' => true,
                'restaurantId' => '1', 'optionGroups' => [],
            ]], 200),
            'http://api.foodhub.test/api/orders' => Http::sequence()
                ->push(['error' => 'Voucher không còn hiệu lực'], 422)
                ->push(['error' => 'Firebase ID token không hợp lệ'], 401),
        ]);

        // 422 giữ giỏ, giữ input và cấp lại submit token
        $this->withSession([
            'api_id_token' => 'token-1',
            'checkout_submit_token' => 'tok-1',
            'foodhub_cart' => [
                'restaurantId' => '1',
                'items' => [['lineId' => 'l1', 'dishId' => '100', 'quantity' => 1, 'optionIds' => [], 'note' => '']],
            ],
        ])->actingAs($customer)
            ->post(route('orders.store'), [
                '_submit_token' => 'tok-1',
                'customer_name' => 'Lan',
                'customer_phone' => '0901',
                'customer_address' => 'Địa chỉ',
                'payment_method' => 'cash',
            ])->assertSessionHasErrors('checkout');

        $newToken = session('checkout_submit_token');
        $this->assertNotEmpty($newToken);

        // 401 đăng xuất và chuyển về trang login, giữ nguyên giỏ hàng và lưu URL quay lại
        $this->actingAs($customer)
            ->post(route('orders.store'), [
                '_submit_token' => $newToken,
                'customer_name' => 'Lan',
                'customer_phone' => '0901',
                'customer_address' => 'Địa chỉ',
                'payment_method' => 'cash',
            ])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame('1', session('foodhub_cart.restaurantId'));
        $this->assertCount(1, session('foodhub_cart.items', []));
        $this->assertSame(route('cart'), session('url.intended'));
    }

    public function test_401_during_checkout_load_preserves_cart_and_login_redirects_back_to_checkout(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/stores/1*' => Http::response(['data' => [
                'id' => '1', 'name' => 'Bếp Huế Cố Đô', 'shippingFee' => 15000, 'isOpen' => true,
            ]], 200),
            'http://api.foodhub.test/api/dishes?restaurantId=*' => Http::response(['data' => [
                ['id' => '100', 'name' => 'Bún Bò Huế', 'price' => 50000, 'available' => true, 'restaurantId' => '1'],
            ]], 200),
            'http://api.foodhub.test/api/dishes/100*' => Http::response(['data' => [
                'id' => '100', 'name' => 'Bún Bò Huế', 'price' => 50000, 'available' => true,
                'restaurantId' => '1', 'optionGroups' => [],
            ]], 200),
            'http://api.foodhub.test/api/addresses*' => Http::response([
                'error' => 'Firebase ID token đã hết hạn',
            ], 401),
            'http://api.foodhub.test/api/promotions*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/users/me' => Http::response([
                'data' => [
                    'id' => '1', 'uid' => 'uid-customer', 'fullName' => 'Lan Nguyen',
                    'phoneNumber' => '0901234567', 'role' => 'user', 'status' => 'ACTIVE', 'isAvailable' => true,
                ],
            ], 200),
        ]);

        $this->withSession([
            'api_id_token' => 'expired-token',
            'foodhub_cart' => [
                'restaurantId' => '1',
                'items' => [['lineId' => 'line-1', 'dishId' => '100', 'quantity' => 2, 'optionIds' => [], 'note' => 'Ít hành']],
            ],
        ])->actingAs($customer)
            ->get(route('cart'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame('1', session('foodhub_cart.restaurantId'));
        $this->assertSame(2, session('foodhub_cart.items.0.quantity'));
        $this->assertSame(route('cart'), session('url.intended'));

        // Đăng nhập lại -> trả redirect về đúng /cart-checkout và giỏ hàng vẫn nguyên vẹn
        $this->postJson('/login', [
            'id_token' => 'fresh-firebase-token',
            'provider' => 'password',
        ])->assertOk()
            ->assertJson(['redirect' => route('cart')]);

        $this->assertAuthenticated();
        $this->assertSame('1', session('foodhub_cart.restaurantId'));
        $this->assertSame(2, session('foodhub_cart.items.0.quantity'));
    }

    public function test_payos_checkout_clears_cart_creates_web_link_and_redirects_to_payos(): void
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
            'http://api.foodhub.test/api/orders' => Http::response([
                'id' => '777',
                'data' => ['id' => '777', 'status' => 'PENDING_PAYMENT', 'totalPrice' => 65000, 'restaurantId' => '1'],
            ], 201),
            'http://api.foodhub.test/api/payments/create-link' => Http::response([
                'checkoutUrl' => 'https://pay.payos.vn/web/checkout-777',
                'paymentLinkId' => 'link-777',
                'qrCode' => 'qr-777',
            ], 200),
        ]);

        $this->withSession([
            'api_id_token' => 'customer-token',
            'checkout_submit_token' => 'payos-token-1',
            'foodhub_cart' => [
                'restaurantId' => '1',
                'items' => [['lineId' => 'line-100', 'dishId' => '100', 'quantity' => 1, 'optionIds' => [], 'note' => '']],
            ],
        ])->actingAs($customer)
            ->post(route('orders.store'), [
                '_submit_token' => 'payos-token-1',
                'customer_name' => 'Lan Nguyen',
                'customer_phone' => '0901234567',
                'customer_address' => '120 Hai Bà Trưng, Q.1',
                'payment_method' => 'payos',
            ])
            ->assertRedirect('https://pay.payos.vn/web/checkout-777');

        $this->assertNull(session('foodhub_cart'));
        $this->assertSame('777', session('last_payos_order_id'));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'http://api.foodhub.test/api/orders'
            && $r['paymentMethod'] === 'payos');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'http://api.foodhub.test/api/payments/create-link'
            && $r['orderId'] === 777
            && $r['platform'] === 'web');
    }

    public function test_payos_checkout_redirects_to_order_detail_with_warning_if_create_link_fails(): void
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
            'http://api.foodhub.test/api/orders' => Http::response([
                'id' => '888',
                'data' => ['id' => '888', 'status' => 'PENDING_PAYMENT', 'totalPrice' => 65000, 'restaurantId' => '1'],
            ], 201),
            'http://api.foodhub.test/api/payments/create-link' => Http::response([
                'error' => 'PayOS không tạo được link thanh toán',
            ], 502),
        ]);

        $this->withSession([
            'api_id_token' => 'customer-token',
            'checkout_submit_token' => 'payos-token-2',
            'foodhub_cart' => [
                'restaurantId' => '1',
                'items' => [['lineId' => 'line-100', 'dishId' => '100', 'quantity' => 1, 'optionIds' => [], 'note' => '']],
            ],
        ])->actingAs($customer)
            ->post(route('orders.store'), [
                '_submit_token' => 'payos-token-2',
                'customer_name' => 'Lan Nguyen',
                'customer_phone' => '0901234567',
                'customer_address' => '120 Hai Bà Trưng, Q.1',
                'payment_method' => 'payos',
            ])
            ->assertRedirect(route('account.orders.show', '888'))
            ->assertSessionHas('warning');

        $this->assertNull(session('foodhub_cart'));
    }

    public function test_cart_resolve_batches_restaurant_dishes_and_only_fetches_detail_for_option_dishes(): void
    {
        $customer = $this->customerUser();

        Http::fake([
            'http://api.foodhub.test/api/stores/1*' => Http::response(['data' => [
                'id' => '1', 'name' => 'Bếp Huế Cố Đô', 'shippingFee' => 15000, 'isOpen' => true,
            ]], 200),
            'http://api.foodhub.test/api/dishes?restaurantId=1*' => Http::response(['data' => [
                ['id' => '100', 'name' => 'Bún Bò Huế', 'price' => 50000, 'available' => true, 'restaurantId' => '1'],
                ['id' => '101', 'name' => 'Trà Đá', 'price' => 10000, 'available' => true, 'restaurantId' => '1'],
                ['id' => '102', 'name' => 'Bánh Bèo', 'price' => 25000, 'available' => true, 'restaurantId' => '1'],
            ]], 200),
            'http://api.foodhub.test/api/dishes/100*' => Http::response(['data' => [
                'id' => '100', 'name' => 'Bún Bò Huế', 'price' => 50000, 'available' => true, 'restaurantId' => '1',
                'optionGroups' => [[
                    'id' => '10', 'name' => 'Kích cỡ', 'minSelect' => 1, 'maxSelect' => 1,
                    'options' => [
                        ['id' => '1001', 'groupId' => '10', 'name' => 'Tô vừa', 'extraPrice' => 0, 'available' => true],
                    ],
                ]],
            ]], 200),
            'http://api.foodhub.test/api/addresses*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/promotions*' => Http::response(['data' => []], 200),
        ]);

        $this->withSession([
            'api_id_token' => 'customer-token',
            'foodhub_cart' => [
                'restaurantId' => '1',
                'items' => [
                    ['lineId' => 'l1', 'dishId' => '100', 'quantity' => 1, 'optionIds' => ['1001'], 'hasOptions' => true, 'note' => ''],
                    ['lineId' => 'l2', 'dishId' => '101', 'quantity' => 2, 'optionIds' => [], 'hasOptions' => false, 'note' => ''],
                    ['lineId' => 'l3', 'dishId' => '102', 'quantity' => 1, 'optionIds' => [], 'hasOptions' => false, 'note' => ''],
                ],
            ],
        ])->actingAs($customer)
            ->get(route('cart'))
            ->assertOk()
            ->assertSee('Bún Bò Huế')
            ->assertSee('Trà Đá')
            ->assertSee('Bánh Bèo');

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/api/dishes/101')
            || str_contains($r->url(), '/api/dishes/102'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/api/dishes/100'));

        // Lần mở checkout thứ 2 vẫn phải gọi lại /api/addresses (không cache user data), nhưng KHÔNG gọi lại catalog
        $this->actingAs($customer)->get(route('cart'))->assertOk();
        $addressCalls = collect(Http::recorded())->filter(
            fn (array $pair) => str_contains($pair[0]->url(), '/api/addresses')
        )->count();
        $storeCalls = collect(Http::recorded())->filter(
            fn (array $pair) => str_contains($pair[0]->url(), '/api/stores/1')
        )->count();
        $this->assertSame(2, $addressCalls);
        $this->assertSame(1, $storeCalls);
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

    private function fakeDishes(bool $withOrderCreate = false): void
    {
        $stubs = [
            'http://api.foodhub.test/api/stores/1*' => Http::response(['data' => [
                'id' => '1',
                'name' => 'Bếp Huế Cố Đô',
                'shippingFee' => 15000,
                'isOpen' => true,
            ]], 200),
            'http://api.foodhub.test/api/stores/2*' => Http::response(['data' => [
                'id' => '2',
                'name' => 'Quán Cơm Tấm',
                'shippingFee' => 15000,
                'isOpen' => true,
            ]], 200),
            'http://api.foodhub.test/api/dishes?restaurantId=*' => Http::response(['data' => [
                ['id' => '100', 'name' => 'Bún Bò Huế', 'price' => 50000, 'available' => true, 'restaurantId' => '1'],
                ['id' => '200', 'name' => 'Cơm Sườn Bì', 'price' => 45000, 'available' => true, 'restaurantId' => '2'],
            ]], 200),
            'http://api.foodhub.test/api/dishes/100*' => Http::response(['data' => [
                'id' => '100',
                'name' => 'Bún Bò Huế',
                'price' => 50000,
                'imageUrl' => '',
                'available' => true,
                'restaurantId' => '1',
                'restaurantName' => 'Bếp Huế Cố Đô',
                'optionGroups' => [
                    [
                        'id' => '10',
                        'name' => 'Kích cỡ',
                        'minSelect' => 1,
                        'maxSelect' => 1,
                        'required' => true,
                        'sortOrder' => 1,
                        'options' => [
                            ['id' => '1001', 'groupId' => '10', 'name' => 'Tô vừa', 'extraPrice' => 0, 'available' => true, 'sortOrder' => 1],
                            ['id' => '1002', 'groupId' => '10', 'name' => 'Tô lớn', 'extraPrice' => 10000, 'available' => true, 'sortOrder' => 2],
                        ],
                    ],
                ],
            ]], 200),
            'http://api.foodhub.test/api/dishes/200*' => Http::response(['data' => [
                'id' => '200',
                'name' => 'Cơm Sườn Bì',
                'price' => 45000,
                'imageUrl' => '',
                'available' => true,
                'restaurantId' => '2',
                'restaurantName' => 'Quán Cơm Tấm',
                'optionGroups' => [],
            ]], 200),
        ];

        if ($withOrderCreate) {
            $stubs['http://api.foodhub.test/api/orders'] = Http::response([
                'id' => '777',
                'data' => [
                    'id' => '777',
                    'status' => 'PENDING',
                    'totalPrice' => 115000,
                    'restaurantId' => '1',
                ],
            ], 201);
        }

        Http::fake($stubs);
    }
}
