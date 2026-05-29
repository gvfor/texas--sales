<?php

namespace Tests\Feature\Sales\Integration;

use App\Models\FlightBooking;
use App\Models\Head;
use App\Models\HotelBooking;
use App\Models\User;
use App\Services\AccountsApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * Integration: Booking Status Workflow
 *
 * Validates that status transitions across modules behave predictably and
 * that the service layer enforces the correct state machine rules.
 */
class BookingStatusWorkflowTest extends TestCase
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
            'first_name' => 'Alice',
            'last_name'  => 'Smith',
            'status'     => 'active',
            'balance'    => 0,
            'wallet'     => 0,
        ]);
    }

    // ------------------------------------------------------------------ //
    //  Flight booking: payment_status transitions                          //
    // ------------------------------------------------------------------ //

    public function test_flight_booking_payment_status_is_pending_on_zero_payment()
    {
        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Alice Smith',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'LHR',
            'payment_method' => 'cash',
            'paid_amount'    => 0,
            'passengers'     => [
                ['passenger_name' => 'Alice Smith', 'amount' => 500],
            ],
            'order_status'   => 'success',
        ]);

        $booking = FlightBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertEquals('pending', $booking->payment_status);
        $this->assertEquals('success', $booking->processing_status, 'processing_status should immediately be success after creation.');
    }

    public function test_flight_booking_payment_status_is_completed_on_full_payment()
    {
        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Alice Smith',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'LHR',
            'payment_method' => 'cash',
            'paid_amount'    => 500,
            'passengers'     => [
                ['passenger_name' => 'Alice Smith', 'amount' => 500],
            ],
            'order_status'   => 'success',
        ]);

        $booking = FlightBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertEquals('completed', $booking->payment_status);
    }

    // ------------------------------------------------------------------ //
    //  Hotel booking: processing_status lifecycle                          //
    // ------------------------------------------------------------------ //

    public function test_hotel_booking_processing_status_starts_as_pending()
    {
        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Alice Smith',
            'guest_name'     => 'Alice Smith',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 2,
            'check_in_date'  => now()->addDays(10)->format('Y-m-d'),
            'amount'         => 300,
            'paid_amount'    => 300,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertNotNull($booking);
        $this->assertEquals('pending', $booking->processing_status, 'Hotel bookings start with processing_status = pending.');
        $this->assertEquals('completed', $booking->payment_status, 'Full payment → payment_status = completed.');
    }

    // ------------------------------------------------------------------ //
    //  Credit booking: payment_status stays pending regardless of amount   //
    // ------------------------------------------------------------------ //

    public function test_credit_flight_booking_payment_status_is_always_pending()
    {
        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Alice Smith',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'RUH',
            'payment_method' => 'credit',
            'paid_amount'    => 0,
            'passengers'     => [
                ['passenger_name' => 'Alice Smith', 'amount' => 300],
            ],
            'order_status'   => 'success',
        ]);

        $booking = FlightBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertEquals('pending', $booking->payment_status, 'Credit payment method must always result in pending status.');
    }

    // ------------------------------------------------------------------ //
    //  Data integrity: booking amounts match passenger sums               //
    // ------------------------------------------------------------------ //

    public function test_flight_booking_total_equals_sum_of_passenger_amounts()
    {
        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Alice Smith',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'KWI',
            'payment_method' => 'cash',
            'paid_amount'    => 350,
            'passengers'     => [
                ['passenger_name' => 'Alice Smith', 'amount' => 200],
                ['passenger_name' => 'Bob Smith',   'amount' => 150],
            ],
            'order_status'   => 'success',
        ]);

        $booking = FlightBooking::with('passengers')->where('user_id', $this->user->id)->latest()->first();
        $passengerTotal = $booking->passengers->sum('amount');

        $this->assertEquals(350, $passengerTotal, 'Sum of passenger amounts must equal 350.');
        $this->assertEquals('350.000', $booking->paid_amount);
        $this->assertEquals('completed', $booking->payment_status);
    }

    // ------------------------------------------------------------------ //
    //  Advance hotel: head balance reflects due amount                     //
    // ------------------------------------------------------------------ //

    public function test_advance_hotel_booking_increments_head_balance_by_due_amount()
    {
        $initialBalance = (float) $this->head->balance;

        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Alice Smith',
            'guest_name'     => 'Alice Smith',
            'is_inhouse'     => '1',
            'country'        => 'UAE',
            'days'           => 5,
            'check_in_date'  => now()->addDays(7)->format('Y-m-d'),
            'amount'         => 600,
            'paid_amount'    => 150,   // partial payment, due = 450
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $this->head->refresh();
        $dueAmount = 600 - 150;
        $this->assertEquals($initialBalance + $dueAmount, (float) $this->head->balance,
            'Head balance must increase by the outstanding due amount.');
    }

    // ------------------------------------------------------------------ //
    //  Multiple bookings: sequential status changes do not cross-contaminate
    // ------------------------------------------------------------------ //

    public function test_status_changes_are_isolated_per_booking()
    {
        // Create two bookings with different payment amounts.
        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Alice Smith',
            'is_inhouse'     => '1',
            'from_location'  => 'A', 'to_location' => 'B',
            'payment_method' => 'cash',
            'paid_amount'    => 200,
            'passengers'     => [['passenger_name' => 'Alice Smith', 'amount' => 200]],
            'order_status'   => 'success',
        ]);

        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Alice Smith',
            'is_inhouse'     => '1',
            'from_location'  => 'C', 'to_location' => 'D',
            'payment_method' => 'cash',
            'paid_amount'    => 0,
            'passengers'     => [['passenger_name' => 'Alice Smith', 'amount' => 200]],
            'order_status'   => 'success',
        ]);

        $bookings = FlightBooking::where('user_id', $this->user->id)->get();
        $this->assertCount(2, $bookings);

        $completed = $bookings->where('payment_status', 'completed');
        $pending   = $bookings->where('payment_status', 'pending');

        $this->assertCount(1, $completed, 'Exactly one booking should be completed.');
        $this->assertCount(1, $pending,   'Exactly one booking should be pending.');
    }
}
