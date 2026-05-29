<?php

namespace Tests\Feature\Api;

use App\Models\FlightBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function apiKey(): string
    {
        return config('app.ops_api_key', 'test-api-key');
    }

    protected function setUp(): void
    {
        parent::setUp();
        // The Middleware checks config('services.ops_portal.secret_key')
        config(['services.ops_portal.secret_key' => 'test-api-key']);
    }

    public function test_request_without_api_key_is_refused()
    {
        $response = $this->getJson('/api/flight-bookings');
        $response->assertStatus(401);
    }

    public function test_request_with_wrong_api_key_is_refused()
    {
        $response = $this->getJson('/api/flight-bookings', [
            'X-OPS-KEY' => 'wrong-key',
        ]);
        $response->assertStatus(401);
    }

    public function test_request_with_correct_api_key_is_accepted()
    {
        $response = $this->getJson('/api/flight-bookings', [
            'X-OPS-KEY' => 'test-api-key',
        ]);
        $response->assertStatus(200);
    }
}
