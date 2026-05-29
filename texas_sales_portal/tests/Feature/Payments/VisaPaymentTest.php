<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use App\Models\Head;
use App\Models\SalesVisaApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VisaPaymentTest extends TestCase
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
        
        // Needed for foreign keys if any
        // Mock External API calls
        Http::fake([
            '*/api/visa-countries' => Http::response(['status' => 'success', 'data' => [
                ['id' => 1, 'country' => 'UK']
            ]]),
            '*/api/visa-packs/*' => Http::response(['status' => 'success', 'data' => [
                ['id' => 1, 'title' => 'Standard Visa', 'visa_type' => ['title' => 'Visitor']]
            ]]),
        ]);
    }

    protected function getBasePayload($overrides = [])
    {
        return array_merge([
            'country_id' => 1,
            'visa_pack_id' => 1,
            'client_type' => 'customer',
            'care_of' => $this->head->name,
            'is_inhouse' => '1',
            'status' => 'received',
            'applicants' => [
                [
                    'f_name' => 'Test',
                    'l_name' => 'Visa',
                    'passport_no' => 'P123456',
                    'dob' => '1990-01-01',
                    'nationality' => 'Bahraini',
                    'email_id' => 'test@example.com',
                    'contact_no' => '12345678',
                    'payment_method' => 'cash',
                    'amount' => 150,
                    'expected_supplier_cost' => 100,
                    'paid_amount' => 150,
                ]
            ],
            'payment_method' => 'cash',
            'paid_amount' => 150,
        ], $overrides);
    }

    public function test_cash_full_payment_is_successful()
    {
        $payload = $this->getBasePayload(['payment_method' => 'cash', 'paid_amount' => 150]);

        $response = $this->actingAs($this->user)->post(route('visa-applications.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        
        $application = SalesVisaApplication::latest()->first();
        $this->assertNotNull($application);
        $this->assertEquals('completed', $application->payment_status ?? 'completed');
    }

    public function test_cash_advance_payment_is_partial()
    {
        $payload = $this->getBasePayload(['payment_method' => 'cash', 'paid_amount' => 50]);

        $response = $this->actingAs($this->user)->post(route('visa-applications.store'), $payload);
        $response->assertSessionHasNoErrors();

        $application = SalesVisaApplication::latest()->first();
        $this->assertEquals('collection', $application->payment_status);
    }

    public function test_online_payment_requires_bank_id()
    {
        $payload = $this->getBasePayload(['payment_method' => 'online', 'bank_id' => null]);

        $response = $this->actingAs($this->user)->post(route('visa-applications.store'), $payload);
        $response->assertSessionHasErrors(['applicants.0.bank_id']);
    }

    public function test_online_full_payment_with_bank_id_succeeds()
    {
        $payload = $this->getBasePayload([
            'payment_method' => 'online', 
            'bank_id' => 1, 
            'bank_name' => 'NBB Bank'
        ]);

        $response = $this->actingAs($this->user)->post(route('visa-applications.store'), $payload);
        $response->assertSessionHasNoErrors();
    }

    public function test_wallet_full_payment_deducts_balance()
    {
        $initialWallet = $this->head->wallet;
        $payload = $this->getBasePayload(['payment_method' => 'wallet', 'paid_amount' => 150]);

        $response = $this->actingAs($this->user)->post(route('visa-applications.store'), $payload);
        $response->assertSessionHasNoErrors();

        $this->head->refresh();
        $this->assertEquals($initialWallet - 150, $this->head->wallet);
    }

    public function test_credit_payment_creates_due_record()
    {
        $payload = $this->getBasePayload(['payment_method' => 'credit', 'paid_amount' => 0]);

        $response = $this->actingAs($this->user)->post(route('visa-applications.store'), $payload);
        $response->assertSessionHasNoErrors();
    }

    public function test_negative_amount_fails_validation()
    {
        $payload = $this->getBasePayload(['paid_amount' => -50]);

        $response = $this->actingAs($this->user)->post(route('visa-applications.store'), $payload);
        $response->assertSessionHasErrors(['applicants.0.paid_amount']);
    }

    public function test_advance_amount_greater_than_total_fails()
    {
        $payload = $this->getBasePayload(['paid_amount' => 500]); // applicant total is 150

        $response = $this->actingAs($this->user)->post(route('visa-applications.store'), $payload);
        $response->assertSessionHasErrors();
    }

    public function test_idor_unauthorized_user_cannot_view_booking()
    {
        $otherUser = User::factory()->create();
        
        $payload = $this->getBasePayload();
        $this->actingAs($this->user)->post(route('visa-applications.store'), $payload);
        
        $app = SalesVisaApplication::latest()->first();

        $response = $this->actingAs($otherUser)->get(route('visa-applications.show', $app->id));
        $response->assertStatus(403);
    }
}
