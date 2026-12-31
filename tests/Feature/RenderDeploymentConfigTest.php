<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;

class RenderDeploymentConfigTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $this->get('/up')->assertOk();
        $this->get('/healthz')
            ->assertOk()
            ->assertJson(['status' => 'ok']);
    }

    public function test_login_page_exposes_runtime_firebase_config_meta(): void
    {
        config()->set('services.firebase', [
            'api_key' => 'test-public-api-key',
            'auth_domain' => 'example-app.firebaseapp.com',
            'project_id' => 'example-app',
            'app_id' => '1:123:web:abc',
        ]);

        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('<meta name="firebase-config"', false);
        $response->assertSee('example-app.firebaseapp.com');
        $response->assertSee('example-app');
    }

    public function test_forwarded_https_proxy_headers_are_trusted(): void
    {
        $response = $this
            ->withHeaders([
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'foodshop-web.onrender.com',
                'X-Forwarded-Port' => '443',
            ])
            ->get('/login');

        $response->assertOk();

        /** @var Request $request */
        $request = app('request');
        $this->assertTrue($request->isSecure());
    }
}
