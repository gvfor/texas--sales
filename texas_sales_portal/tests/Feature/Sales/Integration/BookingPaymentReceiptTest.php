<?php

namespace Tests\Feature\Sales\Integration;

use App\Models\FlightBooking;
use App\Models\Head;
use App\Models\HotelBooking;
use App\Models\Receipt;
use App\Models\User;
use App\Services\AccountsApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\TestCase;

/**
 * Integration: Booking → Payment → Receipt Flow
 *
 * Validates that a complete end-to-end transaction creates all records
 * in a consistent state and that their values agree with each other.
 */
class BookingPaymentReceiptTest extends TestCase
{
    use RefreshDatabase;

    protected User  $user;
    protected Head  $head;

    protected function setUp(): void
    {
        parent::setUp();

        // Stub the external accounts API so tests never hit the network.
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
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'wallet'     => 0,
            'balance'    => 0,
            'status'     => 'active',
        ]);
    }

    // ------------------------------------------------------------------ //
    //  Test 1: Full cash booking → receipt flow                            //
    // ------------------------------------------------------------------ //

    public function test_booking_payment_receipt_flow_with_cash()
    {

        // Step 1 – Create a flight booking with NO payment (all on credit/due).
        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'John Doe',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 0,            // No payment yet
            'passengers'     => [
                ['passenger_name' => 'John Doe', 'amount' => 200],
            ],
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('flight-bookings.index'));

        // Step 2 – Assert booking is persisted and has full balance due.
        $booking = FlightBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertNotNull($booking, 'Flight booking must exist in DB.');
        $this->assertEquals('pending', $booking->payment_status);
        $this->assertEquals('0.000', $booking->paid_amount);

        // Step 3 – Create a receipt to settle the 200.
        $receiptResponse = $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Flight payment - BAH to DXB',
            'service'      => 'flights',
            'booking_id'   => $booking->id,
            'amount'       => 200,
            'payment_mode' => 'cash',
        ]);

        $receiptResponse->assertSessionHasNoErrors();

        // Step 4 – Assert receipt exists and booking is now paid.
        $this->assertDatabaseHas('receipts', [
            'created_by'   => $this->user->id,
            'head_id'      => $this->head->id,
            'service'      => 'flights',
            'booking_id'   => $booking->id,
            'payment_mode' => 'cash',
        ]);

        $booking->refresh();
        $this->assertEquals('200.000', $booking->paid_amount, 'Booking must be fully paid after receipt allocation.');
        $this->assertEquals('completed', $booking->payment_status);
    }

    // ------------------------------------------------------------------ //
    //  Test 2: Advance hotel booking, then receipt settles remainder        //
    // ------------------------------------------------------------------ //

    public function test_advance_hotel_booking_receipt_settles_remaining_balance()
    {
        // Booking with 50% advance.
        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'John Doe',
            'guest_name'     => 'John Doe',
            'is_inhouse'     => '1',
            'country'        => 'UAE',
            'days'           => 3,
            'check_in_date'  => now()->addDays(5)->format('Y-m-d'),
            'amount'         => 400,
            'paid_amount'    => 200,         // advance
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $response->assertSessionHasNoErrors();

        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertNotNull($booking);
        $this->assertEquals('pending', $booking->payment_status, 'Advance pay → payment_status should be pending');
        $this->assertEquals('200.000', $booking->paid_amount);

        // Head balance incremented for the due amount.
        $this->head->refresh();
        $this->assertEquals(200, (float) $this->head->balance, 'Head balance must reflect the outstanding due amount.');

        // Now create a receipt for the remaining 200.
        $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Hotel balance payment',
            'service'      => 'hotels',
            'booking_id'   => $booking->id,
            'amount'       => 200,
            'payment_mode' => 'cash',
        ]);

        // Booking paid_amount updated by receipt allocation (200 + 200 = 400).
        $booking->refresh();
        $this->assertEquals('400.000', $booking->paid_amount, 'After receipt allocation, booking paid_amount must equal total amount.');
    }

    // ------------------------------------------------------------------ //
    //  Test 3: Receipt amount ≤ outstanding (data consistency)             //
    // ------------------------------------------------------------------ //

    public function test_receipt_amount_cannot_exceed_booking_outstanding()
    {
        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'John Doe',
            'guest_name'     => 'John Doe',
            'is_inhouse'     => '1',
            'country'        => 'UAE',
            'days'           => 2,
            'check_in_date'  => now()->addDays(3)->format('Y-m-d'),
            'amount'         => 300,
            'paid_amount'    => 100,
            'payment_method' => 'cash',
            'order_status'   => 'success',
        ]);

        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();

        // Try to pay 300 when only 200 is outstanding.
        $receiptResponse = $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Overpayment attempt',
            'service'      => 'hotels',
            'booking_id'   => $booking->id,
            'amount'       => 300,
            'payment_mode' => 'cash',
        ]);

        // Controller returns back with error flash — no new receipt created.
        $this->assertDatabaseMissing('receipts', [
            'amount'   => 300,
            'head_id'  => $this->head->id,
        ]);
    }

    // ------------------------------------------------------------------ //
    //  Test 4: Wallet deposit → wallet balance increases → booking payment  //
    // ------------------------------------------------------------------ //

    public function test_wallet_deposit_receipt_increases_head_wallet()
    {
        $initialWallet = (float) $this->head->wallet;

        \Illuminate\Support\Facades\Log::debug('TEST_DEBUG: Starting wallet deposit test. Head ID: ' . $this->head->id);
        
        $response = $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Top-up',
            'service'      => 'wallet_deposit',
            'amount'       => 500,
            'payment_mode' => 'cash',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();
        
        $this->head->refresh();
        \Illuminate\Support\Facades\Log::debug('TEST_DEBUG: Head refreshed. Wallet from object: ' . $this->head->wallet);

        $this->assertDatabaseHas('heads', [
            'id' => $this->head->id,
            'wallet' => 500
        ]);

        $this->head->refresh();
        $this->assertEquals(500, (float) $this->head->wallet, 'Wallet balance must be 500 after deposit receipt.');

        $this->assertDatabaseHas('receipts', [
            'created_by'  => $this->user->id,
            'head_id'     => $this->head->id,
            'service'     => 'wallet_deposit',
            'payment_mode'=> 'cash',
        ]);
    }

    // ------------------------------------------------------------------ //
    //  Test 5: Online receipt requires bank_id                             //
    // ------------------------------------------------------------------ //

    public function test_online_receipt_requires_bank_id()
    {
        $response = $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Online payment without bank',
            'service'      => 'flights',
            'amount'       => 100,
            'payment_mode' => 'online',
            // bank_id intentionally omitted
        ]);

        $response->assertSessionHasErrors(['bank_id']);
        $this->assertDatabaseMissing('receipts', ['payment_mode' => 'online', 'head_id' => $this->head->id]);
    }

    // ------------------------------------------------------------------ //
    //  Test 6: Receipt status lifecycle (pending → collected → success)    //
    // ------------------------------------------------------------------ //

    public function test_receipt_status_can_transition_through_lifecycle()
    {
        // Create receipt in pending state.
        $receipt = Receipt::create([
            'created_by'   => $this->user->id,
            'head_id'      => $this->head->id,
            'narration'    => 'Status test',
            'service'      => 'flights',
            'amount'       => 100,
            'payment_mode' => 'cash',
            'status'       => 'pending',
        ]);

        // Transition: pending → collection.
        $this->actingAs($this->user)->put(route('receipts.update-status', $receipt->id), [
            'status' => 'collection',
        ]);
        $this->assertDatabaseHas('receipts', ['id' => $receipt->id, 'status' => 'collection']);

        // Transition: collection → collected.
        $this->actingAs($this->user)->put(route('receipts.update-status', $receipt->id), [
            'status' => 'collected',
        ]);
        $this->assertDatabaseHas('receipts', ['id' => $receipt->id, 'status' => 'collected']);

        // Transition: collected → success.
        $this->actingAs($this->user)->put(route('receipts.update-status', $receipt->id), [
            'status' => 'success',
        ]);
        $this->assertDatabaseHas('receipts', ['id' => $receipt->id, 'status' => 'success']);
    }

    // ------------------------------------------------------------------ //
    //  Test 7: No duplicate receipt IDs                                    //
    // ------------------------------------------------------------------ //

    public function test_receipt_ids_are_unique_across_multiple_creations()
    {
        for ($i = 0; $i < 5; $i++) {
            Receipt::create([
                'created_by'   => $this->user->id,
                'head_id'      => $this->head->id,
                'narration'    => "Payment {$i}",
                'service'      => 'flights',
                'amount'       => 50,
                'payment_mode' => 'cash',
                'status'       => 'pending',
            ]);
        }

        $receiptIds = Receipt::where('created_by', $this->user->id)->pluck('receipt_id');
        $this->assertEquals($receiptIds->count(), $receiptIds->unique()->count(), 'All receipt_ids must be unique.');
    }
}
