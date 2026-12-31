<?php

namespace Tests\Feature\SellerAdmin;

use App\Auth\ApiUser;
use App\Enums\UserRole;
use App\Exceptions\ShopApiException;
use App\Http\Controllers\Concerns\HandlesApiMutations;
use Illuminate\Http\Request;
use Tests\TestCase;

class SellerAdminAccessTest extends TestCase
{
    public function test_api_user_maps_spring_roles_correctly(): void
    {
        $seller = ApiUser::fromApiProfile(['id' => '1', 'uid' => 'u-1', 'role' => 'restaurant']);
        $driver = ApiUser::fromApiProfile(['id' => '2', 'uid' => 'u-2', 'role' => 'shipper']);
        $customer = ApiUser::fromApiProfile(['id' => '3', 'uid' => 'u-3', 'role' => 'user']);
        $admin = ApiUser::fromApiProfile(['id' => '4', 'uid' => 'u-4', 'role' => 'admin']);

        $this->assertSame(UserRole::Seller, $seller->role);
        $this->assertSame(UserRole::Driver, $driver->role);
        $this->assertSame(UserRole::Customer, $customer->role);
        $this->assertSame(UserRole::Admin, $admin->role);
    }

    public function test_guest_is_redirected_to_login_on_seller_and_admin_routes(): void
    {
        $this->get(route('seller.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_non_seller_roles_receive_403_on_seller_routes(): void
    {
        foreach (['user', 'shipper', 'admin'] as $apiRole) {
            $user = ApiUser::fromApiProfile([
                'id' => '10',
                'uid' => 'uid-'.$apiRole,
                'fullName' => 'Test '.$apiRole,
                'role' => $apiRole,
            ]);

            $this->withSession([
                'api_id_token' => 'token-'.$apiRole,
                'api_user' => $user->toSessionArray(),
            ])
                ->actingAs($user)
                ->get(route('seller.dashboard'))
                ->assertForbidden();
        }
    }

    public function test_seller_role_can_access_seller_dashboard_and_is_blocked_from_admin(): void
    {
        $seller = ApiUser::fromApiProfile([
            'id' => '20',
            'uid' => 'uid-restaurant',
            'fullName' => 'Chủ Quán',
            'role' => 'restaurant',
        ]);

        $this->withSession([
            'api_id_token' => 'token-seller',
            'api_user' => $seller->toSessionArray(),
        ])
            ->actingAs($seller)
            ->get(route('seller.dashboard'))
            ->assertOk();

        $this->withSession([
            'api_id_token' => 'token-seller',
            'api_user' => $seller->toSessionArray(),
        ])
            ->actingAs($seller)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_non_admin_roles_receive_403_on_admin_routes_and_admin_is_allowed(): void
    {
        foreach (['user', 'shipper', 'restaurant'] as $apiRole) {
            $user = ApiUser::fromApiProfile([
                'id' => '30',
                'uid' => 'uid-'.$apiRole,
                'fullName' => 'Test '.$apiRole,
                'role' => $apiRole,
            ]);

            $this->withSession([
                'api_id_token' => 'token-'.$apiRole,
                'api_user' => $user->toSessionArray(),
            ])
                ->actingAs($user)
                ->get(route('admin.dashboard'))
                ->assertForbidden();
        }

        $admin = ApiUser::fromApiProfile([
            'id' => '31',
            'uid' => 'uid-admin',
            'fullName' => 'Quản trị viên',
            'role' => 'admin',
        ]);

        $this->withSession([
            'api_id_token' => 'token-admin',
            'api_user' => $admin->toSessionArray(),
        ])
            ->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_submit_token_prevents_double_submit_and_friendly_errors_map_statuses(): void
    {
        $helper = new class {
            use HandlesApiMutations;

            public function issue(Request $request): string
            {
                return $this->issueSubmitToken($request, 'test_submit_token');
            }

            public function consume(Request $request): bool
            {
                return $this->consumeSubmitToken($request, 'test_submit_token');
            }

            public function mapError(ShopApiException $exception): string
            {
                return $this->friendlyApiError($exception);
            }
        };

        $session = $this->app['session']->driver();
        $session->start();

        $req1 = Request::create('/test', 'POST');
        $req1->setLaravelSession($session);
        $token = $helper->issue($req1);

        $req2 = Request::create('/test', 'POST', ['_submit_token' => $token]);
        $req2->setLaravelSession($session);
        $this->assertTrue($helper->consume($req2));

        // Bấm lần 2 với cùng token cũ phải bị chặn
        $req3 = Request::create('/test', 'POST', ['_submit_token' => $token]);
        $req3->setLaravelSession($session);
        $this->assertFalse($helper->consume($req3));

        $this->assertSame('Không có quyền', $helper->mapError(new ShopApiException(403, 'Không có quyền')));
        $this->assertSame('Không tìm thấy dữ liệu yêu cầu.', $helper->mapError(new ShopApiException(404, '')));
        $this->assertSame('Xung đột trạng thái', $helper->mapError(new ShopApiException(409, 'Xung đột trạng thái')));
        $this->assertSame('Dữ liệu sai', $helper->mapError(new ShopApiException(422, 'Dữ liệu sai')));
    }
}
