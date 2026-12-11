<?php

namespace Tests\Feature\Customer;

use App\Auth\ApiUser;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AccountNavigationTest extends TestCase
{
    public function test_account_sections_render_with_the_shared_navigation(): void
    {
        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
        Http::fake([
            'http://api.foodhub.test/api/orders*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/addresses*' => Http::response(['data' => []], 200),
        ]);

        $user = ApiUser::fromApiProfile([
            'id' => '1',
            'uid' => 'uid-nav-1',
            'fullName' => 'Khách Navigation',
            'role' => 'user',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);

        $this->withSession(['api_id_token' => 'nav-token'])->actingAs($user);

        $sections = [
            'account' => 'Thông tin cá nhân',
            'account.profile' => 'Thông tin cá nhân',
            'account.orders' => 'Đơn hàng của tôi',
            'account.vouchers' => 'Kho voucher & Ưu đãi của tôi',
            'account.addresses' => 'Địa chỉ đã lưu',
            'account.favorites' => 'Món & Quán yêu thích',
        ];

        foreach ($sections as $route => $title) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee($title)
                ->assertSee(route('account.profile'), false)
                ->assertSee(route('account.orders'), false)
                ->assertSee(route('account.vouchers'), false)
                ->assertSee(route('account.addresses'), false)
                ->assertSee(route('account.favorites'), false);
        }
    }

    public function test_guest_is_redirected_to_login_from_account_pages(): void
    {
        $this->get(route('account'))
            ->assertRedirect(route('login'));
    }
}
