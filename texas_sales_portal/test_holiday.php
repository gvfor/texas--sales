<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$booking = \App\Models\HolidayPackage::find(4);
if ($booking) {
    echo "Before: Advance: ".$booking->advance_paid_amount." Balance: ".$booking->balance_amount."\n";
    $booking->advance_paid_amount = 500;
    $booking->balance_amount = 0;
    $booking->status = 'success'; // intentional dynamic assign
    $booking->save();
    echo "After save(), fetching fresh...\n";
    
    $fresh = \App\Models\HolidayPackage::find(4);
    echo "Fresh: Advance: ".$fresh->advance_paid_amount." Balance: ".$fresh->balance_amount."\n";
} else {
    echo "Not found.\n";
}
