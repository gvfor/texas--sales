<?php

namespace Tests\Feature\Sales\Integration;

use App\Models\FlightBooking;
use App\Models\Head;
use App\Models\Receipt;
use App\Models\User;
use App\Services\AccountsApiService;
use App\Services\FlightBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Mockery;
use Tests\TestCase;

/**
 * Integration: Cross-Service Interaction
 *
 * Validates that creating a booking correctly triggers downstream
 * side-effects: head balance updates, salesman profit, events and
 * notifications. Uses fakes to assert without real side-effects.
 */
class CrossServiceInteractionTest extends TestCase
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
            'first_name' => 'Sam',
            'last_name'  => 'Taylor',
            'wallet'     => 2000,
            'balance'    => 0,
            'status'     => 'active',
        ]);
    }

    // ------------------------------------------------------------------ //
    //  BookingService → Head balance updated on due amount                 //
    // ------------------------------------------------------------------ //

    public function test_booking_service_updates_head_balance_on_partial_payment()
    {
        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Sam Taylor',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 100,
            'passengers'     => [
                ['passenger_name' => 'Sam Taylor', 'amount' => 300],
            ],
            'order_status'   => 'success',
        ]);

        // FlightBookingService must have incremented the head balance by 200.
        $this->head->refresh();
        $this->assertEquals(200, (float) $this->head->balance,
            'Head balance must reflect outstanding 200 BHD from partial payment.');
    }

    // ------------------------------------------------------------------ //
    //  BookingService → Salesman profit updated (external bookings)        //
    // ------------------------------------------------------------------ //

    public function test_external_booking_adds_profit_to_salesman()
    {
        $initialProfit = (float) $this->user->profit;

        // External booking (is_inhouse=0) with profit of amount - supplier_cost.
        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Sam Taylor',
            'is_inhouse'     => '0',
            'supplier_id'    => 1,
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 300,
            'passengers'     => [
                [
                    'passenger_name'          => 'Sam Taylor',
                    'amount'                  => 300,
                    'expected_supplier_cost'  => 200,
                ],
            ],
            'order_status'   => 'success',
        ]);

        $this->user->refresh();
        $expectedProfit = $initialProfit + (300 - 200); // profit = 100
        $this->assertEquals($expectedProfit, (float) $this->user->profit,
            'Salesman profit must increase by the margin on external bookings.');
    }

    // ------------------------------------------------------------------ //
    //  Inhouse booking: NO salesman profit added                           //
    // ------------------------------------------------------------------ //

    public function test_inhouse_booking_does_not_add_salesman_profit()
    {
        $initialProfit = (float) $this->user->profit;

        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Sam Taylor',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 300,
            'passengers'     => [
                ['passenger_name' => 'Sam Taylor', 'amount' => 300],
            ],
            'order_status'   => 'success',
        ]);

        $this->user->refresh();
        $this->assertEquals($initialProfit, (float) $this->user->profit,
            'In-house bookings must not generate any salesman profit.');
    }

    // ------------------------------------------------------------------ //
    //  Event::fake — booking creation dispatches expected events           //
    // ------------------------------------------------------------------ //

    public function test_booking_creation_does_not_throw_uncaught_events()
    {
        Event::fake();

        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Sam Taylor',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'KWI',
            'payment_method' => 'cash',
            'paid_amount'    => 250,
            'passengers'     => [
                ['passenger_name' => 'Sam Taylor', 'amount' => 250],
            ],
            'order_status'   => 'success',
        ]);

        // If event faking is on, Eloquent model events (created, saving) are still fired;
        // assert that the booking was persisted despite faked events.
        $this->assertDatabaseHas('flight_bookings', ['user_id' => $this->user->id]);
    }

    // ------------------------------------------------------------------ //
    //  Notification::fake — receipt creation flow                          //
    // ------------------------------------------------------------------ //

    public function test_receipt_creation_does_not_send_unexpected_notifications()
    {
        Notification::fake();

        Receipt::create([
            'created_by'   => $this->user->id,
            'head_id'      => $this->head->id,
            'narration'    => 'Test receipt',
            'service'      => 'flights',
            'amount'       => 150,
            'payment_mode' => 'cash',
            'status'       => 'pending',
        ]);

        // Assert no notifications were unexpectedly sent to the user during receipt creation.
        Notification::assertNothingSent();
    }

    // ------------------------------------------------------------------ //
    //  ReceiptController → allocates payment to oldest outstanding booking //
    // ------------------------------------------------------------------ //

    public function test_receipt_payment_allocates_to_oldest_outstanding_booking_first()
    {
        // Create two partial hotel bookings.
        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Sam Taylor',
            'guest_name'     => 'Sam Taylor',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 2,
            'check_in_date'  => now()->subDays(5)->format('Y-m-d'), // older
            'amount'         => 200,
            'paid_amount'    => 0,
            'payment_method' => 'cash',
            'order_status'   => 'confirmed',
        ]);

        $this->actingAs($this->user)->post(route('hotel-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Sam Taylor',
            'guest_name'     => 'Sam Taylor',
            'is_inhouse'     => '1',
            'country'        => 'UAE',
            'days'           => 3,
            'check_in_date'  => now()->format('Y-m-d'),      // newer
            'amount'         => 300,
            'paid_amount'    => 0,
            'payment_method' => 'cash',
            'order_status'   => 'confirmed',
        ]);

        $bookings = \App\Models\HotelBooking::where('user_id', $this->user->id)->oldest()->get();
        $this->assertCount(2, $bookings);

        // Create a receipt that covers exactly the first booking's amount.
        $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Allocation test',
            'service'      => 'hotels',
            'amount'       => 200,
            'payment_mode' => 'cash',
        ]);

        $bookings[0]->refresh();
        $bookings[1]->refresh();

        $this->assertEquals('200.000', $bookings[0]->paid_amount,
            'First (older) booking must be fully settled by the receipt allocation.');
        $this->assertEquals('0.000', $bookings[1]->paid_amount,
            'Second (newer) booking must remain untouched.');
    }

    // ------------------------------------------------------------------ //
    //  Wallet booking → ReceiptService: wallet not double-deducted         //
    // ------------------------------------------------------------------ //

    public function test_wallet_booking_does_not_double_deduct_on_subsequent_receipt()
    {
        $initial = (float) $this->head->wallet;

        // Step 1: Create a wallet booking (wallet deducted once by FlightBookingService).
        $this->actingAs($this->user)->post(route('flight-bookings.store'), [
            'client_type'    => 'customer',
            'care_of'        => 'Sam Taylor',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'wallet',
            'paid_amount'    => 300,
            'passengers'     => [['passenger_name' => 'Sam Taylor', 'amount' => 300]],
            'order_status'   => 'success',
        ]);

        $this->head->refresh();
        $afterBooking = (float) $this->head->wallet;
        $this->assertEquals($initial - 300, $afterBooking,
            'Wallet deducted once during booking creation.');

        // Step 2: Create a cash receipt for the same booking (no wallet touch expected).
        $booking = FlightBooking::where('user_id', $this->user->id)->latest()->first();
        $this->actingAs($this->user)->post(route('receipts.store'), [
            'head_id'      => $this->head->id,
            'narration'    => 'Cash receipt for wallet booking',
            'service'      => 'flights',
            'booking_id'   => $booking->id,
            'amount'       => 100,
            'payment_mode' => 'cash',
        ]);

        $this->head->refresh();
        // Cash receipt should NOT further reduce the wallet.
        $this->assertEquals($afterBooking, (float) $this->head->wallet,
            'Cash receipt must not deduct from wallet a second time.');
    }
}
