<?php

namespace Tests\Feature\Api;

use App\Models\FlightBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FlightBookingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function apiHeaders(): array
    {
        return ['X-OPS-KEY' => 'test-api-key'];
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.ops_portal.secret_key' => 'test-api-key']);
        Notification::fake();
    }

    public function test_index_returns_paginated_list()
    {
        FlightBooking::factory()->count(3)->create();

        $response = $this->getJson('/api/flight-bookings', $this->apiHeaders());
        $response->assertStatus(200)
                 ->assertJsonPath('status', 'success')
                 ->assertJsonStructure(['status', 'data' => ['data']]);
    }

    public function test_show_returns_single_booking()
    {
        $booking = FlightBooking::factory()->create();

        $response = $this->getJson("/api/flight-bookings/{$booking->id}", $this->apiHeaders());
        $response->assertStatus(200)
                 ->assertJsonPath('status', 'success')
                 ->assertJsonPath('data.id', $booking->id);
    }

    public function test_show_includes_total_amount()
    {
        $booking = FlightBooking::factory()->create();
        \App\Models\FlightPassenger::create([
            'flight_booking_id' => $booking->id,
            'passenger_name'    => 'John Doe',
            'amount'            => 150.000,
            'supplier_cost'     => 100.000,
            'is_inhouse'        => false,
        ]);
        \App\Models\FlightPassenger::create([
            'flight_booking_id' => $booking->id,
            'passenger_name'    => 'Jane Doe',
            'amount'            => 50.500,
            'supplier_cost'     => 30.000,
            'is_inhouse'        => false,
        ]);

        $response = $this->getJson("/api/flight-bookings/{$booking->id}", $this->apiHeaders());
        
        $response->assertStatus(200)
                 ->assertJsonPath('data.total_amount', 200.5);
    }

    public function test_show_returns_404_for_missing_booking()
    {
        $response = $this->getJson('/api/flight-bookings/99999', $this->apiHeaders());
        $response->assertStatus(404);
    }

    public function test_update_processing_status_with_invalid_status_returns_422()
    {
        $booking = FlightBooking::factory()->create();

        $response = $this->postJson(
            "/api/flight-bookings/{$booking->id}/processing-status",
            ['status' => 'invalid_status'],
            $this->apiHeaders()
        );
        $response->assertStatus(422);
    }

    public function test_update_processing_status_with_valid_status_returns_200()
    {
        $user    = User::factory()->create();
        $booking = FlightBooking::factory()->create([
            'user_id'           => $user->id,
            'processing_status' => 'pending',
        ]);

        $response = $this->postJson(
            "/api/flight-bookings/{$booking->id}/processing-status",
            ['status' => 'success'],
            $this->apiHeaders()
        );

        $response->assertStatus(200)
                 ->assertJsonPath('status', 'success');

        $this->assertEquals('success', $booking->fresh()->processing_status);
    }

    public function test_update_processing_status_sends_notification()
    {
        $user    = User::factory()->create();
        $booking = FlightBooking::factory()->create(['user_id' => $user->id]);

        $this->postJson(
            "/api/flight-bookings/{$booking->id}/processing-status",
            ['status' => 'success'],
            $this->apiHeaders()
        );

        Notification::assertSentTo($user, \App\Notifications\ServiceStatusUpdated::class);
    }

    public function test_get_pending_returns_only_pending_bookings()
    {
        FlightBooking::factory()->create(['processing_status' => 'pending']);
        FlightBooking::factory()->create(['processing_status' => 'success']);

        $response = $this->getJson('/api/flight-bookings/pending', $this->apiHeaders());
        $response->assertStatus(200);
        $items = $response->json('data.data');
        $this->assertCount(1, $items);
        $this->assertEquals('pending', $items[0]['processing_status']);
    }
}
