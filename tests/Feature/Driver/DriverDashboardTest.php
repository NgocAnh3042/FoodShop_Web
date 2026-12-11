<?php

namespace Tests\Feature\Driver;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\FoodHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_driver_dashboard(): void
    {
        $this->get(route('driver.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_non_driver_user_receives_403_on_driver_dashboard(): void
    {
        $customer = User::factory()->create([
            'role' => UserRole::Customer,
        ]);

        $this->actingAs($customer)
            ->get(route('driver.dashboard'))
            ->assertForbidden();
    }

    public function test_driver_without_profile_can_view_driver_dashboard(): void
    {
        $driverUser = User::factory()->create([
            'name' => 'Tài xế Mới',
            'role' => UserRole::Driver,
        ]);

        $this->actingAs($driverUser)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('Tài xế Mới')
            ->assertSee('Chưa có hồ sơ tài xế được kích hoạt.');
    }

    public function test_driver_with_profile_and_delivery_can_view_driver_dashboard(): void
    {
        $this->seed(FoodHubSeeder::class);

        $driverUser = User::where('email', 'driver@foodhub.test')->firstOrFail();

        $this->actingAs($driverUser)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSee('59P1-882.34')
            ->assertSee('#FH-90145');
    }
}
