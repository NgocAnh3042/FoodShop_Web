<?php

namespace Tests\Feature\Customer;

use App\Auth\ApiUser;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HeaderAuthStateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);

        Http::fake([
            'http://api.foodhub.test/api/stores*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/dishes*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/categories*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/promotions*' => Http::response(['data' => []], 200),
        ]);
    }

    public function test_guest_sees_login_and_register_links_in_header(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertDontSee('action="'.route('logout').'"', false);
    }

    public function test_authenticated_customer_sees_account_menu_and_logout_in_header(): void
    {
        $customer = ApiUser::fromApiProfile([
            'id' => '1',
            'uid' => 'uid-customer',
            'fullName' => 'Khách Hàng Test',
            'role' => 'user',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Khách Hàng Test')
            ->assertSee('href="'.route('account.profile').'"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertDontSee('href="'.route('login').'"', false);
    }

    public function test_authenticated_seller_sees_seller_portal_link_in_header(): void
    {
        $seller = ApiUser::fromApiProfile([
            'id' => '2',
            'uid' => 'uid-seller',
            'fullName' => 'Chủ Quán Test',
            'role' => 'restaurant',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);

        $this->actingAs($seller)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('seller.dashboard').'"', false);
    }
}
