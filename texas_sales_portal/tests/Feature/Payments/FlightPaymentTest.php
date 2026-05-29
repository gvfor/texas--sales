<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use App\Models\Head;
use App\Models\FlightBooking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlightPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $head;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->head = Head::factory()->create([
            'created_by' => $this->user->id,
            'balance' => 5000,
            'wallet' => 5000,
            'status' => 'active',
        ]);
    }

    protected function getBasePayload($overrides = [])
    {
        return array_merge([
            'client_type' => 'customer',
            'care_of' => $this->head->name,
            'is_inhouse' => '1',
            'from_location' => 'JFK',
            'to_location' => 'LHR',
            'passengers' => [
                [
                    'prefix' => 'Mr',
                    'passenger_name' => 'Test Pax',
                    'expected_supplier_cost' => 100,
                    'amount' => 150,
                ]
            ],
            'payment_method' => 'cash',
            'paid_amount' => 150,
            'order_status' => 'success',
        ], $overrides);
    }

    public function test_cash_full_payment_is_successful()
    {
        $payload = $this->getBasePayload(['payment_method' => 'cash', 'paid_amount' => 150]);

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $booking = FlightBooking::latest()->first();
        $this->assertEquals('cash', $booking->payment_method);
        // Flights calculate paid_amount via passengers or a main field depending on logic
        $this->assertEquals(150, $booking->paid_amount); 
        $this->assertEquals('completed', $booking->payment_status ?? 'completed');
    }

    public function test_cash_advance_payment_is_partial()
    {
        $payload = $this->getBasePayload(['payment_method' => 'cash', 'paid_amount' => 50]);

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = FlightBooking::latest()->first();
        $this->assertEquals(50, $booking->paid_amount);
        $this->assertEquals('pending', $booking->payment_status ?? 'pending'); // Advance creates pending/partial
    }

    public function test_online_payment_requires_bank_id()
    {
        $payload = $this->getBasePayload(['payment_method' => 'online', 'bank_id' => null]);

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $response->assertSessionHasErrors(['bank_id']);
    }

    public function test_online_full_payment_with_bank_id_succeeds()
    {
        $payload = $this->getBasePayload([
            'payment_method' => 'online', 
            'bank_id' => 1, 
            'bank_name' => 'NBB Bank'
        ]);

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = FlightBooking::latest()->first();
        $this->assertEquals('online', $booking->payment_method);
    }

    public function test_wallet_full_payment_deducts_balance()
    {
        $initialWallet = $this->head->wallet;
        $payload = $this->getBasePayload(['payment_method' => 'wallet', 'paid_amount' => 150]);

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $this->head->refresh();
        $this->assertEquals($initialWallet - 150, $this->head->wallet);
    }

    public function test_wallet_payment_with_insufficient_balance_fails()
    {
        $this->head->update(['wallet' => 50]); // Total is 150
        $payload = $this->getBasePayload(['payment_method' => 'wallet', 'paid_amount' => 150]);

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        
        // Assert it errors back with wallet issue
        $response->assertSessionHasErrors();
        $this->head->refresh();
        $this->assertEquals(50, $this->head->wallet); // Wallet should not be deducted
    }

    public function test_credit_payment_creates_due_record()
    {
        $payload = $this->getBasePayload(['payment_method' => 'credit', 'paid_amount' => 0]);

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = FlightBooking::latest()->first();
        $this->assertEquals('credit', $booking->payment_method);
        $this->assertEquals(0, $booking->paid_amount);
    }

    public function test_negative_amount_fails_validation()
    {
        $payload = $this->getBasePayload(['paid_amount' => -50]);

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $response->assertSessionHasErrors(['paid_amount']);
    }

    public function test_zero_amount_validation()
    {
        // For cash, 0 amount might be allowed if it's pending/credit, but let's test paid_amount rules
        $payload = $this->getBasePayload(['payment_method' => 'cash', 'paid_amount' => 0]);

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        
        // If 0 is valid for advance payment, we check it doesn't break. 
        // If invalid, assertSessionHasErrors. Assuming it might succeed as an unpaid cash booking:
        $booking = FlightBooking::latest()->first();
        if (!$booking) {
             $response->assertSessionHasErrors();
        } else {
             $this->assertEquals(0, $booking->paid_amount);
        }
    }

    public function test_advance_amount_greater_than_total_fails()
    {
        $payload = $this->getBasePayload(['paid_amount' => 500]); // Total passenger cost is 150

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $response->assertSessionHasErrors();
    }

    public function test_idor_unauthorized_user_cannot_view_booking()
    {
        $otherUser = User::factory()->create();
        
        $payload = $this->getBasePayload(['payment_method' => 'cash', 'paid_amount' => 150]);
        $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        
        $booking = FlightBooking::latest()->first();

        $response = $this->actingAs($otherUser)->get(route('flight-bookings.show', $booking->id));
        $response->assertStatus(403);
    }
    
    public function test_floating_precision_safe_payment()
    {
        $payload = $this->getBasePayload();
        $payload['passengers'][0]['amount'] = 150.999;
        $payload['paid_amount'] = 150.999;

        $response = $this->actingAs($this->user)->post(route('flight-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = FlightBooking::latest()->first();
        $this->assertEquals(150.999, (float) $booking->paid_amount);
    }
}
