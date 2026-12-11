<?php

namespace Tests\Feature\Auth;

use App\Auth\ApiUser;
use App\Enums\UserRole;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('id="login-info"', false);

        $this->assertSame(60, config('services.shop_api.auth_timeout'));
    }

    public function test_users_can_authenticate_via_api_and_roles_are_mapped(): void
    {
        $roleCases = [
            ['user', UserRole::Customer, 'home'],
            ['restaurant', UserRole::Seller, 'seller.dashboard'],
            ['shipper', UserRole::Driver, 'driver.dashboard'],
            ['admin', UserRole::Admin, 'admin.dashboard'],
        ];

        $roleByToken = [];
        foreach ($roleCases as [$apiRole]) {
            $roleByToken['Bearer firebase-token-'.$apiRole] = $apiRole;
        }

        Http::fake(function (Request $request) use ($roleByToken) {
            $authHeader = $request->header('Authorization')[0] ?? '';
            $apiRole = $roleByToken[$authHeader] ?? 'user';

            return Http::response([
                'data' => [
                    'id' => '101',
                    'uid' => 'uid-'.$apiRole,
                    'fullName' => 'Test '.$apiRole,
                    'name' => 'Test '.$apiRole,
                    'email' => $apiRole.'@example.test',
                    'phoneNumber' => '0901234567',
                    'role' => $apiRole,
                    'status' => 'ACTIVE',
                    'isAvailable' => true,
                ],
            ], 200);
        });

        foreach ($roleCases as [$apiRole, $expectedRole, $expectedRoute]) {
            $response = $this->postJson('/login', [
                'id_token' => 'firebase-token-'.$apiRole,
                'provider' => 'password',
            ]);

            $response->assertOk()
                ->assertJson(['redirect' => route($expectedRoute)]);

            $this->assertAuthenticated();
            $user = auth()->user();
            $this->assertInstanceOf(ApiUser::class, $user);
            $this->assertSame($expectedRole, $user->role);
            $this->assertSame('firebase-token-'.$apiRole, session('api_id_token'));

            // Kiểm tra phiên kế tiếp đọc user từ session mà không gọi lại DB
            $this->get(route('account.profile'))
                ->assertOk()
                ->assertSee('Test '.$apiRole);

            $this->post('/logout')->assertRedirect('/');
            $this->assertGuest();
        }
    }

    public function test_users_can_not_authenticate_with_invalid_firebase_token(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'error' => 'Firebase ID token không hợp lệ',
            ], 401),
        ]);

        $response = $this->postJson('/login', [
            'id_token' => 'bad-token',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'Firebase ID token không hợp lệ']);
        $this->assertGuest();
    }

    public function test_inactive_users_can_not_authenticate(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'error' => 'Tài khoản không hoạt động',
            ], 403),
        ]);

        $response = $this->postJson('/login', [
            'id_token' => 'valid-token',
        ]);

        $response->assertStatus(403)
            ->assertJson(['message' => 'Tài khoản không hoạt động']);
        $this->assertGuest();
    }

    public function test_password_login_without_existing_profile_returns_403(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'error' => 'Không tìm thấy hồ sơ tài khoản',
            ], 404),
        ]);

        $response = $this->postJson('/login', [
            'id_token' => 'valid-token',
            'provider' => 'password',
        ]);

        $response->assertStatus(403);
        $this->assertGuest();
    }

    public function test_first_time_google_sign_in_creates_customer_profile_via_api(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::sequence()
                ->push(['error' => 'Không tìm thấy hồ sơ tài khoản'], 404)
                ->push([
                    'data' => [
                        'id' => '202',
                        'uid' => 'uid-google-1',
                        'fullName' => 'Google Customer',
                        'email' => 'google-user@example.com',
                        'role' => 'user',
                        'status' => 'ACTIVE',
                        'isAvailable' => true,
                    ],
                ], 200),
        ]);

        $response = $this->postJson('/login', [
            'id_token' => 'valid-google-token',
            'provider' => 'google',
            'name' => 'Google Customer',
        ]);

        $response->assertOk()
            ->assertJson(['redirect' => route('home')]);

        $this->assertAuthenticated();
        $this->assertSame('uid-google-1', auth()->user()->firebase_uid);

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'http://api.foodhub.test/api/users/me'
            && $r['role'] === 'user'
            && $r['fullName'] === 'Google Customer');
    }

    public function test_login_retries_get_users_me_once_on_connection_exception(): void
    {
        $attempts = 0;

        Http::fake(function (Request $request) use (&$attempts) {
            $attempts++;
            if ($attempts === 1) {
                throw new ConnectionException('Cold start timeout');
            }

            return Http::response([
                'data' => [
                    'id' => '105',
                    'uid' => 'uid-retry-login',
                    'fullName' => 'Retry User',
                    'email' => 'retry@example.test',
                    'role' => 'user',
                    'status' => 'ACTIVE',
                    'isAvailable' => true,
                ],
            ], 200);
        });

        $response = $this->postJson('/login', [
            'id_token' => 'firebase-retry-token',
            'provider' => 'password',
        ]);

        $response->assertOk()->assertJson(['redirect' => route('home')]);
        $this->assertAuthenticated();
        $this->assertSame(2, $attempts);
    }

    public function test_login_returns_503_when_get_users_me_fails_twice(): void
    {
        $attempts = 0;

        Http::fake(function () use (&$attempts): void {
            $attempts++;
            throw new ConnectionException('Connection timed out');
        });

        $response = $this->postJson('/login', [
            'id_token' => 'firebase-token',
            'provider' => 'password',
        ]);

        $response->assertStatus(503)
            ->assertJson(['message' => 'Không thể kết nối máy chủ API. Vui lòng thử lại sau.']);
        $this->assertGuest();
        $this->assertSame(2, $attempts);
    }

    public function test_google_first_time_login_does_not_retry_post_on_connection_exception(): void
    {
        $attempts = 0;

        Http::fake(function (Request $request) use (&$attempts) {
            $attempts++;
            if ($request->method() === 'GET') {
                return Http::response(['error' => 'Không tìm thấy hồ sơ tài khoản'], 404);
            }

            throw new ConnectionException('POST timed out');
        });

        $response = $this->postJson('/login', [
            'id_token' => 'valid-google-token',
            'provider' => 'google',
            'name' => 'Google Customer',
        ]);

        $response->assertStatus(503);
        $this->assertGuest();
        $this->assertSame(2, $attempts);
    }

    public function test_users_can_logout_and_clear_api_session(): void
    {
        $user = ApiUser::fromApiProfile([
            'id' => '1',
            'uid' => 'uid-logout',
            'fullName' => 'Logout User',
            'role' => 'user',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);

        $response = $this->withSession([
            'api_user' => $user->toSessionArray(),
            'api_id_token' => 'token-before-logout',
        ])->actingAs($user)->post('/logout');

        $this->assertGuest();
        $this->assertNull(session('api_id_token'));
        $this->assertNull(session('api_user'));
        $response->assertRedirect('/');
    }
}
