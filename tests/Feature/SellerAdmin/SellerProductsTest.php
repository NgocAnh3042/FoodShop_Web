<?php

namespace Tests\Feature\SellerAdmin;

use App\Auth\ApiUser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SellerProductsTest extends TestCase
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

    public function test_seller_products_displays_store_dishes_and_filters(): void
    {
        $auth = $this->sellerSession();

        Http::fake([
            'http://api.foodhub.test/api/stores/mine' => Http::response(['data' => ['id' => '55', 'name' => 'Quán Ngon']], 200),
            'http://api.foodhub.test/api/categories' => Http::response(['data' => [['id' => '1', 'name' => 'Bún phở'], ['id' => '2', 'name' => 'Đồ uống']]], 200),
            'http://api.foodhub.test/api/dishes*' => Http::response([
                'data' => [
                    ['id' => '101', 'name' => 'Bún bò Huế', 'category' => 'Bún phở', 'price' => 45000, 'available' => true],
                    ['id' => '102', 'name' => 'Trà đào', 'category' => 'Đồ uống', 'price' => 25000, 'available' => false],
                ],
            ], 200),
        ]);

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.products.index'))
            ->assertOk()
            ->assertSee('Bún bò Huế')
            ->assertSee('Trà đào')
            ->assertDontSee('Thêm danh mục mới');

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.products.index', ['q' => 'trà', 'status' => 'unavailable']))
            ->assertOk()
            ->assertSee('Trà đào')
            ->assertDontSee('Bún bò Huế');
    }

    public function test_seller_can_create_update_toggle_and_delete_dish_and_clear_public_cache(): void
    {
        $auth = $this->sellerSession();
        $capturedCreate = null;
        $capturedUpdate = null;
        $capturedToggle = null;
        $deletedCalled = false;

        Http::fake(function (Request $request) use (&$capturedCreate, &$capturedUpdate, &$capturedToggle, &$deletedCalled) {
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/stores/mine')) {
                return Http::response(['data' => ['id' => '55', 'name' => 'Quán Ngon']], 200);
            }
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/categories')) {
                return Http::response(['data' => []], 200);
            }
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/dishes/200')) {
                return Http::response([
                    'data' => [
                        'id' => '200',
                        'restaurantId' => '55',
                        'name' => 'Cơm tấm đặc biệt',
                        'category' => 'Cơm',
                        'price' => 55000,
                        'originalPrice' => 65000,
                        'imageUrl' => 'https://cdn.example.com/comtam.jpg',
                        'description' => 'Cơm tấm sườn bì chả',
                        'available' => true,
                    ],
                ], 200);
            }
            if ($request->method() === 'GET' && str_contains($request->url(), '/dishes')) {
                return Http::response(['data' => []], 200);
            }
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/dishes')) {
                $capturedCreate = $request->data();

                return Http::response(['id' => '200'], 201);
            }
            if ($request->method() === 'PUT' && str_ends_with($request->url(), '/dishes/200')) {
                if (($request->data()['available'] ?? null) === false) {
                    $capturedToggle = $request->data();
                } else {
                    $capturedUpdate = $request->data();
                }

                return Http::response(['ok' => true], 200);
            }
            if ($request->method() === 'DELETE' && str_ends_with($request->url(), '/dishes/200')) {
                $deletedCalled = true;

                return Http::response(['ok' => true], 200);
            }

            return Http::response([], 404);
        });

        $this->withSession($auth['session'])->actingAs($auth['user'])->get(route('seller.products.index'))->assertOk();
        $token = session('seller_products_submit_token');

        Cache::put('public_catalog:dishes:all', ['stale']);
        $this->withSession(array_merge($auth['session'], ['seller_products_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->post(route('seller.products.store'), [
                '_submit_token' => $token,
                'name' => 'Cơm tấm',
                'category' => 'Cơm',
                'price' => 40000,
                'original_price' => 50000,
                'image_url' => 'https://cdn.example.com/comtam.jpg',
                'available' => '1',
            ])
            ->assertRedirect(route('seller.products.index'));

        $this->assertFalse(Cache::has('public_catalog:dishes:all'));
        $this->assertSame(55, $capturedCreate['restaurantId']);
        $this->assertSame(40000, $capturedCreate['price']);
        $this->assertSame(50000, $capturedCreate['originalPrice']);

        $token = session('seller_products_submit_token');
        $this->withSession(array_merge($auth['session'], ['seller_products_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->put(route('seller.products.update', ['dishId' => '200']), [
                '_submit_token' => $token,
                'name' => 'Cơm tấm đặc biệt',
                'price' => 55000,
                'available' => '1',
            ])
            ->assertRedirect(route('seller.products.index'));

        $this->assertSame('Cơm tấm đặc biệt', $capturedUpdate['name']);

        $token = session('seller_products_submit_token');
        $this->withSession(array_merge($auth['session'], ['seller_products_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->patch(route('seller.products.toggle', ['dishId' => '200']), [
                '_submit_token' => $token,
                'available' => '0',
            ])
            ->assertRedirect(route('seller.products.index'));

        $this->assertSame(55, $capturedToggle['restaurantId']);
        $this->assertSame('Cơm tấm đặc biệt', $capturedToggle['name']);
        $this->assertSame(55000, $capturedToggle['price']);
        $this->assertSame(65000, $capturedToggle['originalPrice']);
        $this->assertSame('Cơm', $capturedToggle['category']);
        $this->assertSame('https://cdn.example.com/comtam.jpg', $capturedToggle['imageUrl']);
        $this->assertSame('Cơm tấm sườn bì chả', $capturedToggle['description']);
        $this->assertFalse($capturedToggle['available']);

        $token = session('seller_products_submit_token');
        $this->withSession(array_merge($auth['session'], ['seller_products_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->delete(route('seller.products.destroy', ['dishId' => '200']), [
                '_submit_token' => $token,
            ])
            ->assertRedirect(route('seller.products.index'));

        $this->assertTrue($deletedCalled);
    }

    public function test_seller_option_groups_preserves_existing_groups_when_appending(): void
    {
        $auth = $this->sellerSession();
        $capturedPut = null;

        Http::fake(function (Request $request) use (&$capturedPut) {
            if ($request->method() === 'GET' && str_contains($request->url(), '/dishes/200/option-groups')) {
                return Http::response([
                    'data' => [
                        [
                            'id' => '10',
                            'name' => 'Kích cỡ',
                            'minSelect' => 1,
                            'maxSelect' => 1,
                            'required' => true,
                            'options' => [
                                ['id' => '100', 'name' => 'Size M', 'extraPrice' => 0, 'available' => true],
                            ],
                        ],
                    ],
                ], 200);
            }
            if ($request->method() === 'PUT' && str_contains($request->url(), '/dishes/200/option-groups')) {
                $capturedPut = $request->data();

                return Http::response(['data' => []], 200);
            }

            return Http::response([], 404);
        });

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.products.options', ['dishId' => '200']))
            ->assertOk()
            ->assertSee('Kích cỡ')
            ->assertSee('Size M');

        $token = session('seller_products_submit_token');
        $this->withSession(array_merge($auth['session'], ['seller_products_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->put(route('seller.products.options.save', ['dishId' => '200']), [
                '_submit_token' => $token,
                'mode' => 'append',
                'group' => [
                    'name' => 'Topping thêm',
                    'min_select' => 0,
                    'max_select' => 2,
                    'options' => [
                        ['name' => 'Trứng ốp la', 'extra_price' => 8000, 'available' => '1'],
                    ],
                ],
            ])
            ->assertRedirect(route('seller.products.options', ['dishId' => '200']))
            ->assertSessionHas('status');

        $this->assertCount(2, $capturedPut['optionGroups']);
        $this->assertSame('Kích cỡ', $capturedPut['optionGroups'][0]['name']);
        $this->assertSame(10, $capturedPut['optionGroups'][0]['id']);
        $this->assertSame('Topping thêm', $capturedPut['optionGroups'][1]['name']);
    }

    public function test_seller_products_validates_422_wrong_role_double_submit_and_401(): void
    {
        $customer = ApiUser::fromApiProfile(['id' => '1', 'uid' => 'c1', 'role' => 'user']);
        $this->withSession(['api_id_token' => 't', 'api_user' => $customer->toSessionArray()])
            ->actingAs($customer)
            ->get(route('seller.products.index'))
            ->assertForbidden();

        $auth = $this->sellerSession();
        Http::fake(function (Request $request) {
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/stores/mine')) {
                return Http::response(['data' => ['id' => '55', 'name' => 'Quán Ngon']], 200);
            }
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/categories')) {
                return Http::response(['data' => []], 200);
            }
            if ($request->method() === 'GET' && str_contains($request->url(), '/dishes')) {
                return Http::response(['data' => []], 200);
            }
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/dishes')) {
                return Http::response(['error' => 'Tên món bị trùng'], 422);
            }

            return Http::response([], 404);
        });

        $this->withSession($auth['session'])->actingAs($auth['user'])->get(route('seller.products.index'))->assertOk();
        $token = session('seller_products_submit_token');

        $this->withSession(array_merge($auth['session'], ['seller_products_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->post(route('seller.products.store'), [
                '_submit_token' => $token,
                'name' => 'Món trùng',
                'price' => 30000,
            ])
            ->assertRedirect(route('seller.products.index'))
            ->assertSessionHasErrors('dish');

        // Double submit bị chặn
        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->post(route('seller.products.store'), [
                '_submit_token' => $token,
                'name' => 'Món trùng',
                'price' => 30000,
            ])
            ->assertRedirect(route('seller.products.index'))
            ->assertSessionHasErrors('dish');
    }

    public function test_seller_products_logs_out_on_401(): void
    {
        $auth = $this->sellerSession();
        Http::fake([
            'http://api.foodhub.test/api/stores/mine' => Http::response(['error' => 'Unauthorized'], 401),
            'http://api.foodhub.test/api/categories' => Http::response(['data' => []], 200),
        ]);

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('seller.products.index'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('api_id_token');
    }
}
