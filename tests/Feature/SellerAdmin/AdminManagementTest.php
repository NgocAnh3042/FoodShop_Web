<?php

namespace Tests\Feature\SellerAdmin;

use App\Auth\ApiUser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    private function adminSession(): array
    {
        $admin = ApiUser::fromApiProfile([
            'id' => '1',
            'uid' => 'uid-admin-self',
            'fullName' => 'Admin Chính',
            'role' => 'admin',
            'status' => 'ACTIVE',
        ]);

        return [
            'user' => $admin,
            'session' => [
                'api_id_token' => 'admin-token',
                'api_user' => $admin->toSessionArray(),
            ],
        ];
    }

    private function sampleUsers(): array
    {
        return [
            ['id' => '1', 'uid' => 'uid-admin-self', 'fullName' => 'Admin Chính', 'email' => 'admin@fh.vn', 'role' => 'admin', 'status' => 'ACTIVE', 'isAvailable' => true],
            ['id' => '2', 'uid' => 'uid-seller-2', 'fullName' => 'Chủ Quán B', 'email' => 'seller@fh.vn', 'role' => 'restaurant', 'status' => 'ACTIVE', 'isAvailable' => true],
            ['id' => '3', 'uid' => 'uid-cust-3', 'fullName' => 'Khách C', 'email' => 'cust@fh.vn', 'role' => 'user', 'status' => 'ACTIVE', 'isAvailable' => true],
        ];
    }

    public function test_admin_dashboard_displays_real_counts_without_fake_blocks(): void
    {
        $auth = $this->adminSession();

        Http::fake([
            'http://api.foodhub.test/api/users' => Http::response(['data' => $this->sampleUsers()], 200),
            'http://api.foodhub.test/api/stores' => Http::response(['data' => [['id' => '1', 'name' => 'Quán 1']]], 200),
            'http://api.foodhub.test/api/orders*' => Http::response([
                'data' => [
                    ['id' => '10', 'status' => 'completed'],
                    ['id' => '11', 'status' => 'pending'],
                ],
            ], 200),
        ]);

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('trong 2 đơn gần nhất')
            ->assertSee('Khách: 1 • Quán: 1 • Shipper: 0 • Admin: 1');
    }

    public function test_admin_partners_displays_users_filters_updates_and_deletes(): void
    {
        $auth = $this->adminSession();
        $capturedPatch = null;
        $deletedUid = null;

        Http::fake(function (Request $request) use (&$capturedPatch, &$deletedUid) {
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/users')) {
                return Http::response(['data' => $this->sampleUsers()], 200);
            }
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/stores')) {
                return Http::response(['data' => [['id' => '1', 'name' => 'Bún Huế', 'address' => '12 Lê Lợi']]], 200);
            }
            if ($request->method() === 'PATCH' && str_ends_with($request->url(), '/users/uid-cust-3')) {
                $capturedPatch = $request->data();

                return Http::response(['ok' => true], 200);
            }
            if ($request->method() === 'DELETE' && str_ends_with($request->url(), '/users/uid-cust-3')) {
                $deletedUid = 'uid-cust-3';

                return Http::response(['ok' => true], 200);
            }

            return Http::response([], 404);
        });

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('admin.partners.index', ['role' => 'restaurant']))
            ->assertOk()
            ->assertSee('Chủ Quán B')
            ->assertSee('Bún Huế')
            ->assertDontSee('Khách C');

        $token = session('admin_partners_submit_token');
        $this->withSession(array_merge($auth['session'], ['admin_partners_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->patch(route('admin.partners.users.update', ['firebaseUid' => 'uid-cust-3']), [
                '_submit_token' => $token,
                'role' => 'shipper',
                'is_available' => '0',
            ])
            ->assertRedirect(route('admin.partners.index'));

        $this->assertSame(['role' => 'shipper', 'isAvailable' => false], $capturedPatch);

        $token = session('admin_partners_submit_token');
        $this->withSession(array_merge($auth['session'], ['admin_partners_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->delete(route('admin.partners.users.destroy', ['firebaseUid' => 'uid-cust-3']), [
                '_submit_token' => $token,
            ])
            ->assertRedirect(route('admin.partners.index'));

        $this->assertSame('uid-cust-3', $deletedUid);
    }

    public function test_admin_partners_handles_409_double_submit_and_wrong_role(): void
    {
        $seller = ApiUser::fromApiProfile(['id' => '2', 'uid' => 's1', 'role' => 'restaurant']);
        $this->withSession(['api_id_token' => 't', 'api_user' => $seller->toSessionArray()])
            ->actingAs($seller)
            ->get(route('admin.partners.index'))
            ->assertForbidden();

        $auth = $this->adminSession();
        Http::fake([
            'http://api.foodhub.test/api/users' => Http::response(['data' => $this->sampleUsers()], 200),
            'http://api.foodhub.test/api/stores' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/users/uid-admin-self' => Http::response(['error' => 'Không thể tự xóa tài khoản quản trị'], 409),
        ]);

        $this->withSession($auth['session'])->actingAs($auth['user'])->get(route('admin.partners.index'))->assertOk();
        $token = session('admin_partners_submit_token');

        $this->withSession(array_merge($auth['session'], ['admin_partners_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->delete(route('admin.partners.users.destroy', ['firebaseUid' => 'uid-admin-self']), [
                '_submit_token' => $token,
            ])
            ->assertRedirect(route('admin.partners.index'))
            ->assertSessionHasErrors('users');

        // Double submit bị chặn
        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->delete(route('admin.partners.users.destroy', ['firebaseUid' => 'uid-admin-self']), [
                '_submit_token' => $token,
            ])
            ->assertRedirect(route('admin.partners.index'))
            ->assertSessionHasErrors('users');
    }

    public function test_admin_promotions_crud_and_cache_clear(): void
    {
        $auth = $this->adminSession();
        $capturedCreate = null;
        $capturedPatch = null;
        $deletedId = null;

        Http::fake(function (Request $request) use (&$capturedCreate, &$capturedPatch, &$deletedId) {
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/promotions')) {
                return Http::response([
                    'data' => [
                        ['id' => '9', 'code' => 'TEST10', 'title' => 'Giảm 10%', 'type' => 'percentage', 'value' => 10, 'status' => 'active'],
                    ],
                ], 200);
            }
            if ($request->method() === 'GET' && str_ends_with($request->url(), '/stores')) {
                return Http::response(['data' => []], 200);
            }
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/promotions')) {
                $capturedCreate = $request->data();

                return Http::response(['id' => '10'], 201);
            }
            if ($request->method() === 'PATCH' && str_ends_with($request->url(), '/promotions/9')) {
                $capturedPatch = $request->data();

                return Http::response(['ok' => true], 200);
            }
            if ($request->method() === 'DELETE' && str_ends_with($request->url(), '/promotions/9')) {
                $deletedId = '9';

                return Http::response(['ok' => true], 200);
            }

            return Http::response([], 404);
        });

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('admin.promotions.index'))
            ->assertOk()
            ->assertSee('TEST10');

        $token = session('admin_promotions_submit_token');
        Cache::put('public_catalog:promotions', ['stale']);

        $this->withSession(array_merge($auth['session'], ['admin_promotions_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->post(route('admin.promotions.store'), [
                '_submit_token' => $token,
                'code' => 'sale20',
                'title' => 'Giảm 20%',
                'type' => 'percentage',
                'value' => 20,
                'start_date' => '2026-12-31T10:00',
                'end_date' => '2027-01-05T23:59',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.promotions.index'));

        $this->assertFalse(Cache::has('public_catalog:promotions'));
        $this->assertSame('SALE20', $capturedCreate['code']);
        $this->assertSame('percentage', $capturedCreate['type']);

        $token = session('admin_promotions_submit_token');
        $this->withSession(array_merge($auth['session'], ['admin_promotions_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->patch(route('admin.promotions.update', ['id' => '9']), [
                '_submit_token' => $token,
                'status' => 'inactive',
            ])
            ->assertRedirect(route('admin.promotions.index'));

        $this->assertSame(['status' => 'inactive'], $capturedPatch);

        $token = session('admin_promotions_submit_token');
        $this->withSession(array_merge($auth['session'], ['admin_promotions_submit_token' => $token]))
            ->actingAs($auth['user'])
            ->delete(route('admin.promotions.destroy', ['id' => '9']), [
                '_submit_token' => $token,
            ])
            ->assertRedirect(route('admin.promotions.index'));

        $this->assertSame('9', $deletedId);
    }

    public function test_admin_logs_out_on_401_and_coming_soon_pages_render(): void
    {
        $auth = $this->adminSession();

        foreach (['admin.drivers.index', 'admin.disputes.index', 'admin.finance.index', 'admin.settings.index', 'admin.theme.index'] as $r) {
            $this->withSession($auth['session'])->actingAs($auth['user'])->get(route($r))->assertOk()->assertSee('Sắp ra mắt');
        }

        $seller = ApiUser::fromApiProfile(['id' => '20', 'uid' => 'uid-seller', 'role' => 'restaurant']);
        foreach (['seller.reports.index', 'seller.delivery.index', 'seller.referrals.index'] as $r) {
            $this->withSession(['api_id_token' => 's', 'api_user' => $seller->toSessionArray()])
                ->actingAs($seller)
                ->get(route($r))
                ->assertOk()
                ->assertSee('Sắp ra mắt');
        }

        Http::fake([
            'http://api.foodhub.test/api/users' => Http::response(['error' => 'Unauthorized'], 401),
            'http://api.foodhub.test/api/stores' => Http::response(['data' => []], 200),
        ]);

        $this->withSession($auth['session'])
            ->actingAs($auth['user'])
            ->get(route('admin.partners.index'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('api_id_token');
    }
}
