<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\Transportation;
use App\Models\OtherService;
use App\Models\HolidayPackage;
use App\Models\SalesVisaApplication;
use App\Models\VfsAppointment;
use App\Models\User;
use App\Models\Head;
use Carbon\Carbon;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user = User::where('email', 'sales@test.com')->first() ?? User::inRandomOrder()->first();
        if (!$user) {
            $user = User::factory()->create(['user_type' => 'Salesman']);
        }

        $head = Head::first();

        $faker = \Faker\Factory::create();

        // 1. FlightBookings
        for ($i = 0; $i < 5; $i++) {
            FlightBooking::create([
                'user_id' => $user->id,
                'client_type' => 'customer',
                'agent' => null,
                'care_of' => null,
                'supplier' => substr($faker->company, 0, 50),
                'from_location' => $faker->city,
                'to_location' => $faker->city,
                'payment_method' => 'cash',
                'payment_status' => 'success',
                'payment_reference' => $faker->uuid,
                'processing_status' => 'completed',
                'paid_amount' => $faker->randomFloat(3, 100, 500),
            ]);
        }

        // 2. HotelBookings
        for ($i = 0; $i < 5; $i++) {
            HotelBooking::create([
                'user_id' => $user->id,
                'prefix' => 'Mr.',
                'guest_name' => $faker->name,
                'client_type' => 'customer',
                'agent' => null,
                'care_of' => null,
                'supplier' => substr($faker->company, 0, 50),
                'supplier_cost' => $faker->randomFloat(3, 50, 200),
                'is_inhouse' => false,
                'country' => $faker->country,
                'days' => $faker->numberBetween(1, 14),
                'check_in_date' => Carbon::now()->addDays($faker->numberBetween(1, 30)),
                'amount' => $faker->randomFloat(3, 100, 300),
                'profit' => $faker->randomFloat(3, 10, 50),
                'payment_method' => 'cash',
                'payment_status' => 'success',
                'processing_status' => 'completed',
                'paid_amount' => $faker->randomFloat(3, 100, 300),
            ]);
        }

        // 3. Transportations
        for ($i = 0; $i < 5; $i++) {
            Transportation::create([
                'created_by' => $user->id,
                'prefix' => 'Mr.',
                'care_of' => substr($faker->name, 0, 50),
                'agent' => null,
                'supplier' => substr($faker->company, 0, 50),
                'supplier_cost' => $faker->randomFloat(3, 20, 100),
                'is_inhouse' => false,
                'profit' => $faker->randomFloat(3, 10, 30),
                'pickup' => substr($faker->streetAddress, 0, 50),
                'drop' => substr($faker->streetAddress, 0, 50),
                'drop_date' => Carbon::now()->addDays($faker->numberBetween(1, 10)),
                'drop_time' => current(explode(' ', $faker->time('H:i:s'))),
                'amount' => $faker->randomFloat(3, 50, 150),
                'payment_method' => 'cash',
                'vehicle' => 'SUV',
                'payment_status' => 'success',
                'processing_status' => 'completed',
                'paid_amount' => $faker->randomFloat(3, 50, 150),
            ]);
        }

        // 4. OtherServices
        for ($i = 0; $i < 5; $i++) {
            OtherService::create([
                'created_by' => $user->id,
                'prefix' => 'Mr.',
                'care_of' => substr($faker->name, 0, 50),
                'agent' => null,
                'supplier' => substr($faker->company, 0, 50),
                'supplier_cost' => $faker->randomFloat(3, 10, 50),
                'is_inhouse' => false,
                'profit' => $faker->randomFloat(3, 5, 20),
                'service_name' => substr($faker->word, 0, 50),
                'narration' => substr($faker->sentence, 0, 100),
                'amount' => $faker->randomFloat(3, 30, 80),
                'payment_method' => 'cash',
                'payment_status' => 'success',
                'processing_status' => 'completed',
                'paid_amount' => $faker->randomFloat(3, 30, 80),
            ]);
        }

        // 5. HolidayPackages
        for ($i = 0; $i < 5; $i++) {
            HolidayPackage::create([
                'created_by' => $user->id,
                'client_type' => 'customer',
                'agent' => null,
                'head_id' => $head ? $head->id : null,
                'prefix' => 'Mr.',
                'passenger_name' => substr($faker->name, 0, 50),
                'supplier' => substr($faker->company, 0, 50),
                'country' => substr($faker->country, 0, 50),
                'days' => $faker->numberBetween(3, 10),
                'amount' => $faker->randomFloat(3, 300, 1000),
                'payment_mode' => 'cash',
                'payment_status' => 'success',
                'processing_status' => 'completed',
                'supplier_cost' => $faker->randomFloat(3, 200, 800),
                'is_inhouse' => false,
                'profit' => $faker->randomFloat(3, 50, 200),
                'paid_amount' => $faker->randomFloat(3, 300, 1000),
            ]);
        }

        // 6. SalesVisaApplications
        for ($i = 0; $i < 5; $i++) {
            SalesVisaApplication::create([
                'country_id' => $faker->numberBetween(1, 10),
                'visa_pack_id' => $faker->numberBetween(1, 5),
                'visa_pack_name' => 'Tourist Visa Pack',
                'user_id' => $user->id,
                'supplier' => substr($faker->company, 0, 50),
                'payment_status' => 'success',
                'processing_status' => 'completed',
                'client_type' => 'customer',
                'paid_amount' => $faker->randomFloat(3, 50, 150),
            ]);
        }

        // 7. VfsAppointments
        for ($i = 0; $i < 5; $i++) {
            VfsAppointment::create([
                'created_by' => $user->id,
                'client_type' => 'customer',
                'agent' => null,
                'head_id' => $head ? $head->id : null,
                'prefix' => 'Mr.',
                'name' => substr($faker->name, 0, 50),
                'supplier' => substr($faker->company, 0, 50),
                'country' => substr($faker->country, 0, 50),
                'visa_type' => 'Tourist',
                'amount' => $faker->randomFloat(3, 20, 100),
                'payment_mode' => 'cash',
                'payment_status' => 'success',
                'processing_status' => 'completed',
                'supplier_cost' => $faker->randomFloat(3, 10, 80),
                'is_inhouse' => false,
                'profit' => $faker->randomFloat(3, 5, 20),
                'paid_amount' => $faker->randomFloat(3, 20, 100),
            ]);
        }

        echo "Seeded 5 applications for all 7 services successfully.\n";
    }
}
