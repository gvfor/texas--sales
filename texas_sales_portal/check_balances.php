<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$checks = [
    'flights' => [ \App\Models\FlightBooking::class, 5 ],
    'visas' => [ \App\Models\SalesVisaApplicant::class, 7 ],
    'holidays' => [ \App\Models\HolidayPackage::class, 4 ],
    'vfs' => [ \App\Models\VfsAppointment::class, 3 ],
    'hotels' => [ \App\Models\HotelBooking::class, 4 ],
    'transportations' => [ \App\Models\Transportation::class, 4 ],
    'others' => [ \App\Models\OtherService::class, 4 ]
];

$results = [];

foreach ($checks as $service => $info) {
    if (!class_exists($info[0])) continue;
    $booking = $info[0]::find($info[1]);
    if (!$booking) {
         $results[$service] = ['status' => 'Not found'];
         continue;
    }

    $advance = (float)($booking->advance_paid_amount ?? ($booking->paid_amount ?? 0));
    $balance = (float)($booking->balance_amount ?? 0);
    $status = $booking->payment_status ?? ($booking->status ?? 'N/A');
    
    $receiptsSuccess = \App\Models\Receipt::where('service', $service)
                        ->where('booking_id', $info[1])
                        ->where('status', 'success')
                        ->sum('amount');
    
    $results[$service] = [
        'advance' => $advance,
        'balance' => $balance,
        'status' => $status,
        'receipts_success' => (float)$receiptsSuccess,
    ];
}
file_put_contents('balances2.json', json_encode($results, JSON_PRETTY_PRINT));
