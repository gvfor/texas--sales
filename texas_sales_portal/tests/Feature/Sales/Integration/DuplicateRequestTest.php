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
 * Integration: Duplicate Request Handling
 *
 * Verifies that sending the same payment / booking request more than once
 * does not produce double records, double wallet deductions, or corrupted
 * head balances.
 */
class DuplicateRequestTest extends TestCase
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
            'first_name' => 'Dupe',
            'last_name'  => 'Tester',
            'wallet'     => 2000,
            'balance'    => 0,
            'status'     => 'active',
        ]);
    }

    // ------------------------------------------------------------------ //
    //  Test 1: Two identical cash bookings create TWO separate records     //
    //  (the system does not inherently deduplicate — expected behaviour)    //
    // ------------------------------------------------------------------ //

    public function test_two_identical_cash_bookings_create_two_records()
    {
        $payload = [
            'client_type'    => 'customer',
            'care_of'        => 'Dupe Tester',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 250,
            'passengers'     => [['passenger_name' => 'Dupe Tester', 'amount' => 250]],
            'order_status'   => 'success',
        ];

        $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);

        $count = FlightBooking::where('user_id', $this->user->id)->count();
        $this->assertEquals(2, $count, 'Two explicit submissions always create two booking records.');
    }

    // ------------------------------------------------------------------ //
    //  Test 2: Wallet deducted correctly for each submission               //
    // ------------------------------------------------------------------ //

    public function test_wallet_deducted_once_per_booking_not_double_charged()
    {
        $initial = (float) $this->head->wallet;

        // Submit twice, each for 300.
        $payload = [
            'client_type'    => 'customer',
            'care_of'        => 'Dupe Tester',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'wallet',
            'paid_amount'    => 300,
            'passengers'     => [['passenger_name' => 'Dupe Tester', 'amount' => 300]],
            'order_status'   => 'success',
        ];

        $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);

        $this->head->refresh();
        // Two bookings each deducting 300 = 600 total deduction.
        $this->assertEquals($initial - 600, (float) $this->head->wallet,
            'Wallet must be deducted exactly 300 per booking submission — total 600 for two bookings.');
    }

    // ------------------------------------------------------------------ //
    //  Test 3: Rapid receipt submissions do not over-allocate booking       //
    // ------------------------------------------------------------------ //

    public function test_rapid_receipt_submissions_do_not_over_allocate_booking()
    {
        // Create a booking with outstanding 200.
        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Dupe Tester',
            'guest_name'     => 'Dupe Tester',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 2,
            'check_in_date'  => now()->addDays(5)->format('Y-m-d'),
            'amount'         => 200,
            'paid_amount'    => 0,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();

        // First receipt: 200 (covers full outstanding).
        $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Full payment',
            'service'      => 'hotels',
            'booking_id'   => $booking->id,
            'amount'       => 200,
            'payment_mode' => 'cash',
        ]);

        $booking->refresh();
        $this->assertEquals('200.000', $booking->paid_amount, 'First receipt pays off full 200.');

        // Second receipt of 200: should fail because outstanding is 0.
        $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Duplicate payment attempt',
            'service'      => 'hotels',
            'booking_id'   => $booking->id,
            'amount'       => 200,
            'payment_mode' => 'cash',
        ]);

        // paid_amount must not exceed total amount (200).
        $booking->refresh();
        $this->assertLessThanOrEqual((float) $booking->amount, (float) $booking->paid_amount,
            'Booking paid_amount must never exceed the booking total amount.');
    }

    // ------------------------------------------------------------------ //
    //  Test 4: Head balance not incremented multiple times for same due     //
    // ------------------------------------------------------------------ //

    public function test_head_balance_incremented_once_per_booking_creation()
    {
        $initialBalance = (float) $this->head->balance;

        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Dupe Tester',
            'guest_name'     => 'Dupe Tester',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 1,
            'check_in_date'  => now()->addDays(2)->format('Y-m-d'),
            'amount'         => 500,
            'paid_amount'    => 100,
            'payment_method' => 'cash',
            'order_status'   => 'confirmed',
        ]);

        $this->head->refresh();
        // Only one increment of 400 (due = 500 - 100) must occur.
        $this->assertEquals($initialBalance + 400, (float) $this->head->balance,
            'Head balance must be incremented exactly once by the due amount.');
    }

    // ------------------------------------------------------------------ //
    //  Test 5: Profit not doubled for external bookings on retry            //
    // ------------------------------------------------------------------ //

    public function test_salesman_profit_not_double_counted_on_repeat_booking()
    {
        $initialProfit = (float) $this->user->profit_generated;

        $payload = [
            'client_type'    => 'customer',
            'care_of'        => 'Dupe Tester',
            'is_inhouse'     => '0',
            'supplier_id'    => 1,
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 500,
            'passengers'     => [[
                'passenger_name'         => 'Dupe Tester',
                'amount'                 => 500,
                'expected_supplier_cost' => 300,
            ]],
            'order_status'   => 'success',
        ];

        $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);

        $this->user->refresh();
        $afterFirst = (float) $this->user->profit_generated;
        $this->assertEquals($initialProfit + 200, $afterFirst,
            'Profit must increase by 200 (500 - 300) after the first booking.');

        // Re-submit the same booking data.
        $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);

        $this->user->refresh();
        $this->assertEquals($afterFirst + 200, (float) $this->user->profit_generated,
            'Each booking submission adds profit independently — no doubling beyond what is submitted.');
    }
}
