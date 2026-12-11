<?php

namespace Tests\Feature\Customer;

use App\Auth\ApiUser;
use App\Services\PublicCatalogService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    public function test_home_page_displays_api_stores_categories_and_dishes_without_sending_token(): void
    {
        $this->fakeCatalogResponses();

        $user = ApiUser::fromApiProfile([
            'id' => '1',
            'uid' => 'uid-customer-1',
            'fullName' => 'Khách Test',
            'role' => 'user',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);

        $this->withSession(['api_id_token' => 'secret-user-token'])
            ->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Bếp Huế Cố Đô - Chi nhánh Hai Bà Trưng')
            ->assertSee('Đang mở cửa')
            ->assertSee('Bún Bò Huế Đặc Biệt Cố Đô')
            ->assertSee('70.000đ')
            ->assertSee('-21%')
            ->assertSee('4.9')
            ->assertSee('Món nước &amp; Bún bò', false)
            ->assertDontSee('Món Đã Ngưng Bán');

        Http::assertNotSent(fn (Request $request) => $request->hasHeader('Authorization'));
    }

    public function test_home_page_handles_empty_api_lists_gracefully(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/stores*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/dishes*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/categories*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/promotions*' => Http::response(['data' => []], 200),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Hiện chưa có quán ăn đối tác nào đang hoạt động.');
    }

    public function test_menu_page_supports_search_multi_category_price_sort_and_pagination(): void
    {
        $this->fakeCatalogResponses();

        // Tìm theo từ khóa q
        $this->get(route('menu', ['q' => 'Khổ Qua']))
            ->assertOk()
            ->assertSee('Canh Khổ Qua Thát Lát')
            ->assertDontSee('Bún Bò Huế Đặc Biệt Cố Đô');

        // Lọc nhiều danh mục
        $this->get(route('menu', ['categories' => ['Đồ uống tươi mát', 'Canh truyền thống']]))
            ->assertOk()
            ->assertSee('Trà Cung Đình Huế (Đá)')
            ->assertSee('Canh Khổ Qua Thát Lát')
            ->assertDontSee('Bún Bò Huế Đặc Biệt Cố Đô');

        // Lọc khoảng giá và sắp xếp tăng dần
        $this->get(route('menu', ['min_price' => 20000, 'max_price' => 35000, 'sort' => 'price_asc']))
            ->assertOk()
            ->assertSee('Trà Cung Đình Huế (Đá)')
            ->assertSee('Trà Đào Cam Sả Tươi')
            ->assertDontSee('Bún Bò Huế Đặc Biệt Cố Đô');

        // Bộ lọc đánh giá sao luôn hiển thị và lọc chính xác theo ratingAvg từ API
        $this->get(route('menu'))
            ->assertOk()
            ->assertSee('Từ 4.5 sao trở lên')
            ->assertSee('4.9')
            ->assertDontSee('Món Đã Ngưng Bán');

        $this->get(route('menu', ['min_rating' => 4.5]))
            ->assertOk()
            ->assertSee('Bún Bò Huế Đặc Biệt Cố Đô')
            ->assertDontSee('Trà Đào Cam Sả Tươi');
    }

    public function test_dish_detail_parses_option_groups_from_api(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/dishes/101*' => Http::response([
                'data' => [
                    'id' => '101',
                    'name' => 'Bún Bò Huế Đặc Biệt Cố Đô',
                    'price' => 55000,
                    'imageUrl' => 'https://img.example.test/bunbo.jpg',
                    'category' => 'Món nước & Bún bò',
                    'description' => 'Nước dùng đậm đà',
                    'available' => true,
                    'restaurantId' => '1',
                    'restaurantName' => 'Bếp Huế Cố Đô',
                    'ratingAvg' => 4.9,
                    'ratingCount' => 32,
                    'optionGroups' => [
                        [
                            'id' => '10',
                            'name' => 'Kích cỡ tô',
                            'minSelect' => 1,
                            'maxSelect' => 1,
                            'required' => true,
                            'sortOrder' => 1,
                            'options' => [
                                [
                                    'id' => '100',
                                    'groupId' => '10',
                                    'name' => 'Tô đặc biệt',
                                    'extraPrice' => 15000,
                                    'available' => true,
                                    'sortOrder' => 1,
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $dish = app(PublicCatalogService::class)->dish('101');

        $this->assertNotNull($dish);
        $this->assertCount(1, $dish->option_groups);
        $this->assertSame('Kích cỡ tô', $dish->option_groups->first()->name);
        $this->assertTrue($dish->option_groups->first()->required);
        $this->assertSame('Tô đặc biệt', $dish->option_groups->first()->options->first()->name);
        $this->assertSame(15000.0, $dish->option_groups->first()->options->first()->extra_price);
    }

    public function test_menu_page_paginates_12_items_per_page(): void
    {
        $dishes = [];
        for ($i = 1; $i <= 15; $i++) {
            $dishes[] = [
                'id' => (string) $i,
                'name' => sprintf('Món Số %02d', $i),
                'price' => 30000 + ($i * 1000),
                'imageUrl' => '',
                'category' => 'Món chính',
                'description' => 'Mô tả món',
                'available' => true,
                'restaurantId' => '1',
            ];
        }

        Http::fake([
            'http://api.foodhub.test/api/stores*' => Http::response(['data' => [
                ['id' => '1', 'name' => 'Quán 1', 'rating' => 4.5, 'address' => '123 Đường A', 'deliveryTime' => '20'],
            ]], 200),
            'http://api.foodhub.test/api/dishes*' => Http::response(['data' => $dishes], 200),
            'http://api.foodhub.test/api/categories*' => Http::response(['data' => [
                ['name' => 'Món chính', 'dishCount' => 15],
            ]], 200),
            'http://api.foodhub.test/api/promotions*' => Http::response(['data' => []], 200),
        ]);

        $this->get(route('menu'))
            ->assertOk()
            ->assertSee('Món Số 15')
            ->assertSee('Món Số 04')
            ->assertDontSee('Món Số 03');

        $this->get(route('menu', ['page' => 2]))
            ->assertOk()
            ->assertSee('Món Số 03')
            ->assertSee('Món Số 01')
            ->assertDontSee('Món Số 15');
    }

    public function test_deals_page_displays_active_vouchers_and_excludes_expired_or_inactive(): void
    {
        $this->fakeCatalogResponses();

        $this->get(route('deals'))
            ->assertOk()
            ->assertSee('BEPHUE')
            ->assertSee('Ưu đãi Bếp Huế Cố Đô')
            ->assertSee('Bún Bò Huế Đặc Biệt Cố Đô')
            ->assertDontSee('EXPIRED99')
            ->assertDontSee('INACTIVE50');
    }

    public function test_public_catalog_retries_once_without_token_when_receiving_401(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/stores*' => Http::sequence()
                ->push(['error' => 'Thiếu Firebase ID token'], 401)
                ->push(['data' => [
                    ['id' => '1', 'name' => 'Quán Thử Lại Thành Công', 'rating' => 4.8, 'address' => 'Q.1'],
                ]], 200),
            'http://api.foodhub.test/api/dishes*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/categories*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/promotions*' => Http::response(['data' => []], 200),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Quán Thử Lại Thành Công');
    }

    public function test_public_pages_render_friendly_error_view_when_api_fails_or_times_out(): void
    {
        Http::fake(function (): void {
            throw new ConnectionException('Connection timed out');
        });

        foreach (['home', 'menu', 'deals'] as $routeName) {
            Cache::flush();

            $this->get(route($routeName))
                ->assertStatus(503)
                ->assertSee('Không thể tải dữ liệu lúc này')
                ->assertSee('Thử lại');
        }
    }

    public function test_public_catalog_caches_responses_for_60_seconds(): void
    {
        $this->fakeCatalogResponses();

        $this->get(route('home'))->assertOk();
        $this->get(route('home'))->assertOk();

        // 4 endpoint (stores, dishes, categories, promotions) chỉ gọi đúng 1 lần trong 60s
        Http::assertSentCount(4);
    }

    private function fakeCatalogResponses(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/stores*' => Http::response(['data' => [
                [
                    'id' => '1',
                    'name' => 'Bếp Huế Cố Đô - Chi nhánh Hai Bà Trưng',
                    'rating' => 4.8,
                    'address' => '120 Hai Bà Trưng, Q.1',
                    'deliveryTime' => '20',
                    'description' => 'Ẩm thực Huế',
                    'coverImage' => 'https://img.example.test/store1.jpg',
                    'avatarUrl' => 'https://img.example.test/logo1.jpg',
                    'isOpen' => true,
                ],
            ]], 200),
            'http://api.foodhub.test/api/dishes*' => Http::response(['data' => [
                [
                    'id' => '101',
                    'name' => 'Bún Bò Huế Đặc Biệt Cố Đô',
                    'price' => 55000,
                    'originalPrice' => 70000,
                    'imageUrl' => 'https://img.example.test/bunbo.jpg',
                    'category' => 'Món nước & Bún bò',
                    'description' => 'Nước dùng đậm đà',
                    'available' => true,
                    'restaurantId' => '1',
                    'ratingAvg' => 4.9,
                    'ratingCount' => 32,
                    'storeName' => 'Bếp Huế Cố Đô - Chi nhánh Hai Bà Trưng',
                ],
                [
                    'id' => '102',
                    'name' => 'Canh Khổ Qua Thát Lát',
                    'price' => 40000,
                    'imageUrl' => 'https://img.example.test/khoqua.jpg',
                    'category' => 'Canh truyền thống',
                    'description' => 'Thanh mát',
                    'available' => true,
                    'restaurantId' => '1',
                    'ratingAvg' => 4.6,
                    'ratingCount' => 12,
                    'storeName' => 'Bếp Huế Cố Đô - Chi nhánh Hai Bà Trưng',
                ],
                [
                    'id' => '103',
                    'name' => 'Trà Cung Đình Huế (Đá)',
                    'price' => 25000,
                    'imageUrl' => 'https://img.example.test/tracungdinh.jpg',
                    'category' => 'Đồ uống tươi mát',
                    'description' => 'Thảo mộc',
                    'available' => true,
                    'restaurantId' => '1',
                    'ratingAvg' => 4.5,
                    'ratingCount' => 10,
                    'storeName' => 'Bếp Huế Cố Đô - Chi nhánh Hai Bà Trưng',
                ],
                [
                    'id' => '104',
                    'name' => 'Trà Đào Cam Sả Tươi',
                    'price' => 30000,
                    'imageUrl' => 'https://img.example.test/tradao.jpg',
                    'category' => 'Đồ uống tươi mát',
                    'description' => 'Mát lạnh',
                    'available' => true,
                    'restaurantId' => '1',
                    'ratingAvg' => 4.2,
                    'ratingCount' => 5,
                    'storeName' => 'Bếp Huế Cố Đô - Chi nhánh Hai Bà Trưng',
                ],
                [
                    'id' => '105',
                    'name' => 'Món Đã Ngưng Bán',
                    'price' => 20000,
                    'imageUrl' => '',
                    'category' => 'Món phụ',
                    'description' => 'Không còn bán',
                    'available' => false,
                    'restaurantId' => '1',
                    'ratingAvg' => 0,
                    'ratingCount' => 0,
                    'storeName' => 'Bếp Huế Cố Đô - Chi nhánh Hai Bà Trưng',
                ],
            ]], 200),
            'http://api.foodhub.test/api/categories*' => Http::response(['data' => [
                ['name' => 'Đồ uống tươi mát', 'dishCount' => 2],
                ['name' => 'Món nước & Bún bò', 'dishCount' => 1],
                ['name' => 'Canh truyền thống', 'dishCount' => 1],
            ]], 200),
            'http://api.foodhub.test/api/promotions*' => Http::response(['data' => [
                [
                    'id' => '1',
                    'code' => 'BEPHUE',
                    'title' => 'Ưu đãi Bếp Huế Cố Đô',
                    'description' => 'Giảm 20K cho đơn từ 100K',
                    'type' => 'fixed',
                    'value' => 20000,
                    'maxDiscount' => 0,
                    'minOrderValue' => 100000,
                    'status' => 'active',
                    'startDate' => null,
                    'endDate' => now()->addDays(7)->format('Y-m-d H:i:s'),
                ],
                [
                    'id' => '2',
                    'code' => 'EXPIRED99',
                    'title' => 'Voucher Hết Hạn',
                    'description' => 'Hết hạn',
                    'type' => 'fixed',
                    'value' => 99000,
                    'maxDiscount' => 0,
                    'minOrderValue' => 50000,
                    'status' => 'active',
                    'startDate' => null,
                    'endDate' => now()->subDay()->format('Y-m-d H:i:s'),
                ],
                [
                    'id' => '3',
                    'code' => 'INACTIVE50',
                    'title' => 'Voucher Tạm Tắt',
                    'description' => 'Đã tắt',
                    'type' => 'percentage',
                    'value' => 50,
                    'maxDiscount' => 30000,
                    'minOrderValue' => 50000,
                    'status' => 'expired',
                    'startDate' => null,
                    'endDate' => null,
                ],
            ]], 200),
        ]);
    }

    public function test_catalog_cache_uses_distinct_ttls_and_can_be_cleared(): void
    {
        $this->fakeCatalogResponses();

        $this->get(route('home'))->assertOk();
        Http::assertSentCount(4);

        // Sau 125 giây: dishes (120s) hết hạn và gọi lại API; stores/categories/promotions (300s) vẫn hit cache
        $this->travel(125)->seconds();
        $this->get(route('home'))->assertOk();
        Http::assertSentCount(5);

        // Lệnh artisan catalog:clear xóa toàn bộ cache catalog
        $this->artisan('catalog:clear')->assertSuccessful();
        $this->get(route('home'))->assertOk();
        Http::assertSentCount(9);
    }
}
