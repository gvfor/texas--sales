<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function protectedRoutes(): array
    {
        return [
            'GET'  => [
                '/receipts',
                '/heads',
                '/flight-bookings',
                '/hotel-bookings',
                '/transportations',
                '/other-services',
                '/holiday-packages',
                '/vfs-appointments',
            ],
        ];
    }

    public function test_unauthenticated_get_requests_redirect_to_login()
    {
        foreach ($this->protectedRoutes()['GET'] as $uri) {
            $response = $this->get($uri);
            $response->assertRedirect('/login');
        }
    }

    public function test_authenticated_user_can_access_receipts_index()
    {
        $user = \App\Models\User::factory()->create();
        $response = $this->actingAs($user)->get('/receipts');
        $response->assertStatus(200);
    }

    public function test_authenticated_user_can_access_heads_index()
    {
        $user = \App\Models\User::factory()->create();
        $response = $this->actingAs($user)->get('/heads');
        $response->assertStatus(200);
    }
}
