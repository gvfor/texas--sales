<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Head;
use App\Models\FlightBooking;
use App\Models\SalesVisaApplicant;
use App\Models\HotelBooking;
use App\Models\Transportation;
use App\Models\OtherService;
use App\Models\HolidayPackage;
use App\Models\VfsAppointment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SupplierNameSavingTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $head;
    protected $headName;
    protected $supplierId = 999;
    protected $supplierName = 'Test Supplier ABC';

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        // Create a Head for 'care_of' field
        $this->head = Head::factory()->create([
            'first_name' => 'Test',
            'last_name' => 'Head',
            'mobile_no' => '12345678',
            'email' => 'testhead@example.com',
            'nationality' => 'Bahraini',
            'status' => 'active',
            'created_by' => $this->user->id,
            'balance' => 0,
        ]);
        $this->headName = $this->head->name;
        
        \Illuminate\Support\Facades\DB::listen(function ($query) {
            echo "QUERY: " . $query->sql . "\n";
            echo "BINDINGS: " . json_encode($query->bindings) . "\n";
        });
        
        $this->withoutExceptionHandling();
    }

    public function test_flight_booking_saves_supplier_name()
    {
        $response = $this->post(route('flight-bookings.store'), [
            'client_type' => 'customer',
            'care_of' => $this->headName,
            'is_inhouse' => '0',
            'supplier_id' => $this->supplierId,
            'supplier_name' => $this->supplierName,
            'from_location' => 'JFK',
            'to_location' => 'LHR',
            'payment_method' => 'cash',
            'passengers' => [
                [
                    'prefix' => 'Mr',
                    'passenger_name' => 'Test Pax',
                    'expected_supplier_cost' => 100,
                    'amount' => 150,
                ]
            ],
            'paid_amount' => 0,
            'order_status' => 'success',
        ]);

        $response->assertRedirect(route('flight-bookings.index'));
        $response->assertSessionHas('success');

        $booking = FlightBooking::latest()->first();
        $this->assertNotNull($booking);
        
        $passenger = $booking->passengers()->first();
        $this->assertNotNull($passenger);
        $this->assertEquals($this->supplierId, $passenger->supplier_id);
        $this->assertEquals($this->supplierName, $passenger->supplier_name);
    }

    public function test_visa_application_saves_supplier_name()
    {
        $response = $this->post(route('visa-applications.store'), [
            'country_id' => 1,
            'visa_pack_id' => 1,
            'client_type' => 'customer',
            'care_of' => $this->headName,
            'is_inhouse' => '0',
            'supplier_id' => $this->supplierId,
            'supplier_name' => $this->supplierName,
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
                    'paid_amount' => 0,
                ]
            ],
            'payment_method' => 'cash',
            'paid_amount' => 0,
        ]);
        
        // Wait, VisaApplicationController might be different structure. 
        // It uses VisaApiService. 
        // Let's check logic briefly or just try. 
        // If it fails, I'll debug. 
        
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('visa-applications.index'));
        
        $applicant = SalesVisaApplicant::latest()->first();
        $this->assertNotNull($applicant);
        $this->assertEquals($this->supplierId, $applicant->supplier_id);
        $this->assertEquals($this->supplierName, $applicant->supplier_name);
    }

    public function test_hotel_booking_saves_supplier_name()
    {
        $response = $this->post(route('hotel-bookings.store'), [
            'client_type' => 'customer',
            'care_of' => $this->headName,
            'is_inhouse' => '0', 
            'supplier_id' => $this->supplierId,
            'supplier_name' => $this->supplierName,
            'guest_name' => 'Test Guest',
            'check_in_date' => now()->addDays(1)->format('Y-m-d'),
            'days' => 2,
            'country' => 'UAE',
            'amount' => 500,
            'expected_supplier_cost' => 400,
            'payment_method' => 'cash',
            'order_status' => 'pending',
            'paid_amount' => 0,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('hotel-bookings.index'));

        $booking = HotelBooking::latest()->first();
        $this->assertNotNull($booking);
        $this->assertEquals($this->supplierId, $booking->supplier_id);
        $this->assertEquals($this->supplierName, $booking->supplier_name);
    }

    public function test_transportation_saves_supplier_name()
    {
        $response = $this->post(route('transportations.store'), [
            'client_type' => 'customer',
            'care_of' => $this->headName,
            'is_inhouse' => '0',
            'supplier_id' => $this->supplierId,
            'supplier_name' => $this->supplierName,
            'name' => 'Test Trans',
            'pickup' => 'Hotel',
            'drop' => 'Airport',
            'drop_date' => now()->addDays(2)->format('Y-m-d'),
            'drop_time' => '12:00',
            'expected_supplier_cost' => 50,
            'amount' => 80,
            'payment_method' => 'cash',
            'paid_amount' => 0,
        ]);

        $response->assertRedirect(route('transportations.index'));
        
        $transport = Transportation::latest()->first();
        $this->assertNotNull($transport);
        $this->assertEquals($this->supplierId, $transport->supplier_id);
        $this->assertEquals($this->supplierName, $transport->supplier_name);
    }

    public function test_other_service_saves_supplier_name()
    {
        $response = $this->post(route('other-services.store'), [
            'client_type' => 'customer',
            'head_id' => $this->head->id, // field name is head_id in view
            'is_inhouse' => '0',
            'supplier_id' => $this->supplierId,
            'supplier_name' => $this->supplierName,
            'name' => 'Test Other',
            'service_name' => 'Test Service',
            'expected_supplier_cost' => 20,
            'amount' => 30,
            'payment_method' => 'cash',
            'status' => 'pending',
            'paid_amount' => 0,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('other-services.index'));

        $service = OtherService::latest()->first();
        $this->assertNotNull($service);
        $this->assertEquals($this->supplierId, $service->supplier_id);
        $this->assertEquals($this->supplierName, $service->supplier_name);
    }

    public function test_holiday_package_saves_supplier_name()
    {
        $response = $this->post(route('holidaypackages.store'), [
            'client_type' => 'customer',
            'head_id' => $this->head->id,
            'is_inhouse' => '0',
            'supplier_id' => $this->supplierId,
            'supplier_name' => $this->supplierName,
            'prefix' => 'Mr',
            'passenger_name' => 'Test Hol',
            'expected_supplier_cost' => 1000,
            'amount' => 1200,
            'days' => 5,
            'country' => 'UK',
            'payment_mode' => 'cash', // payment_mode in view
            'paid_amount' => 0,
        ]);

        $response->assertRedirect(route('holidaypackages')); // Redirects to holidaypackages (index)

        $package = HolidayPackage::latest()->first();
        $this->assertNotNull($package);
        $this->assertEquals($this->supplierId, $package->supplier_id);
        $this->assertEquals($this->supplierName, $package->supplier_name);
    }

    public function test_vfs_appointment_saves_supplier_name()
    {
        $response = $this->post(route('vfsappointments.store'), [
            'client_type' => 'customer',
            'head_id' => $this->head->id,
            'is_inhouse' => '0',
            'supplier_id' => $this->supplierId,
            'supplier_name' => $this->supplierName,
            'prefix' => 'Mr',
            'name' => 'Test VFS',
            'expected_supplier_cost' => 40,
            'amount' => 60,
            'country' => 'UK',
            'visa_type' => 'other',
            'payment_mode' => 'cash',
            'paid_amount' => 0,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('vfsappointments'));

        $appointment = VfsAppointment::latest()->first();
        $this->assertNotNull($appointment);
        $this->assertEquals($this->supplierId, $appointment->supplier_id);
        $this->assertEquals($this->supplierName, $appointment->supplier_name);
    }
}
