<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$a = \App\Models\SalesVisaApplicant::find(4);
echo json_encode([
    'id' => $a->id,
    'amount' => (float)$a->amount,
    'paid_amount' => (float)($a->paid_amount ?? 0),
    'unpaid_amount' => (float)($a->unpaid_amount ?? 0),
    'payment_method' => $a->payment_method
]);
