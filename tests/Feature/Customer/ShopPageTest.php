<?php

namespace Tests\Feature\Customer;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShopPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    public function test_shop_page_displays_store_info_categories_and_all_available_dishes(): void
    {
        $this->fakeShopResponses();

        $response = $this->get(route('shop.show', '1'))
            ->assertOk()
            ->assertSee('Bếp Huế Cố Đô')
            ->assertSee('Đang nhận đơn')
            ->assertSee('08:00 - 21:30')
            ->assertSee('Món nổi bật của quán')
            ->assertSee('Tất cả món ăn của Bếp Huế Cố Đô')
            ->assertSee('Xem tất cả món (5)')
            ->assertSee('Thu gọn')
            ->assertSee('Món nước &amp; Bún bò', false)
            ->assertSee('Đồ uống tươi mát')
            ->assertSee('Bún Bò Huế Đặc Biệt Cố Đô')
            ->assertSee('Trà Cung Đình Huế (Đá)')
            ->assertDontSee('Món Tạm Hết');

        $html = $response->getContent();
        $posSignature = strpos($html, 'Món nổi bật của quán');
        $posShopMenu = strpos($html, 'Tất cả món ăn của');
        $this->assertNotFalse($posSignature);
        $this->assertNotFalse($posShopMenu);
        $this->assertTrue($posSignature < $posShopMenu);
    }

    public function test_shop_page_filters_dishes_by_category(): void
    {
        $this->fakeShopResponses();

        $response = $this->get(route('shop.show', ['store' => '1', 'category' => 'Đồ uống tươi mát']))
            ->assertOk()
            ->assertDontSee('Thu gọn');

        $html = $response->getContent();
        $menuSection = substr($html, (int) strpos($html, 'id="shop-menu"'));
        $this->assertStringContainsString('Đồ uống tươi mát', $menuSection);
        $this->assertStringContainsString('Trà Cung Đình Huế (Đá)', $menuSection);
        $this->assertStringContainsString('Trà Đào Cam Sả Tươi', $menuSection);
        $this->assertStringNotContainsString('Bánh Bèo Chén Tôm Cháy', $menuSection);
    }

    public function test_shop_page_supports_in_shop_search_and_sorting(): void
    {
        $this->fakeShopResponses();

        $searchHtml = $this->get(route('shop.show', ['store' => '1', 'q' => 'Khổ Qua']))
            ->assertOk()
            ->getContent();
        $searchMenu = substr($searchHtml, (int) strpos($searchHtml, 'id="shop-menu"'));
        $this->assertStringContainsString('Canh Khổ Qua Thát Lát', $searchMenu);
        $this->assertStringNotContainsString('Bún Bò Huế Đặc Biệt Cố Đô', $searchMenu);

        $sortHtml = $this->get(route('shop.show', ['store' => '1', 'sort' => 'price_asc']))
            ->assertOk()
            ->getContent();
        $sortMenu = substr($sortHtml, (int) strpos($sortHtml, 'id="shop-menu"'));
        $posTea = strpos($sortMenu, 'Trà Cung Đình Huế (Đá)');
        $posBunBo = strpos($sortMenu, 'Bún Bò Huế Đặc Biệt Cố Đô');
        $this->assertNotFalse($posTea);
        $this->assertNotFalse($posBunBo);
        $this->assertTrue($posTea < $posBunBo);

        $ratingHtml = $this->get(route('shop.show', ['store' => '1', 'sort' => 'rating']))
            ->assertOk()
            ->assertSee('Đánh giá cao nhất')
            ->getContent();
        $ratingMenu = substr($ratingHtml, (int) strpos($ratingHtml, 'id="shop-menu"'));
        $this->assertTrue(strpos($ratingMenu, 'Bún Bò Huế Đặc Biệt Cố Đô') < strpos($ratingMenu, 'Trà Đào Cam Sả Tươi'));
    }

    public function test_shop_page_handles_store_without_dishes_gracefully(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/stores/2*' => Http::response(['data' => [
                'id' => '2',
                'name' => 'Quán Chưa Có Món',
                'rating' => 4.2,
                'address' => '20 Lê Lợi',
                'deliveryTime' => '15',
                'isOpen' => true,
            ]], 200),
            'http://api.foodhub.test/api/dishes*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/categories*' => Http::response(['data' => []], 200),
        ]);

        $this->get(route('shop.show', '2'))
            ->assertOk()
            ->assertSee('Quán Chưa Có Món')
            ->assertSee('Quán hiện chưa có món ăn nào đang mở bán.');
    }

    public function test_shop_page_returns_404_for_missing_or_invalid_store_id(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/stores/999999*' => Http::response(['error' => 'Không tìm thấy cửa hàng'], 404),
        ]);

        $this->get('/shop/999999')->assertNotFound();
        $this->get('/shop/not-a-number')->assertNotFound();
    }

    public function test_shop_page_renders_friendly_error_view_on_api_failure(): void
    {
        Http::fake(function (): void {
            throw new ConnectionException('Timeout');
        });

        $this->get(route('shop.show', '1'))
            ->assertStatus(503)
            ->assertSee('Không thể tải dữ liệu lúc này')
            ->assertSee('Thử lại');
    }

    private function fakeShopResponses(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/stores/1*' => Http::response(['data' => [
                'id' => '1',
                'name' => 'Bếp Huế Cố Đô',
                'rating' => 4.8,
                'address' => '120 Hai Bà Trưng, Q.1',
                'deliveryTime' => '20',
                'description' => 'Chuẩn vị cố đô',
                'coverImage' => 'https://img.example.test/cover.jpg',
                'avatarUrl' => 'https://img.example.test/logo.jpg',
                'openTime' => '08:00:00',
                'closeTime' => '21:30:00',
                'isOpen' => true,
            ]], 200),
            'http://api.foodhub.test/api/dishes*' => Http::response(['data' => [
                [
                    'id' => '10',
                    'name' => 'Bún Bò Huế Đặc Biệt Cố Đô',
                    'price' => 55000,
                    'originalPrice' => 65000,
                    'imageUrl' => '',
                    'category' => 'Món nước & Bún bò',
                    'description' => 'Đậm đà',
                    'available' => true,
                    'restaurantId' => '1',
                    'ratingAvg' => 4.9,
                    'ratingCount' => 20,
                    'storeName' => 'Bếp Huế Cố Đô',
                ],
                [
                    'id' => '11',
                    'name' => 'Bánh Bèo Chén Tôm Cháy',
                    'price' => 35000,
                    'imageUrl' => '',
                    'category' => 'Bánh Huế truyền thống',
                    'description' => 'Truyền thống',
                    'available' => true,
                    'restaurantId' => '1',
                    'ratingAvg' => 4.7,
                    'ratingCount' => 15,
                    'storeName' => 'Bếp Huế Cố Đô',
                ],
                [
                    'id' => '12',
                    'name' => 'Canh Khổ Qua Thát Lát',
                    'price' => 42000,
                    'imageUrl' => '',
                    'category' => 'Canh truyền thống',
                    'description' => 'Nóng hổi',
                    'available' => true,
                    'restaurantId' => '1',
                    'ratingAvg' => 4.5,
                    'ratingCount' => 8,
                    'storeName' => 'Bếp Huế Cố Đô',
                ],
                [
                    'id' => '13',
                    'name' => 'Trà Cung Đình Huế (Đá)',
                    'price' => 25000,
                    'imageUrl' => '',
                    'category' => 'Đồ uống tươi mát',
                    'description' => 'Giải nhiệt',
                    'available' => true,
                    'restaurantId' => '1',
                    'ratingAvg' => 4.4,
                    'ratingCount' => 6,
                    'storeName' => 'Bếp Huế Cố Đô',
                ],
                [
                    'id' => '14',
                    'name' => 'Trà Đào Cam Sả Tươi',
                    'price' => 30000,
                    'imageUrl' => '',
                    'category' => 'Đồ uống tươi mát',
                    'description' => 'Thơm ngon',
                    'available' => true,
                    'restaurantId' => '1',
                    'ratingAvg' => 4.1,
                    'ratingCount' => 4,
                    'storeName' => 'Bếp Huế Cố Đô',
                ],
                [
                    'id' => '15',
                    'name' => 'Món Tạm Hết',
                    'price' => 40000,
                    'imageUrl' => '',
                    'category' => 'Món phụ',
                    'description' => 'Hết hàng',
                    'available' => false,
                    'restaurantId' => '1',
                    'ratingAvg' => 0,
                    'ratingCount' => 0,
                    'storeName' => 'Bếp Huế Cố Đô',
                ],
            ]], 200),
            'http://api.foodhub.test/api/categories*' => Http::response(['data' => [
                ['name' => 'Đồ uống tươi mát', 'dishCount' => 2],
                ['name' => 'Món nước & Bún bò', 'dishCount' => 1],
                ['name' => 'Bánh Huế truyền thống', 'dishCount' => 1],
                ['name' => 'Canh truyền thống', 'dishCount' => 1],
            ]], 200),
        ]);
    }
}
