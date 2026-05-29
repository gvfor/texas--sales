<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use App\Models\Head;
use App\Models\HotelBooking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotelPaymentTest extends TestCase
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
            'guest_name' => 'Test Guest',
            'check_in_date' => now()->addDays(1)->format('Y-m-d'),
            'days' => 2,
            'country' => 'UAE',
            'amount' => 500,
            'expected_supplier_cost' => 400,
            'payment_method' => 'cash',
            'order_status' => 'pending',
            'paid_amount' => 500,
        ], $overrides);
    }

    public function test_cash_full_payment_is_successful()
    {
        $payload = $this->getBasePayload(['payment_method' => 'cash', 'paid_amount' => 500]);

        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $booking = HotelBooking::latest()->first();
        $this->assertEquals('cash', $booking->payment_method);
        $this->assertEquals(500, $booking->paid_amount); 
    }

    public function test_cash_advance_payment_is_partial()
    {
        $payload = $this->getBasePayload(['payment_method' => 'cash', 'paid_amount' => 200]);

        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = HotelBooking::latest()->first();
        $this->assertEquals(200, $booking->paid_amount);
    }

    public function test_online_payment_requires_bank_id()
    {
        $payload = $this->getBasePayload(['payment_method' => 'online', 'bank_id' => null]);

        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        $response->assertSessionHasErrors(['bank_id']);
    }

    public function test_online_full_payment_with_bank_id_succeeds()
    {
        $payload = $this->getBasePayload([
            'payment_method' => 'online', 
            'bank_id' => 1, 
            'bank_name' => 'NBB Bank'
        ]);

        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = HotelBooking::latest()->first();
        $this->assertEquals('online', $booking->payment_method);
    }

    public function test_wallet_full_payment_deducts_balance()
    {
        $initialWallet = $this->head->wallet;
        $payload = $this->getBasePayload(['payment_method' => 'wallet', 'paid_amount' => 500]);

        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $this->head->refresh();
        $this->assertEquals($initialWallet - 500, $this->head->wallet);
    }

    public function test_wallet_payment_with_insufficient_balance_fails()
    {
        $this->head->update(['wallet' => 100]); // Total is 500
        $payload = $this->getBasePayload(['payment_method' => 'wallet', 'paid_amount' => 500]);

        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        $response->assertSessionHasErrors();
        $this->head->refresh();
        $this->assertEquals(100, $this->head->wallet); 
    }

    public function test_credit_payment_creates_due_record()
    {
        // For credit, paid_amount should ideally be 0
        $payload = $this->getBasePayload(['payment_method' => 'credit', 'paid_amount' => 0]);

        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = HotelBooking::latest()->first();
        $this->assertEquals('credit', $booking->payment_method);
        $this->assertEquals(0, $booking->paid_amount);
    }

    public function test_negative_amount_fails_validation()
    {
        $payload = $this->getBasePayload(['paid_amount' => -100]);

        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        $response->assertSessionHasErrors(['paid_amount']);
    }

    public function test_zero_amount_validation()
    {
        $payload = $this->getBasePayload(['payment_method' => 'cash', 'paid_amount' => 0]);

        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        // Might be allowed if it is unpaid, let's verify it gets caught or processes as 0
        $booking = HotelBooking::latest()->first();
        if (!$booking) {
             $response->assertSessionHasErrors();
        } else {
             $this->assertEquals(0, $booking->paid_amount);
        }
    }

    public function test_advance_amount_greater_than_total_fails()
    {
        $payload = $this->getBasePayload(['paid_amount' => 1000]); // Total is 500

        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        $response->assertSessionHasErrors();
    }

    public function test_idor_unauthorized_user_cannot_view_booking()
    {
        $otherUser = User::factory()->create();
        
        $payload = $this->getBasePayload();
        $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        
        $booking = HotelBooking::latest()->first();

        $response = $this->actingAs($otherUser)->get(route('hotel-bookings.show', $booking->id));
        $response->assertStatus(403);
    }
    
    public function test_floating_precision_safe_payment()
    {
        $payload = $this->getBasePayload([
            'amount' => 500.999,
            'paid_amount' => 500.999
        ]);

        $response = $this->actingAs($this->user)->post(route('hotel-bookings.store'), $payload);
        $response->assertSessionHasNoErrors();

        $booking = HotelBooking::latest()->first();
        $this->assertEquals(500.999, (float) $booking->paid_amount);
    }
}
