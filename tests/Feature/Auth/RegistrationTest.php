<?php

namespace Tests\Feature\Auth;

use App\Auth\ApiUser;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertStatus(200)
            ->assertSee('id="register-info"', false);
    }

    public function test_new_users_can_register_via_api_and_store_session(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'data' => [
                    'id' => '301',
                    'uid' => 'uid-reg-1',
                    'fullName' => 'Test User',
                    'email' => 'test@example.com',
                    'phoneNumber' => '0901234567',
                    'role' => 'user',
                    'status' => 'ACTIVE',
                    'isAvailable' => true,
                ],
            ], 200),
        ]);

        $response = $this->postJson('/register', [
            'id_token' => 'valid-reg-token',
            'name' => 'Test User',
            'phone' => '0901234567',
        ]);

        $response->assertOk()
            ->assertJson(['redirect' => route('home')]);

        $this->assertAuthenticated();
        $this->assertInstanceOf(ApiUser::class, auth()->user());
        $this->assertSame('uid-reg-1', auth()->user()->firebase_uid);
        $this->assertSame('valid-reg-token', session('api_id_token'));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'http://api.foodhub.test/api/users/me'
            && $r->hasHeader('Authorization', 'Bearer valid-reg-token')
            && $r['fullName'] === 'Test User'
            && $r['phoneNumber'] === '0901234567'
            && $r['role'] === 'user');
    }

    public function test_registration_rejects_invalid_firebase_token(): void
    {
        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'error' => 'Firebase ID token không hợp lệ',
            ], 401),
        ]);

        $response = $this->postJson('/register', [
            'id_token' => 'bad-token',
            'name' => 'Test User',
            'phone' => '0901234567',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'Firebase ID token không hợp lệ']);
        $this->assertGuest();
    }

    public function test_registration_does_not_retry_post_on_connection_exception(): void
    {
        $attempts = 0;

        Http::fake(function () use (&$attempts): void {
            $attempts++;
            throw new ConnectionException('Connection timed out');
        });

        $response = $this->postJson('/register', [
            'id_token' => 'valid-reg-token',
            'name' => 'Test User',
            'phone' => '0901234567',
        ]);

        $response->assertStatus(503)
            ->assertJson(['message' => 'Không thể kết nối máy chủ API. Vui lòng thử lại sau.']);
        $this->assertGuest();
        $this->assertSame(1, $attempts);
    }
}
