<?php

namespace Tests\Feature\Auth;

use App\Auth\ApiUser;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SessionRefreshTokenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    public function test_guest_cannot_refresh_session_token(): void
    {
        $this->postJson(route('session.refresh-token'), [
            'id_token' => 'some-token',
        ])->assertStatus(401);
    }

    public function test_authenticated_user_can_refresh_token_and_update_session(): void
    {
        $user = ApiUser::fromApiProfile([
            'id' => '15',
            'uid' => 'uid-refresh-1',
            'fullName' => 'Old Name',
            'role' => 'user',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);

        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'data' => [
                    'id' => '15',
                    'uid' => 'uid-refresh-1',
                    'fullName' => 'Updated Name',
                    'role' => 'user',
                    'status' => 'ACTIVE',
                    'isAvailable' => true,
                ],
            ], 200),
        ]);

        $response = $this->withSession([
            'api_user' => $user->toSessionArray(),
            'api_id_token' => 'old-token',
        ])->actingAs($user)->postJson(route('session.refresh-token'), [
            'id_token' => 'new-refreshed-token',
        ]);

        $response->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('new-refreshed-token', session('api_id_token'));
        $this->assertSame('Updated Name', session('api_user.name'));
        $this->assertSame('Updated Name', auth()->user()->name);
    }

    public function test_refresh_rejects_token_belonging_to_different_firebase_uid(): void
    {
        $user = ApiUser::fromApiProfile([
            'id' => '15',
            'uid' => 'uid-owner',
            'fullName' => 'Owner',
            'role' => 'user',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);

        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'data' => [
                    'id' => '99',
                    'uid' => 'uid-other-person',
                    'fullName' => 'Other',
                    'role' => 'user',
                    'status' => 'ACTIVE',
                    'isAvailable' => true,
                ],
            ], 200),
        ]);

        $response = $this->withSession([
            'api_user' => $user->toSessionArray(),
            'api_id_token' => 'owner-token',
        ])->actingAs($user)->postJson(route('session.refresh-token'), [
            'id_token' => 'other-token',
        ]);

        $response->assertStatus(403);
        $this->assertSame('owner-token', session('api_id_token'));
    }

    public function test_refresh_returns_401_when_backend_rejects_token(): void
    {
        $user = ApiUser::fromApiProfile([
            'id' => '15',
            'uid' => 'uid-refresh-1',
            'fullName' => 'Owner',
            'role' => 'user',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);

        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'error' => 'Firebase ID token không hợp lệ',
            ], 401),
        ]);

        $response = $this->withSession([
            'api_user' => $user->toSessionArray(),
            'api_id_token' => 'old-token',
        ])->actingAs($user)->postJson(route('session.refresh-token'), [
            'id_token' => 'expired-token',
        ]);

        $response->assertStatus(401);
        $this->assertSame('old-token', session('api_id_token'));
    }

    public function test_refresh_retries_get_users_me_once_on_connection_exception(): void
    {
        $user = ApiUser::fromApiProfile([
            'id' => '15',
            'uid' => 'uid-refresh-1',
            'fullName' => 'Old Name',
            'role' => 'user',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ]);

        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;
            if ($attempts === 1) {
                throw new ConnectionException('Cold start timeout');
            }

            return Http::response([
                'data' => [
                    'id' => '15',
                    'uid' => 'uid-refresh-1',
                    'fullName' => 'Updated After Retry',
                    'role' => 'user',
                    'status' => 'ACTIVE',
                    'isAvailable' => true,
                ],
            ], 200);
        });

        $response = $this->withSession([
            'api_user' => $user->toSessionArray(),
            'api_id_token' => 'old-token',
        ])->actingAs($user)->postJson(route('session.refresh-token'), [
            'id_token' => 'new-refreshed-token',
        ]);

        $response->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('new-refreshed-token', session('api_id_token'));
        $this->assertSame('Updated After Retry', session('api_user.name'));
        $this->assertSame(2, $attempts);
    }
}
