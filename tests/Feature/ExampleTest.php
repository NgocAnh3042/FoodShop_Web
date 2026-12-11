<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Kiểm tra trang chủ trả về HTTP 200 khi API catalog hoạt động.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        Cache::flush();
        config(['services.shop_api.base_url' => 'http://api.foodhub.test/api']);

        Http::fake([
            'http://api.foodhub.test/api/stores*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/dishes*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/categories*' => Http::response(['data' => []], 200),
            'http://api.foodhub.test/api/promotions*' => Http::response(['data' => []], 200),
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
