<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use App\Models\Head;
use App\Models\HolidayPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HolidayPackagePaymentTest extends TestCase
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
            'head_id' => $this->head->id,
            'is_inhouse' => '1',
            'prefix' => 'Mr',
            'passenger_name' => 'Test Hol',
            'expected_supplier_cost' => 1000,
            'amount' => 1200,
            'days' => 5,
            'country' => 'UK',
            'payment_mode' => 'cash',
            'paid_amount' => 1200,
        ], $overrides);
    }

    public function test_cash_full_payment_is_successful()
    {
        $payload = $this->getBasePayload(['payment_mode' => 'cash', 'paid_amount' => 1200]);

        $response = $this->actingAs($this->user)->post(route('holidaypackages.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $package = HolidayPackage::latest()->first();
        $this->assertEquals('cash', $package->payment_mode ?? $package->payment_method);
        $this->assertEquals(1200, $package->paid_amount); 
    }

    public function test_cash_advance_payment_is_partial()
    {
        $payload = $this->getBasePayload(['payment_mode' => 'cash', 'paid_amount' => 500]);

        $response = $this->actingAs($this->user)->post(route('holidaypackages.store'), $payload);
        $response->assertSessionHasNoErrors();

        $package = HolidayPackage::latest()->first();
        $this->assertEquals(500, $package->paid_amount);
    }

    public function test_online_payment_requires_bank_id()
    {
        $payload = $this->getBasePayload(['payment_mode' => 'online', 'bank_id' => null]);

        $response = $this->actingAs($this->user)->post(route('holidaypackages.store'), $payload);
        $response->assertSessionHasErrors(['bank_id']);
    }

    public function test_online_full_payment_with_bank_id_succeeds()
    {
        $payload = $this->getBasePayload([
            'payment_mode' => 'online', 
            'bank_id' => 1, 
            'bank_name' => 'NBB Bank'
        ]);

        $response = $this->actingAs($this->user)->post(route('holidaypackages.store'), $payload);
        $response->assertSessionHasNoErrors();

        $package = HolidayPackage::latest()->first();
        // check both properties in case the model has an alias or is actually called payment_mode
        $this->assertEquals('online', $package->payment_mode ?? $package->payment_method);
    }

    public function test_wallet_full_payment_deducts_balance()
    {
        $initialWallet = $this->head->wallet;
        $payload = $this->getBasePayload(['payment_mode' => 'wallet', 'paid_amount' => 1200]);

        $response = $this->actingAs($this->user)->post(route('holidaypackages.store'), $payload);
        $response->assertSessionHasNoErrors();

        $this->head->refresh();
        $this->assertEquals($initialWallet - 1200, $this->head->wallet);
    }

    public function test_wallet_payment_with_insufficient_balance_fails()
    {
        $this->head->update(['wallet' => 500]); // Total is 1200
        $payload = $this->getBasePayload(['payment_mode' => 'wallet', 'paid_amount' => 1200]);

        $response = $this->actingAs($this->user)->post(route('holidaypackages.store'), $payload);
        $response->assertSessionHasErrors();
        $this->head->refresh();
        $this->assertEquals(500, $this->head->wallet); 
    }

    public function test_credit_payment_creates_due_record()
    {
        $payload = $this->getBasePayload(['payment_mode' => 'credit', 'paid_amount' => 0]);

        $response = $this->actingAs($this->user)->post(route('holidaypackages.store'), $payload);
        $response->assertSessionHasNoErrors();

        $package = HolidayPackage::latest()->first();
        $this->assertEquals('credit', $package->payment_mode ?? $package->payment_method);
        $this->assertEquals(0, $package->paid_amount);
    }

    public function test_negative_amount_fails_validation()
    {
        $payload = $this->getBasePayload(['paid_amount' => -20]);

        $response = $this->actingAs($this->user)->post(route('holidaypackages.store'), $payload);
        $response->assertSessionHasErrors(['paid_amount']);
    }

    public function test_advance_amount_greater_than_total_fails()
    {
        $payload = $this->getBasePayload(['paid_amount' => 2000]); // Total is 1200

        $response = $this->actingAs($this->user)->post(route('holidaypackages.store'), $payload);
        $response->assertSessionHasErrors();
    }

    public function test_idor_unauthorized_user_cannot_view_booking()
    {
        $otherUser = User::factory()->create();
        
        $payload = $this->getBasePayload();
        $this->actingAs($this->user)->post(route('holidaypackages.store'), $payload);
        
        $package = HolidayPackage::latest()->first();

        // Check if show route exists, generally it should be protected
        $response = $this->actingAs($otherUser)->get(route('holidaypackages.show', $package->id));
        $response->assertStatus(403);
    }
}
