<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Head;
use App\Models\SalesVisaApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Services\VisaApiService;
use App\Services\AccountsApiService;
use Mockery;

class VisaApplicationTest extends TestCase
{
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Mock Services to avoid external API calls
        $this->instance(
            VisaApiService::class,
            Mockery::mock(VisaApiService::class, function ($mock) {
                $mock->shouldReceive('getCountries')->andReturn([
                    ['id' => 1, 'country' => 'Test Country']
                ]);
                 $mock->shouldReceive('createApplication')->andReturn(['success' => true]);
            })
        );

        $this->instance(
            AccountsApiService::class,
            Mockery::mock(AccountsApiService::class, function ($mock) {
                $mock->shouldReceive('getAgents')->andReturn([]);
            })
        );
    }

    public function test_dob_is_required_for_visa_application()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post(route('visa-applications.store'), [
            'country_id' => 1,
            'visa_pack_id' => 1,
            'client_type' => 'customer',
            'is_inhouse' => 1,
            'applicants' => [
                [
                    'f_name' => 'John',
                    'l_name' => 'Doe',
                    'passport_no' => 'A1234567',
                    // 'dob' => '1990-01-01', // Missing DOB
                    'nationality' => 'US',
                    'amount' => 100,
                    'expected_supplier_cost' => 80,
                    'email_id' => 'john@example.com',
                    'contact_no' => '1234567890',
                    'payment_method' => 'cash',
                ]
            ]
        ]);

        $response->assertSessionHasErrors(['applicants.0.dob']);
    }

    public function test_valid_visa_application_can_be_submitted()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post(route('visa-applications.store'), [
            'country_id' => 1,
            'visa_pack_id' => 1,
            'client_type' => 'customer',
            'is_inhouse' => 1,
            'applicants' => [
                [
                    'f_name' => 'John',
                    'l_name' => 'Doe',
                    'passport_no' => 'A1234567',
                    'dob' => '1990-01-01',
                    'nationality' => 'US',
                    'amount' => 100,
                    'expected_supplier_cost' => 80,
                    'email_id' => 'john@example.com',
                    'contact_no' => '1234567890',
                    'payment_method' => 'cash',
                ]
            ]
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('visa-applications.index'));
    }
}
