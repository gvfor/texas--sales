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
 * Integration: Payment Method × Payment Type Combinations
 *
 * Covers all 4 payment methods (cash, online, wallet, credit) in both
 * full and advance scenarios, asserting the correct status, balance
 * changes and wallet deductions.
 */
class PaymentIntegrationTest extends TestCase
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

        // Head pre-funded with 1,000 BHD wallet balance.
        $this->head = Head::factory()->create([
            'created_by' => $this->user->id,
            'first_name' => 'Test',
            'last_name'  => 'Customer',
            'wallet'     => 1000,
            'balance'    => 0,
            'status'     => 'active',
        ]);
    }

    // ------------------------------------------------------------------ //
    //  CASH – Full payment                                                 //
    // ------------------------------------------------------------------ //

    public function test_cash_full_payment_results_in_completed_status()
    {
        $this->actingAs($this->user)->post(route('hotel-bookings.store'), $this->hotelPayload([
            'payment_method' => 'cash',
            'paid_amount'    => 300,
            'amount'         => 300,
        ]));

        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertEquals('completed', $booking->payment_status);
        $this->assertEquals('300.000', $booking->paid_amount);
    }

    // ------------------------------------------------------------------ //
    //  CASH – Advance payment                                              //
    // ------------------------------------------------------------------ //

    public function test_cash_advance_payment_results_in_pending_status_and_due_balance()
    {
        $initialBalance = (float) $this->head->balance;

        $this->actingAs($this->user)->post(route('hotel-bookings.store'), $this->hotelPayload([
            'payment_method' => 'cash',
            'paid_amount'    => 100,
            'amount'         => 300,
        ]));

        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertEquals('pending', $booking->payment_status);
        $this->assertEquals('100.000', $booking->paid_amount);

        $this->head->refresh();
        $this->assertEquals($initialBalance + 200, (float) $this->head->balance,
            'Outstanding 200 BHD must be registered on the head balance.');
    }

    // ------------------------------------------------------------------ //
    //  ONLINE – Full payment with bank_id                                  //
    // ------------------------------------------------------------------ //

    public function test_online_full_payment_with_bank_id_completes_booking()
    {
        $this->actingAs($this->user)->post(route('hotel-bookings.store'), $this->hotelPayload([
            'payment_method' => 'online',
            'bank_id'        => 1,
            'bank_name'      => 'NBB',
            'paid_amount'    => 300,
            'amount'         => 300,
        ]));

        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertEquals('completed', $booking->payment_status);
        $this->assertEquals('online', $booking->payment_method);
        $this->assertEquals(1, $booking->bank_id);
        $this->assertEquals('NBB', $booking->bank_name);
    }

    // ------------------------------------------------------------------ //
    //  ONLINE – Requires bank_id (validation)                              //
    // ------------------------------------------------------------------ //

    public function test_online_payment_without_bank_id_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $this->hotelPayload([
            'payment_method' => 'online',
            'paid_amount'    => 300,
            'amount'         => 300,
            // bank_id missing
        ]));

        $response->assertSessionHasErrors(['bank_id']);
        $this->assertDatabaseMissing('hotel_bookings', ['user_id' => $this->user->id]);
    }

    // ------------------------------------------------------------------ //
    //  WALLET – Full payment deducts head wallet                           //
    // ------------------------------------------------------------------ //

    public function test_wallet_full_payment_deducts_balance_from_head()
    {
        $initialWallet = (float) $this->head->wallet; // 1000

        $this->actingAs($this->user)->post(route('flight-bookings.store'), $this->flightPayload([
            'payment_method' => 'wallet',
            'paid_amount'    => 400,
            'passengers'     => [['passenger_name' => 'Test Customer', 'amount' => 400]],
        ]));

        $booking = FlightBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertEquals('completed', $booking->payment_status);

        $this->head->refresh();
        $this->assertEquals($initialWallet - 400, (float) $this->head->wallet,
            'Wallet must be decremented by paid amount.');
    }

    // ------------------------------------------------------------------ //
    //  WALLET – Advance payment partial deduction                          //
    // ------------------------------------------------------------------ //

    public function test_wallet_advance_payment_partially_deducts_balance()
    {
        $initialWallet = (float) $this->head->wallet;

        $this->actingAs($this->user)->post(route('flight-bookings.store'), $this->flightPayload([
            'payment_method' => 'wallet',
            'paid_amount'    => 200,
            'passengers'     => [['passenger_name' => 'Test Customer', 'amount' => 500]],
        ]));

        $this->head->refresh();
        $this->assertEquals($initialWallet - 200, (float) $this->head->wallet);

        $booking = FlightBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertEquals('pending', $booking->payment_status, 'Partial wallet payment should remain pending.');
    }

    // ------------------------------------------------------------------ //
    //  WALLET – Insufficient balance throws validation error               //
    // ------------------------------------------------------------------ //

    public function test_wallet_payment_fails_when_balance_insufficient()
    {
        // Set wallet to less than the required amount.
        $this->head->update(['wallet' => 50]);

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $this->flightPayload([
            'payment_method' => 'wallet',
            'paid_amount'    => 200,
            'passengers'     => [['passenger_name' => 'Test Customer', 'amount' => 200]],
        ]));

        $response->assertSessionHasErrors(['paid_amount']);
        $this->assertDatabaseMissing('flight_bookings', ['user_id' => $this->user->id]);

        // Wallet must not have been modified.
        $this->head->refresh();
        $this->assertEquals(50, (float) $this->head->wallet);
    }

    // ------------------------------------------------------------------ //
    //  CREDIT – Payment stays pending; no wallet touch                     //
    // ------------------------------------------------------------------ //

    public function test_credit_payment_creates_pending_booking_with_zero_paid()
    {
        $initialWallet = (float) $this->head->wallet;

        $this->actingAs($this->user)->post(route('flight-bookings.store'), $this->flightPayload([
            'payment_method' => 'credit',
            'paid_amount'    => 0,
            'passengers'     => [['passenger_name' => 'Test Customer', 'amount' => 300]],
        ]));

        $booking = FlightBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertEquals('pending', $booking->payment_status);
        $this->assertEquals('credit', $booking->payment_method);
        $this->assertEquals('0.000', $booking->paid_amount);

        // Credit must never touch the wallet.
        $this->head->refresh();
        $this->assertEquals($initialWallet, (float) $this->head->wallet,
            'Wallet must not be changed for credit payments.');
    }

    // ------------------------------------------------------------------ //
    //  Edge case: zero amount                                              //
    // ------------------------------------------------------------------ //

    public function test_zero_amount_booking_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $this->hotelPayload([
            'amount'      => 0,
            'paid_amount' => 0,
        ]));

        $response->assertSessionHasErrors(['amount']);
    }

    // ------------------------------------------------------------------ //
    //  Edge case: negative paid_amount                                     //
    // ------------------------------------------------------------------ //

    public function test_negative_paid_amount_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $this->hotelPayload([
            'amount'      => 300,
            'paid_amount' => -50,
        ]));

        $response->assertSessionHasErrors(['paid_amount']);
    }

    // ------------------------------------------------------------------ //
    //  Edge case: paid_amount > total (over-payment)                       //
    // ------------------------------------------------------------------ //

    public function test_paid_amount_exceeding_total_fails_validation()
    {
        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $this->flightPayload([
            'payment_method' => 'cash',
            'paid_amount'    => 999,
            'passengers'     => [['passenger_name' => 'Test Customer', 'amount' => 300]],
        ]));

        $response->assertSessionHasErrors(['paid_amount']);
    }

    // ------------------------------------------------------------------ //
    //  Edge case: large amounts handled with correct precision             //
    // ------------------------------------------------------------------ //

    public function test_large_amount_is_stored_with_correct_precision()
    {
        $this->actingAs($this->user)->post(route('hotel-bookings.store'), $this->hotelPayload([
            'amount'         => 999999.999,
            'paid_amount'    => 999999.999,
            'payment_method' => 'cash',
        ]));

        $booking = HotelBooking::where('user_id', $this->user->id)->latest()->first();
        $this->assertNotNull($booking);
        $this->assertEquals('999999.999', $booking->paid_amount);
    }

    // ------------------------------------------------------------------- //
    //  Helpers                                                             //
    // ------------------------------------------------------------------- //

    private function hotelPayload(array $overrides = []): array
    {
        return array_merge([
            'client_type'    => 'customer',
            'care_of'        => 'Test Customer',
            'guest_name'     => 'Test Customer',
            'is_inhouse'     => '1',
            'country'        => 'BHR',
            'days'           => 3,
            'check_in_date'  => now()->addDays(5)->format('Y-m-d'),
            'amount'         => 300,
            'paid_amount'    => 300,
            'payment_method' => 'cash',
            'order_status'   => 'confirmed',
        ], $overrides);
    }

    private function flightPayload(array $overrides = []): array
    {
        return array_merge([
            'client_type'    => 'customer',
            'care_of'        => 'Test Customer',
            'is_inhouse'     => '1',
            'from_location'  => 'BAH',
            'to_location'    => 'DXB',
            'payment_method' => 'cash',
            'paid_amount'    => 300,
            'passengers'     => [['passenger_name' => 'Test Customer', 'amount' => 300]],
            'order_status'   => 'confirmed',
        ], $overrides);
    }
}
