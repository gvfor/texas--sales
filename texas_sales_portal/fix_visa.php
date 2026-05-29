<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$booking = \App\Models\SalesVisaApplicant::find(7);
if ($booking) {
    if ($booking->balance_amount > 0) {
        $booking->advance_paid_amount = (float)$booking->advance_paid_amount + 20;
        $booking->balance_amount = max(0, (float)$booking->balance_amount - 20);
        $booking->payment_status = 'success';
        $booking->save();
        echo "Fixed Visa Application 7.\n";
    } else {
        echo "Already 0 balance.\n";
    }
} else {
    echo "Visa Application 7 not found.\n";
}
