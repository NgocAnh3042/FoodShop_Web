<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_requires_authentication(): void
    {
        $this->get(route('account.profile'))
            ->assertRedirect(route('login'));
    }

    public function test_profile_page_displays_authenticated_user_information(): void
    {
        $user = User::factory()->create([
            'name' => 'Nguyễn Văn An',
            'email' => 'an@example.com',
            'phone' => '0901234567',
            'birth_date' => '2000-05-15',
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('account.profile'));

        $response->assertOk()
            ->assertSee('Nguyễn Văn An')
            ->assertSee('an@example.com')
            ->assertSee('0901234567')
            ->assertSee('15/05/2000')
            ->assertSee('0901 ••• 567');
    }

    public function test_profile_page_handles_missing_optional_fields(): void
    {
        $user = User::factory()->create([
            'phone' => null,
            'birth_date' => null,
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('account.profile'));

        $response->assertOk()
            ->assertSee('chưa có ngày sinh')
            ->assertSee('Chưa cập nhật');
    }
}
