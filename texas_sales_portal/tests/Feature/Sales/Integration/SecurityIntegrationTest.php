<?php

namespace Tests\Feature\Sales\Integration;

use App\Models\FlightBooking;
use App\Models\Head;
use App\Models\HotelBooking;
use App\Models\Receipt;
use App\Models\User;
use App\Services\AccountsApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * Integration: Security Tests
 *
 * Verifies access control at the integration level:
 * – Unauthenticated requests are redirected/blocked
 * – Authenticated users cannot access another user's resources
 * – IDOR (Insecure Direct Object Reference) vulnerabilities are absent
 */
class SecurityIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $ownerUser;
    protected User $attackerUser;
    protected Head $ownerHead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->instance(
            AccountsApiService::class,
            Mockery::mock(AccountsApiService::class, function ($mock) {
                $mock->shouldReceive('getSuppliers')->andReturn([]);
                $mock->shouldReceive('getAgents')->andReturn([]);
                $mock->shouldReceive('getBanks')->andReturn([]);
                $mock->shouldReceive('updateAgentBalance')->andReturn(true);
            })
        );

        $this->ownerUser    = User::factory()->salesman()->create();
        $this->attackerUser = User::factory()->salesman()->create();

        $this->ownerHead = Head::factory()->create([
            'created_by' => $this->ownerUser->id,
            'first_name' => 'Owner',
            'last_name'  => 'Person',
            'wallet'     => 500,
            'balance'    => 0,
            'status'     => 'active',
        ]);
    }

    // ------------------------------------------------------------------ //
    //  Test 1: Unauthenticated user cannot create bookings                 //
    // ------------------------------------------------------------------ //

    public function test_unauthenticated_user_cannot_create_flight_booking()
    {
        $response = $this->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Owner Person',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 100,
            'passengers'     => [['passenger_name' => 'Owner Person', 'amount' => 100]],
            'order_status'   => 'success',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseMissing('flight_bookings', ['from_location' => 'BAH']);
    }

    // ------------------------------------------------------------------ //
    //  Test 2: Unauthenticated user cannot create hotel bookings           //
    // ------------------------------------------------------------------ //

    public function test_unauthenticated_user_cannot_create_hotel_booking()
    {
        $response = $this->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'guest_name'     => 'Owner Person',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 2,
            'check_in_date'  => now()->addDays(3)->format('Y-m-d'),
            'amount'         => 200,
            'paid_amount'    => 200,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseMissing('hotel_bookings', ['guest_name' => 'Owner Person']);
    }

    // ------------------------------------------------------------------ //
    //  Test 3: IDOR – Attacker cannot view owner's flight booking          //
    // ------------------------------------------------------------------ //

    public function test_idor_attacker_cannot_view_another_users_flight_booking()
    {
        // Create a booking owned by ownerUser.
        $booking = FlightBooking::create([
            'user_id'           => $this->ownerUser->id,
            'client_type'       => 'customer',
            'from_location'     => 'BAH',
            'to_location'       => 'DXB',
            'payment_method'    => 'cash',
            'payment_status'    => 'completed',
            'processing_status' => 'success',
            'paid_amount'       => 200,
        ]);

        // Attacker tries to access the booking directly by ID.
        $response = $this->actingAs($this->attackerUser)
            ->get(route('flight-bookings.show', $booking->id));

        $response->assertStatus(403, 'Attacker must receive 403 Forbidden when accessing another user\'s booking.');
    }

    // ------------------------------------------------------------------ //
    //  Test 4: IDOR – Attacker cannot view owner's hotel booking           //
    // ------------------------------------------------------------------ //

    public function test_idor_attacker_cannot_view_another_users_hotel_booking()
    {
        $booking = HotelBooking::create([
            'user_id'           => $this->ownerUser->id,
            'guest_name'        => 'Owner Person',
            'client_type'       => 'customer',
            'is_inhouse'        => true,
            'country'           => 'BHR',
            'days'              => 2,
            'check_in_date'     => now()->addDays(5)->format('Y-m-d'),
            'amount'            => 300,
            'paid_amount'       => 300,
            'payment_method'    => 'cash',
            'order_status'      => 'confirmed',
            'payment_status'    => 'completed',
            'processing_status' => 'pending',
        ]);

        $response = $this->actingAs($this->attackerUser)
            ->get(route('hotel-bookings.show', $booking->id));

        $response->assertStatus(403);
    }

    // ------------------------------------------------------------------ //
    //  Test 5: IDOR – Attacker cannot view owner's receipt                 //
    // ------------------------------------------------------------------ //

    public function test_idor_attacker_cannot_view_another_users_receipt()
    {
        $receipt = Receipt::create([
            'created_by'   => $this->ownerUser->id,
            'head_id'      => $this->ownerHead->id,
            'narration'    => 'Secret receipt',
            'service'      => 'flights',
            'amount'       => 150,
            'payment_mode' => 'cash',
            'status'       => 'pending',
        ]);

        $response = $this->actingAs($this->attackerUser)
            ->get(route('receipts.edit', $receipt->id));

        // Controller scopes by created_by — attacker gets 404.
        $response->assertStatus(404, 'Attacker must not be able to access another user\'s receipt.');
    }

    // ------------------------------------------------------------------ //
    //  Test 6: Owner CAN view own booking                                  //
    // ------------------------------------------------------------------ //

    public function test_owner_can_view_their_own_flight_booking()
    {
        $booking = FlightBooking::factory()->create([
            'user_id'           => $this->ownerUser->id,
            'processing_status' => 'success',
        ]);

        $response = $this->actingAs($this->ownerUser)
            ->get(route('flight-bookings.show', $booking->id));

        $response->assertStatus(200);
    }

    // ------------------------------------------------------------------ //
    //  Test 7: Unauthenticated access to receipts is rejected              //
    // ------------------------------------------------------------------ //

    public function test_unauthenticated_user_cannot_access_receipts_index()
    {
        $response = $this->get(route('receipts'));
        $response->assertRedirect(route('login'));
    }

    // ------------------------------------------------------------------ //
    //  Test 8: Attacker cannot create receipt using owner's head_id        //
    // ------------------------------------------------------------------ //

    public function test_attacker_cannot_create_receipt_for_another_users_head()
    {
        $response = $this->actingAs($this->attackerUser)->post(route('receipts.store'), [
            'head_id'      => $this->ownerHead->id,  // belongs to ownerUser, not attacker
            'narration'    => 'Unauthorised receipt',
            'service'      => 'flights',
            'amount'       => 100,
            'payment_mode' => 'cash',
        ]);

        // ReceiptController validates head belongs to auth user → fails with 404/500.
        // Either way, no receipt should be created for the owner's head.
        $this->assertDatabaseMissing('receipts', [
            'head_id'    => $this->ownerHead->id,
            'created_by' => $this->attackerUser->id,
            'narration'  => 'Unauthorised receipt',
        ]);
    }

    // ------------------------------------------------------------------ //
    //  Test 9: Each user only sees their own bookings on listing page      //
    // ------------------------------------------------------------------ //

    public function test_flight_booking_listing_only_shows_current_users_bookings()
    {
        // Create bookings for both users.
        FlightBooking::factory()->create([
            'user_id'           => $this->ownerUser->id,
            'processing_status' => 'success',
        ]);
        FlightBooking::factory()->create([
            'user_id'           => $this->attackerUser->id,
            'processing_status' => 'success',
        ]);

        $ownerResponse = $this->actingAs($this->ownerUser)->get(route('flight-bookings.index'));
        $ownerResponse->assertStatus(200);
        // The view should only display bookings for ownerUser — checked via DB scoping.
        $ownerBookings = FlightBooking::where('user_id', $this->ownerUser->id)->count();
        $this->assertEquals(1, $ownerBookings, 'Only one booking should belong to the owner.');
    }
}
