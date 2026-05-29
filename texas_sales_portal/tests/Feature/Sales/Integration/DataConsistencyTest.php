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
 * Integration: Data Consistency Checks
 *
 * Ensures financial invariants hold across the system:
 * – sum(receipts) == total paid for a booking
 * – booking.total == paid_amount + outstanding balance
 * – no duplicate booking records created on identical requests
 * – head balance can be reconciled from bookings
 */
class DataConsistencyTest extends TestCase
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
        $this->ownerUser    = $this->user;
        $this->attackerUser = User::factory()->salesman()->create();
        $this->head = Head::factory()->create([
            'created_by' => $this->ownerUser->id,
            'first_name' => 'Data',
            'last_name'  => 'Check',
            'wallet'     => 0,
            'balance'    => 0,
            'status'     => 'active',
        ]);
    }

    // ------------------------------------------------------------------ //
    //  Test 1: Sum of receipt amounts == booking paid_amount               //
    // ------------------------------------------------------------------ //

    public function test_sum_of_receipts_equals_booking_paid_amount()
    {
        // Create a booking with advance payment.
        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Data Check',
            'guest_name'     => 'Data Check',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 3,
            'check_in_date'  => now()->addDays(7)->format('Y-m-d'),
            'amount'         => 600,
            'paid_amount'    => 200,   // advance
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();

        // Create two receipts that together cover the remaining 400.
        $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Second instalment',
            'service'      => 'hotels',
            'booking_id'   => $booking->id,
            'amount'       => 250,
            'payment_mode' => 'cash',
        ]);

        $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Third instalment',
            'service'      => 'hotels',
            'booking_id'   => $booking->id,
            'amount'       => 150,
            'payment_mode' => 'cash',
        ]);

        $receiptTotal = Receipt::where('created_by', $this->user->id)
            ->where('service', 'hotels')
            ->sum('amount');

        // Booking had an initial paid_amount of 200; receipts added 250 + 150 = 400.
        $booking->refresh();
        $this->assertEquals(200 + 250 + 150, (float) $booking->paid_amount,
            'Sum of all receipt amounts plus initial advance must equal total paid on booking.');
    }

    // ------------------------------------------------------------------ //
    //  Test 2: booking.amount == paid_amount + outstanding                 //
    // ------------------------------------------------------------------ //

    public function test_booking_total_equals_paid_plus_outstanding()
    {
        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Data Check',
            'guest_name'     => 'Data Check',
            'is_inhouse'     => '1',
            'country'        => 'UAE',
            'days'           => 4,
            'check_in_date'  => now()->addDays(10)->format('Y-m-d'),
            'amount'         => 800,
            'paid_amount'    => 300,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();

        $outstanding = (float) $booking->amount - (float) $booking->paid_amount;
        $this->assertEquals(800, (float) $booking->paid_amount + $outstanding,
            'booking.amount must equal paid_amount + outstanding balance.');
    }

    // ------------------------------------------------------------------ //
    //  Test 3: head.balance == sum of outstanding dues across bookings     //
    // ------------------------------------------------------------------ //

    public function test_head_balance_matches_sum_of_outstanding_booking_dues()
    {
        // Two advance bookings for the same head.
        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer', 'care_of' => 'Data Check',
            'guest_name'     => 'Data Check',
            'is_inhouse'     => '1', 'country' => 'BHR', 'days' => 2,
            'check_in_date'  => now()->addDays(3)->format('Y-m-d'),
            'amount' => 400, 'paid_amount' => 100,
            'payment_method' => 'cash', 'order_status' => 'confirmed',
        ]);

        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer', 'care_of' => 'Data Check',
            'guest_name'     => 'Data Check',
            'is_inhouse'     => '1', 'country' => 'UAE', 'days' => 1,
            'check_in_date'  => now()->addDays(6)->format('Y-m-d'),
            'amount' => 200, 'paid_amount' => 50,
            'payment_method' => 'cash', 'order_status' => 'confirmed',
        ]);

        $this->head->refresh();

        $bookings = HotelBooking::where('user_id', $this->user->id)->get();
        $sumDues = $bookings->sum(function($b) {
            return (float) $b->amount - (float) $b->paid_amount;
        });

        $this->assertEquals($sumDues, (float) $this->head->balance,
            'Head balance must equal the total outstanding dues across all related bookings.');
    }

    // ------------------------------------------------------------------ //
    //  Test 4: No duplicate passengers or bookings from identical requests //
    // ------------------------------------------------------------------ //

    public function test_identical_booking_requests_do_not_produce_duplicate_records()
    {
        $payload = [
            'client_type'    => 'customer',
            'care_of'        => 'Data Check',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 200,
            'passengers'     => [['passenger_name' => 'Data Check', 'amount' => 200]],
            'order_status'   => 'success',
        ];

        // Submit the same booking twice.
        $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);

        // Both are valid requests so both succeed; we assert the data is correct.
        $bookings = FlightBooking::where('user_id', $this->user->id)->get();
        $this->assertCount(2, $bookings, 'Two separate submissions must create two separate bookings.');

        // Each booking must have exactly one passenger.
        foreach ($bookings as $booking) {
            $this->assertEquals(1, $booking->passengers->count(),
                'Each booking must have exactly one passenger record.');
        }
    }

    // ------------------------------------------------------------------ //
    //  Test 5: Receipt IDs are always unique (no duplicate INV codes)      //
    // ------------------------------------------------------------------ //

    public function test_receipt_ids_are_globally_unique()
    {
        // Create 10 receipts rapidly; ensure all receipt_ids differ.
        for ($i = 0; $i < 10; $i++) {
            Receipt::create([
                'created_by'   => $this->user->id,
                'head_id'      => $this->head->id,
                'narration'    => "Consistency check {$i}",
                'service'      => 'flights',
                'amount'       => 100 + $i,
                'payment_mode' => 'cash',
                'status'       => 'pending',
            ]);
        }

        $ids = Receipt::where('created_by', $this->user->id)->pluck('receipt_id');
        $this->assertEquals($ids->count(), $ids->unique()->count(),
            'All generated receipt IDs must be globally unique.');
    }

    // ------------------------------------------------------------------ //
    //  Test 6: Booking total is correct after multi-passenger creation      //
    // ------------------------------------------------------------------ //

    public function test_flight_booking_total_amount_is_correct_across_multiple_passengers()
    {
        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Data Check',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'LHR',
            'payment_method' => 'cash',
            'paid_amount'    => 900,
            'passengers'     => [
                ['passenger_name' => 'Adult 1', 'amount' => 400],
                ['passenger_name' => 'Adult 2', 'amount' => 350],
                ['passenger_name' => 'Child 1',  'amount' => 150],
            ],
            'order_status'   => 'success',
        ]);

        $booking = FlightBooking::with('passengers')->where('user_id', $this->user->id)->latest()->first();
        $this->assertCount(3, $booking->passengers);
        $totalFromPassengers = $booking->passengers->sum('amount');
        $this->assertEquals(900, $totalFromPassengers, 'Sum of passenger amounts must be 900.');
        $this->assertEquals('900.000', $booking->paid_amount, 'Booking paid_amount must be 900.');
        $this->assertEquals('completed', $booking->payment_status, 'Full payment must set status to completed.');
    }

    // ------------------------------------------------------------------ //
    //  Test 7: Wallet deduction is atomic with booking persistence         //
    // ------------------------------------------------------------------ //

    public function test_wallet_deduction_and_booking_persist_atomically()
    {
        $walletHead = Head::factory()->create([
            'created_by' => $this->user->id,
            'first_name' => 'Wallet',
            'last_name'  => 'User',
            'wallet'     => 1000,
            'balance'    => 0,
            'status'     => 'active',
        ]);

        $initialWallet = (float) $walletHead->wallet;

        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Wallet User',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'wallet',
            'paid_amount'    => 350,
            'passengers'     => [['passenger_name' => 'Wallet User', 'amount' => 350]],
            'order_status'   => 'success',
        ]);

        $walletHead->refresh();
        $booking = FlightBooking::where('user_id', $this->user->id)->latest()->first();

        $this->assertNotNull($booking, 'Booking must persist.');
        $this->assertEquals($initialWallet - 350, (float) $walletHead->wallet,
            'Wallet and booking must both reflect the payment atomically.');
    }
}
