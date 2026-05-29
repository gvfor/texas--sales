<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DuskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        User::unguard();

        // 1. Salesman User
        User::updateOrCreate(
            ['email' => 'sales@test.com'],
            [
                'name' => 'Test Salesman',
                'password' => Hash::make('password'),
                'user_type' => 'Salesman',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 2. Accounts User (Master Accountant)
        User::updateOrCreate(
            ['email' => 'accounts@test.com'],
            [
                'name' => 'Test Accountant',
                'password' => Hash::make('password'),
                'user_type' => 'Accounts', // Some systems use 'Accounts', others use 'Master Accountant'
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 3. Operations User
        User::updateOrCreate(
            ['email' => 'admin@test.com'],
            [
                'name' => 'Test Admin',
                'password' => Hash::make('password'),
                'user_type' => 'Operations',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 4. Test Head for Bookings
        $salesman = User::where('email', 'sales@test.com')->first();
        \App\Models\Head::updateOrCreate(
            ['email' => 'head@test.com'],
            [
                'first_name' => 'Default',
                'last_name' => 'Head',
                'mobile_no' => '99999999',
                'type' => 'customer',
                'nationality' => 'Bahrain',
                'status' => 'active',
                'wallet' => 1000.000,
                'created_by' => $salesman ? $salesman->id : null,
            ]
        );
        
        User::reguard();

        echo "DuskSeeder: Test users created successfully.\n";
    }
}
