<?php

namespace Tests\Feature;

use App\Auth\ApiUser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);
    }

    public function test_profile_page_requires_authentication(): void
    {
        $this->get(route('account.profile'))
            ->assertRedirect(route('login'));

        $this->patch(route('account.profile.update'), ['name' => 'Test'])
            ->assertRedirect(route('login'));
    }

    public function test_profile_page_displays_authenticated_user_information(): void
    {
        $user = $this->makeApiUser([
            'fullName' => 'Nguyễn Văn An',
            'email' => 'an@example.com',
            'phoneNumber' => '0901234567',
            'birth_date' => '2000-05-15',
        ]);

        $this->withSession([
            'api_id_token' => 'token-123',
            'api_user' => $user->toSessionArray(),
        ])
            ->actingAs($user)
            ->get(route('account.profile'))
            ->assertOk()
            ->assertSee('Nguyễn Văn An')
            ->assertSee('an@example.com')
            ->assertSee('0901234567')
            ->assertSee('15/05/2000')
            ->assertSee('0901 ••• 567');
    }

    public function test_profile_page_hides_birth_date_when_api_does_not_return_it(): void
    {
        $user = $this->makeApiUser([
            'phoneNumber' => null,
            'birth_date' => null,
        ]);

        $this->withSession([
            'api_id_token' => 'token-123',
            'api_user' => $user->toSessionArray(),
        ])
            ->actingAs($user)
            ->get(route('account.profile'))
            ->assertOk()
            ->assertDontSee('Ngày sinh')
            ->assertDontSee('chưa có ngày sinh')
            ->assertSee('Chưa cập nhật');
    }

    public function test_user_can_update_profile_via_api_and_refresh_session(): void
    {
        $user = $this->makeApiUser([
            'fullName' => 'Tên Cũ',
            'phoneNumber' => '0901111111',
        ]);

        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'data' => [
                    'id' => '1',
                    'uid' => 'uid-customer-1',
                    'fullName' => 'Nguyễn Văn Mới',
                    'email' => 'customer@example.com',
                    'phoneNumber' => '0909888777',
                    'avatarUrl' => 'https://res.cloudinary.com/demo/image/upload/avatar.png',
                    'role' => 'user',
                    'status' => 'ACTIVE',
                ],
            ], 200),
            'http://api.foodhub.test/api/*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withSession([
            'api_id_token' => 'token-123',
            'api_user' => $user->toSessionArray(),
        ])
            ->actingAs($user)
            ->patch(route('account.profile.update'), [
                'name' => 'Nguyễn Văn Mới',
                'phone' => '0909888777',
                'avatar_url' => 'https://res.cloudinary.com/demo/image/upload/avatar.png',
            ]);

        $response->assertRedirect(route('account.profile'))
            ->assertSessionHas('status', 'Đã cập nhật hồ sơ cá nhân thành công.');

        $sessionUser = session('api_user');
        $this->assertSame('Nguyễn Văn Mới', $sessionUser['name']);
        $this->assertSame('0909888777', $sessionUser['phone']);
        $this->assertSame('https://res.cloudinary.com/demo/image/upload/avatar.png', $sessionUser['avatar_url']);

        Http::assertSent(function (Request $request) {
            return $request->method() === 'PATCH'
                && $request->url() === 'http://api.foodhub.test/api/users/me'
                && $request->hasHeader('Authorization', 'Bearer token-123')
                && $request['name'] === 'Nguyễn Văn Mới'
                && $request['phone'] === '0909888777'
                && $request['avatarUrl'] === 'https://res.cloudinary.com/demo/image/upload/avatar.png';
        });

        // Header reflects the new name from refreshed api_user session
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Nguyễn Văn Mới');
    }

    public function test_profile_update_validates_name_and_vietnamese_phone_before_calling_api(): void
    {
        Http::fake();

        $user = $this->makeApiUser();

        $this->withSession([
            'api_id_token' => 'token-123',
            'api_user' => $user->toSessionArray(),
        ])
            ->actingAs($user)
            ->from(route('account.profile'))
            ->patch(route('account.profile.update'), [
                'name' => '',
                'phone' => '12345',
            ])
            ->assertRedirect(route('account.profile'))
            ->assertSessionHasErrors(['name', 'phone']);

        Http::assertNothingSent();
    }

    public function test_profile_update_displays_422_errors_from_api(): void
    {
        $user = $this->makeApiUser();

        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'message' => 'Dữ liệu hồ sơ không hợp lệ.',
                'errors' => [
                    'phoneNumber' => ['Số điện thoại đã được sử dụng.'],
                ],
            ], 422),
        ]);

        $this->withSession([
            'api_id_token' => 'token-123',
            'api_user' => $user->toSessionArray(),
        ])
            ->actingAs($user)
            ->from(route('account.profile'))
            ->patch(route('account.profile.update'), [
                'name' => 'Nguyễn Văn An',
                'phone' => '0901234567',
            ])
            ->assertRedirect(route('account.profile'))
            ->assertSessionHasErrors([
                'profile' => 'Dữ liệu hồ sơ không hợp lệ.',
                'phone' => 'Số điện thoại đã được sử dụng.',
            ]);
    }

    public function test_profile_update_logs_out_when_api_returns_401(): void
    {
        $user = $this->makeApiUser();

        Http::fake([
            'http://api.foodhub.test/api/users/me' => Http::response([
                'message' => 'Token hết hạn.',
            ], 401),
        ]);

        $response = $this->withSession([
            'api_id_token' => 'expired-token',
            'api_user' => $user->toSessionArray(),
        ])
            ->actingAs($user)
            ->from(route('account.profile'))
            ->patch(route('account.profile.update'), [
                'name' => 'Nguyễn Văn An',
                'phone' => '0901234567',
            ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('auth');

        $this->assertGuest();
        $this->assertNull(session('api_user'));
        $this->assertNull(session('api_id_token'));
    }

    private function makeApiUser(array $overrides = []): ApiUser
    {
        return ApiUser::fromApiProfile(array_merge([
            'id' => '1',
            'uid' => 'uid-customer-1',
            'fullName' => 'Nguyễn Văn An',
            'email' => 'customer@example.com',
            'phoneNumber' => '0901234567',
            'role' => 'user',
            'status' => 'ACTIVE',
            'isAvailable' => true,
        ], $overrides));
    }
}
