<?php

namespace Tests\Feature\Sales\Integration;

use App\Models\FlightBooking;
use App\Models\Head;
use App\Models\Receipt;
use App\Models\User;
use App\Services\AccountsApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

/**
 * Integration: Transaction Atomicity & Rollback
 *
 * Verifies that all booking and payment operations are wrapped in DB
 * transactions so that any mid-operation failure leaves the database in
 * a consistent, pre-operation state.
 */
class TransactionAtomicityTest extends TestCase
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
            'first_name' => 'Trans',
            'last_name'  => 'Test',
            'wallet'     => 500,
            'balance'    => 0,
            'status'     => 'active',
        ]);
    }

    // ------------------------------------------------------------------ //
    //  Test 1: Booking service wraps creation in DB transaction            //
    // ------------------------------------------------------------------ //

    public function test_booking_creation_is_atomic_no_partial_data_on_failure()
    {
        $bookingCountBefore = FlightBooking::count();

        // Force the FlightBookingService to throw mid-transaction by providing
        // a passenger array that will cause the wallet check to fail (wallet < paid).
        $this->head->update(['wallet' => 10]);

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Trans Test',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'wallet',
            'paid_amount'    => 200,      // > wallet balance (10)
            'passengers'     => [['passenger_name' => 'Trans Test', 'amount' => 200]],
            'order_status'   => 'success',
        ]);

        // No booking should have been persisted.
        $this->assertEquals($bookingCountBefore, FlightBooking::count(),
            'FlightBooking must not be saved when wallet is insufficient (rollback).');

        // Wallet must remain unchanged.
        $this->head->refresh();
        $this->assertEquals(10, (float) $this->head->wallet,
            'Head wallet must not have been modified when transaction rolled back.');
    }

    // ------------------------------------------------------------------ //
    //  Test 2: Passenger records are rolled back when booking fails        //
    // ------------------------------------------------------------------ //

    public function test_passenger_records_rolled_back_when_booking_creation_fails()
    {
        $passengerCountBefore = \App\Models\FlightPassenger::count();
        $this->head->update(['wallet' => 5]);

        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Trans Test',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'wallet',
            'paid_amount'    => 300,
            'passengers'     => [
                ['passenger_name' => 'Trans Test', 'amount' => 300],
                ['passenger_name' => 'Other Pax',  'amount' => 0],
            ],
            'order_status'   => 'success',
        ]);

        // Passenger records must have been rolled back with the booking.
        $this->assertEquals($passengerCountBefore, \App\Models\FlightPassenger::count(),
            'FlightPassenger records must not persist when the parent booking transaction fails.');
    }

    // ------------------------------------------------------------------ //
    //  Test 3: Receipt rollback on insufficient wallet                     //
    // ------------------------------------------------------------------ //

    public function test_receipt_with_insufficient_wallet_does_not_persist()
    {
        $this->head->update(['wallet' => 20]);
        $receiptCountBefore = Receipt::count();

        // The ReceiptController manually soft-deletes the receipt when wallet is insufficient.
        $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Insufficient wallet attempt',
            'service'      => 'flights',
            'amount'       => 100,          // > wallet (20)
            'payment_mode' => 'wallet',
        ]);

        // Receipt should have been soft-deleted (net count unchanged).
        $liveReceipts = Receipt::where('created_by', $this->user->id)->count();
        $this->assertEquals(0, $liveReceipts, 'Receipt must not survive when wallet balance is insufficient.');

        // Wallet must be unchanged.
        $this->head->refresh();
        $this->assertEquals(20, (float) $this->head->wallet,
            'Wallet balance must be unchanged after failed receipt attempt.');
    }

    // ------------------------------------------------------------------ //
    //  Test 4: Manual DB transaction wrapping produces atomic result       //
    // ------------------------------------------------------------------ //

    public function test_manual_db_transaction_rolls_back_on_exception()
    {
        $this->expectException(\RuntimeException::class);

        DB::transaction(function () {
            // Insert a booking record.
            FlightBooking::create([
                'user_id'           => $this->user->id,
                'client_type'       => 'customer',
                'from_location'     => 'BAH',
                'to_location'       => 'DXB',
                'payment_method'    => 'cash',
                'payment_status'    => 'pending',
                'processing_status' => 'success',
                'paid_amount'       => 0,
            ]);

            // Simulate a failure that should roll back the insert above.
            throw new \RuntimeException('Simulated failure — must rollback.');
        });
    }

    public function test_db_has_no_records_after_transaction_rollback()
    {
        // Use savepoints to test without affecting PHPUnit's RefreshDatabase transaction.
        $countBefore = FlightBooking::count();

        try {
            DB::transaction(function () {
                FlightBooking::create([
                    'user_id'           => $this->user->id,
                    'client_type'       => 'customer',
                    'from_location'     => 'X',
                    'to_location'       => 'Y',
                    'payment_method'    => 'cash',
                    'payment_status'    => 'pending',
                    'processing_status' => 'success',
                    'paid_amount'       => 0,
                ]);
                throw new \Exception('Force rollback');
            });
        } catch (\Exception $e) {
            // Expected
        }

        $this->assertEquals($countBefore, FlightBooking::count(),
            'After a rolled-back transaction, record count must be unchanged.');
    }

    // ------------------------------------------------------------------ //
    //  Test 5: Successful booking is durable                               //
    // ------------------------------------------------------------------ //

    public function test_successful_booking_persists_after_transaction_commit()
    {
        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Trans Test',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 150,
            'passengers'     => [['passenger_name' => 'Trans Test', 'amount' => 150]],
            'order_status'   => 'success',
        ]);

        $this->assertDatabaseHas('flight_bookings', [
            'user_id'        => $this->user->id,
            'from_location'  => 'BAH',
            'paid_amount'    => '150.000',
            'payment_status' => 'completed',
        ]);
    }

    // ------------------------------------------------------------------ //
    //  Test 6: Head balance changes are atomic with booking                //
    // ------------------------------------------------------------------ //

    public function test_head_balance_and_booking_are_consistent_on_success()
    {
        $initialBalance = (float) $this->head->balance;

        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Trans Test',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 100,
            'passengers'     => [['passenger_name' => 'Trans Test', 'amount' => 400]],
            'order_status'   => 'success',
        ]);

        $booking = FlightBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertNotNull($booking);

        $this->head->refresh();
        $due = 400 - 100;
        $this->assertEquals($initialBalance + $due, (float) $this->head->balance,
            'Head balance and booking must be consistent after transaction commit.');
    }
}
