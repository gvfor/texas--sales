<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Head;
use App\Models\FlightBooking;

try {
    echo "Creating User...\n";
    $user = User::first(); 
    if (!$user) {
        $user = User::factory()->create();
    }
    auth()->login($user);
    echo "User found: {$user->id}\n";

    echo "Creating Head...\n";
    $head = Head::create([
        'first_name' => 'Debug',
        'last_name' => 'Head',
        'mobile_no' => '12345678',
        'status' => 'active',
        'created_by' => $user->id,
        'balance' => 0,
        'type' => 'individual', 
        'email' => 'debug@head.com',
        'address' => 'Debug Address',
        'nationality' => 'Debug',
    ]);
    echo "Head created: {$head->id}\n";

    echo "Creating FlightBooking...\n";
    $booking = FlightBooking::create([
        'user_id' => $user->id,
        'client_type' => 'customer',
        'from_location' => 'A',
        'to_location' => 'B',
        'payment_method' => 'cash',
        'care_of' => $head->name, 
        'payment_status' => 'pending',
        'processing_status' => 'pending',
    ]);
    echo "FlightBooking created: {$booking->id}\n";
    
    echo "Creating Passenger...\n";
    $pax = $booking->passengers()->create([
        'passenger_name' => 'Test Pax',
        'amount' => 100,
        'supplier_id' => 999,
        'supplier_name' => 'Debug Supplier',
        'expected_supplier_cost' => 50,
        'is_inhouse' => 0,
        'profit' => 50,
        'prefix' => 'Mr',
    ]);
    
    echo "Passenger created: {$pax->id}, Supplier Name: {$pax->supplier_name}\n";

} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
