<?php

namespace Tests\Feature;

use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UserSeeder::class);
    }

    public function test_protected_endpoints_reject_unauthenticated_requests(): void
    {
        $this->getJson('/api/v1/hotels')->assertUnauthorized();
        $this->getJson('/api/v1/catalogs')->assertUnauthorized();
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        // Incluso sin header Accept: application/json debe responder 401 JSON y nunca 500
        $this->get('/api/v1/hotels')->assertUnauthorized();
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'gerente@decameron.com',
            'password' => 'clave-incorrecta',
        ])->assertUnauthorized();
    }

    public function test_full_bearer_token_lifecycle_login_me_access_and_logout(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'gerente@decameron.com',
            'password' => 'Decameron2026*',
        ]);

        $login
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', 'gerente@decameron.com');

        $token = (string) $login->json('token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'gerente@decameron.com');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        // Limpiar caché de guard en el mismo proceso de prueba y confirmar token revocado
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }
}
