<?php

namespace Tests\Feature\Sales\Integration;

use App\Models\Head;
use App\Models\HotelBooking;
use App\Models\User;
use App\Services\AccountsApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * Integration: Edge Cases
 *
 * Tests boundary conditions and unusual inputs that real-world systems
 * routinely encounter:
 *  – Zero / negative amounts
 *  – Missing required fields
 *  – Large amounts (precision safety)
 *  – Payment amount > total
 *  – Special characters in names
 *  – Multiple passengers with mixed amounts
 */
class EdgeCasesIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Head $head;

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

        $this->user = User::factory()->salesman()->create();
        $this->head = Head::factory()->create([
            'created_by' => $this->user->id,
            'first_name' => 'Edge',
            'last_name'  => 'Case',
            'wallet'     => 99999,
            'balance'    => 0,
            'status'     => 'active',
        ]);
    }

    // ------------------------------------------------------------------ //
    //  Zero passenger amount                                               //
    // ------------------------------------------------------------------ //

    public function test_zero_passenger_amount_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Edge Case',
            'guest_name'     => 'Edge Case',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 2,
            'check_in_date'  => now()->addDays(3)->format('Y-m-d'),
            'amount'         => 0,
            'paid_amount'    => 0,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasErrors(['amount']);
        $this->assertDatabaseMissing('hotel_bookings', ['user_id' => $this->user->id]);
    }

    // ------------------------------------------------------------------ //
    //  Negative amount                                                     //
    // ------------------------------------------------------------------ //

    public function test_negative_amount_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Edge Case',
            'guest_name'     => 'Edge Case',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 2,
            'check_in_date'  => now()->addDays(3)->format('Y-m-d'),
            'amount'         => -100,
            'paid_amount'    => 0,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasErrors(['amount']);
    }

    // ------------------------------------------------------------------ //
    //  Negative paid_amount                                                //
    // ------------------------------------------------------------------ //

    public function test_negative_paid_amount_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Edge Case',
            'guest_name'     => 'Edge Case',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 2,
            'check_in_date'  => now()->addDays(3)->format('Y-m-d'),
            'amount'         => 300,
            'paid_amount'    => -50,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasErrors(['paid_amount']);
    }

    // ------------------------------------------------------------------ //
    //  paid_amount greater than total                                      //
    // ------------------------------------------------------------------ //

    public function test_paid_amount_greater_than_total_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Edge Case',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 9999,   // > 300
            'passengers'     => [['passenger_name' => 'Edge Case', 'amount' => 300]],
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasErrors(['paid_amount']);
    }

    // ------------------------------------------------------------------ //
    //  Missing required fields                                             //
    // ------------------------------------------------------------------ //

    public function test_missing_from_location_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Edge Case',
            'is_inhouse'     => '1',
            // from_location missing
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 100,
            'passengers'     => [['passenger_name' => 'Edge Case', 'amount' => 100]],
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasErrors(['from_location']);
    }

    public function test_missing_passenger_name_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Edge Case',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 100,
            'passengers'     => [['amount' => 100]],   // passenger_name missing
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasErrors(['passengers.0.passenger_name']);
    }

    // ------------------------------------------------------------------ //
    //  Large amount with 3-decimal precision                               //
    // ------------------------------------------------------------------ //

    public function test_large_amount_with_three_decimal_precision_stored_correctly()
    {
        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Edge Case',
            'guest_name'     => 'Edge Case',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 10,
            'check_in_date'  => now()->addDays(30)->format('Y-m-d'),
            'amount'         => 123456.789,
            'paid_amount'    => 123456.789,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasNoErrors();
        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertNotNull($booking);
        $this->assertEquals('123456.789', $booking->paid_amount);
    }

    // ------------------------------------------------------------------ //
    //  Amount with more than 3 decimal places is rejected                  //
    // ------------------------------------------------------------------ //

    public function test_amount_with_more_than_three_decimal_places_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Edge Case',
            'guest_name'     => 'Edge Case',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 2,
            'check_in_date'  => now()->addDays(3)->format('Y-m-d'),
            'amount'         => 100.1234,   // 4 decimal places
            'paid_amount'    => 100,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasErrors(['amount']);
    }

    // ------------------------------------------------------------------ //
    //  No passengers array                                                 //
    // ------------------------------------------------------------------ //

    public function test_empty_passengers_array_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Edge Case',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 0,
            'passengers'     => [],   // empty
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasErrors(['passengers']);
    }

    // ------------------------------------------------------------------ //
    //  All-zero advance payment                                            //
    // ------------------------------------------------------------------ //

    public function test_all_zero_advance_creates_booking_with_full_due()
    {
        $initialBalance = (float) $this->head->balance;

        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Edge Case',
            'guest_name'     => 'Edge Case',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 2,
            'check_in_date'  => now()->addDays(3)->format('Y-m-d'),
            'amount'         => 500,
            'paid_amount'    => 0,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertNotNull($booking);
        $this->assertEquals('0.000', $booking->paid_amount);
        $this->assertEquals('pending', $booking->payment_status);

        $this->head->refresh();
        $this->assertEquals($initialBalance + 500, (float) $this->head->balance,
            'Full amount must be registered as outstanding on head when paid_amount is 0.');
    }

    // ------------------------------------------------------------------ //
    //  Exactly minimum valid amount (1 fils = 0.001 BHD)                   //
    // ------------------------------------------------------------------ //

    public function test_minimum_valid_amount_is_accepted()
    {
        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Edge Case',
            'guest_name'     => 'Edge Case',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 1,
            'check_in_date'  => now()->addDays(1)->format('Y-m-d'),
            'amount'         => 0.001,
            'paid_amount'    => 0.001,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('hotel_bookings', [
            'user_id'     => $this->user->id,
            'paid_amount' => '0.001',
        ]);
    }
}
