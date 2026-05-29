<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use App\Models\Head;
use App\Models\VfsAppointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VfsAppointmentPaymentTest extends TestCase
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
        
        // \App\Models\Country::factory()->create(['id' => 1]);
    }

    protected function getBasePayload($overrides = [])
    {
        return array_merge([
            'client_type' => 'customer',
            'head_id' => $this->head->id,
            'is_inhouse' => '1',
            'prefix' => 'Mr',
            'name' => 'Test VFS',
            'expected_supplier_cost' => 40,
            'amount' => 60,
            'country' => 'UK',
            'visa_type' => 'other',
            'payment_mode' => 'cash',
            'paid_amount' => 60,
        ], $overrides);
    }

    public function test_cash_full_payment_is_successful()
    {
        $payload = $this->getBasePayload(['payment_mode' => 'cash', 'paid_amount' => 60]);

        $response = $this->actingAs($this->user)->post(route('vfsappointments.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $app = VfsAppointment::latest()->first();
        $this->assertEquals('cash', $app->payment_mode ?? $app->payment_method);
        $this->assertEquals(60, $app->paid_amount); 
    }

    public function test_cash_advance_payment_is_partial()
    {
        $payload = $this->getBasePayload(['payment_mode' => 'cash', 'paid_amount' => 20]);

        $response = $this->actingAs($this->user)->post(route('vfsappointments.store'), $payload);
        $response->assertSessionHasNoErrors();

        $app = VfsAppointment::latest()->first();
        $this->assertEquals(20, $app->paid_amount);
    }

    public function test_online_payment_requires_bank_id()
    {
        $payload = $this->getBasePayload(['payment_mode' => 'online', 'bank_id' => null]);

        $response = $this->actingAs($this->user)->post(route('vfsappointments.store'), $payload);
        $response->assertSessionHasErrors(['bank_id']);
    }

    public function test_online_full_payment_with_bank_id_succeeds()
    {
        $payload = $this->getBasePayload([
            'payment_mode' => 'online', 
            'bank_id' => 1, 
            'bank_name' => 'NBB Bank'
        ]);

        $response = $this->actingAs($this->user)->post(route('vfsappointments.store'), $payload);
        $response->assertSessionHasNoErrors();

        $app = VfsAppointment::latest()->first();
        $this->assertEquals('online', $app->payment_mode ?? $app->payment_method);
    }

    public function test_wallet_full_payment_deducts_balance()
    {
        $initialWallet = $this->head->wallet;
        $payload = $this->getBasePayload(['payment_mode' => 'wallet', 'paid_amount' => 60]);

        $response = $this->actingAs($this->user)->post(route('vfsappointments.store'), $payload);
        $response->assertSessionHasNoErrors();

        $this->head->refresh();
        $this->assertEquals($initialWallet - 60, $this->head->wallet);
    }

    public function test_wallet_payment_with_insufficient_balance_fails()
    {
        $this->head->update(['wallet' => 10]); // Total is 60
        $payload = $this->getBasePayload(['payment_mode' => 'wallet', 'paid_amount' => 60]);

        $response = $this->actingAs($this->user)->post(route('vfsappointments.store'), $payload);
        $response->assertSessionHasErrors();
        $this->head->refresh();
        $this->assertEquals(10, $this->head->wallet); 
    }

    public function test_credit_payment_creates_due_record()
    {
        $payload = $this->getBasePayload(['payment_mode' => 'credit', 'paid_amount' => 0]);

        $response = $this->actingAs($this->user)->post(route('vfsappointments.store'), $payload);
        $response->assertSessionHasNoErrors();

        $app = VfsAppointment::latest()->first();
        $this->assertEquals('credit', $app->payment_mode ?? $app->payment_method);
        $this->assertEquals(0, $app->paid_amount);
    }

    public function test_negative_amount_fails_validation()
    {
        $payload = $this->getBasePayload(['paid_amount' => -10]);

        $response = $this->actingAs($this->user)->post(route('vfsappointments.store'), $payload);
        $response->assertSessionHasErrors(['paid_amount']);
    }

    public function test_advance_amount_greater_than_total_fails()
    {
        $payload = $this->getBasePayload(['paid_amount' => 100]); // Total is 60

        $response = $this->actingAs($this->user)->post(route('vfsappointments.store'), $payload);
        $response->assertSessionHasErrors();
    }

    public function test_idor_unauthorized_user_cannot_view_booking()
    {
        $otherUser = User::factory()->create();
        
        $payload = $this->getBasePayload();
        $this->actingAs($this->user)->post(route('vfsappointments.store'), $payload);
        
        $app = VfsAppointment::latest()->first();

        // Verify IDOR check
        $response = $this->actingAs($otherUser)->get(route('vfsappointments.show', $app->id));
        $response->assertStatus(403);
    }
}
