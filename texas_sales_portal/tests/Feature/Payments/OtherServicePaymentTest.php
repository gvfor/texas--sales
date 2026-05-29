<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use App\Models\Head;
use App\Models\OtherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtherServicePaymentTest extends TestCase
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
        
        // Needed for foreign key if active
        // \App\Models\ServiceList::factory()->create(['name' => 'Test Service']);
    }

    protected function getBasePayload($overrides = [])
    {
        return array_merge([
            'client_type' => 'customer',
            'head_id' => $this->head->id,
            'is_inhouse' => '1',
            'name' => 'Test Other',
            'service_name' => 'Test Service',
            'expected_supplier_cost' => 20,
            'amount' => 30,
            'payment_method' => 'cash',
            'status' => 'pending',
            'paid_amount' => 30,
        ], $overrides);
    }

    public function test_cash_full_payment_is_successful()
    {
        $payload = $this->getBasePayload(['payment_method' => 'cash', 'paid_amount' => 30]);

        $response = $this->actingAs($this->user)->post(route('other-services.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $service = OtherService::latest()->first();
        $this->assertEquals('cash', $service->payment_method);
        $this->assertEquals(30, $service->paid_amount); 
    }

    public function test_cash_advance_payment_is_partial()
    {
        $payload = $this->getBasePayload(['payment_method' => 'cash', 'paid_amount' => 10]);

        $response = $this->actingAs($this->user)->post(route('other-services.store'), $payload);
        $response->assertSessionHasNoErrors();

        $service = OtherService::latest()->first();
        $this->assertEquals(10, $service->paid_amount);
    }

    public function test_online_payment_requires_bank_id()
    {
        $payload = $this->getBasePayload(['payment_method' => 'online', 'bank_id' => null]);

        $response = $this->actingAs($this->user)->post(route('other-services.store'), $payload);
        $response->assertSessionHasErrors(['bank_id']);
    }

    public function test_online_full_payment_with_bank_id_succeeds()
    {
        $payload = $this->getBasePayload([
            'payment_method' => 'online', 
            'bank_id' => 1, 
            'bank_name' => 'NBB Bank'
        ]);

        $response = $this->actingAs($this->user)->post(route('other-services.store'), $payload);
        $response->assertSessionHasNoErrors();

        $service = OtherService::latest()->first();
        $this->assertEquals('online', $service->payment_method);
    }

    public function test_wallet_full_payment_deducts_balance()
    {
        $initialWallet = $this->head->wallet;
        $payload = $this->getBasePayload(['payment_method' => 'wallet', 'paid_amount' => 30]);

        $response = $this->actingAs($this->user)->post(route('other-services.store'), $payload);
        $response->assertSessionHasNoErrors();

        $this->head->refresh();
        $this->assertEquals($initialWallet - 30, $this->head->wallet);
    }

    public function test_wallet_payment_with_insufficient_balance_fails()
    {
        $this->head->update(['wallet' => 15]); // Total is 30
        $payload = $this->getBasePayload(['payment_method' => 'wallet', 'paid_amount' => 30]);

        $response = $this->actingAs($this->user)->post(route('other-services.store'), $payload);
        $response->assertSessionHasErrors();
        $this->head->refresh();
        $this->assertEquals(15, $this->head->wallet); 
    }

    public function test_credit_payment_creates_due_record()
    {
        // For credit, paid_amount should ideally be 0
        $payload = $this->getBasePayload(['payment_method' => 'credit', 'paid_amount' => 0]);

        $response = $this->actingAs($this->user)->post(route('other-services.store'), $payload);
        $response->assertSessionHasNoErrors();

        $service = OtherService::latest()->first();
        $this->assertEquals('credit', $service->payment_method);
        $this->assertEquals(0, $service->paid_amount);
    }

    public function test_negative_amount_fails_validation()
    {
        $payload = $this->getBasePayload(['paid_amount' => -20]);

        $response = $this->actingAs($this->user)->post(route('other-services.store'), $payload);
        // Sometimes Laravel validation doesn't explicitly catch this unless configured, but we enforce it
        $response->assertSessionHasErrors(['paid_amount']);
    }

    public function test_advance_amount_greater_than_total_fails()
    {
        $payload = $this->getBasePayload(['paid_amount' => 50]); // Total is 30

        $response = $this->actingAs($this->user)->post(route('other-services.store'), $payload);
        $response->assertSessionHasErrors();
    }

    public function test_idor_unauthorized_user_cannot_view_booking()
    {
        $otherUser = User::factory()->create();
        
        $payload = $this->getBasePayload();
        $this->actingAs($this->user)->post(route('other-services.store'), $payload);
        
        $service = OtherService::latest()->first();

        $response = $this->actingAs($otherUser)->get(route('other-services.show', $service->id));
        $response->assertStatus(403);
    }
}
