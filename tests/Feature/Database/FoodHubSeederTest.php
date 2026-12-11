<?php

namespace Tests\Feature\Database;

use App\Models\Delivery;
use App\Models\Dish;
use App\Models\Driver;
use App\Models\MenuCategory;
use App\Models\Merchant;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\FoodHubSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoodHubSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_food_hub_seeder_runs_idempotently_and_models_load_relations(): void
    {
        $this->seed(FoodHubSeeder::class);
        $this->seed(FoodHubSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertSame(1, Merchant::count());
        $this->assertSame(1, Store::count());
        $this->assertSame(5, MenuCategory::count());
        $this->assertSame(8, Dish::count());
        $this->assertSame(1, OptionGroup::count());
        $this->assertSame(3, Option::count());
        $this->assertSame(1, Driver::count());
        $this->assertSame(2, Order::count());
        $this->assertSame(4, OrderItem::count());
        $this->assertSame(2, Payment::count());
        $this->assertSame(2, Delivery::count());

        $merchant = Merchant::active()->firstOrFail();
        $this->assertCount(1, $merchant->stores);

        $store = Store::active()->firstOrFail();
        $this->assertCount(5, $store->categories);
        $this->assertCount(8, $store->dishes);

        $this->assertSame(7, Dish::available()->count());

        $specialDish = Dish::where('name', 'Bún Bò Huế Đặc Biệt Cố Đô')->firstOrFail();
        $this->assertCount(1, $specialDish->optionGroups);

        $driver = Driver::firstOrFail();
        $this->assertSame('driver@foodhub.test', $driver->user->email);
        $this->assertSame('admin@foodhub.test', $driver->approvedBy->email);

        $this->assertSame(1, Order::inProgress()->count());
        $inProgressOrder = Order::inProgress()->firstOrFail();
        $this->assertSame('FH-90145', $inProgressOrder->code);
        $this->assertCount(3, $inProgressOrder->items);
        $this->assertCount(1, $inProgressOrder->payments);
        $this->assertSame('driver@foodhub.test', $inProgressOrder->currentDelivery->driver->user->email);
    }
}
