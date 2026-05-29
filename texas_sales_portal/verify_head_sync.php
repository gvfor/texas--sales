<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Head;
use App\Models\HeadLedger;
use App\Models\SalesVisaApplication;
use App\Models\SalesVisaApplicant;
use App\Services\VisaApiService;
use App\Services\BookingPaymentService;

$headId = 10;
$agentId = 3; // AGT-003

$head = Head::find($headId);
if (!$head) {
    echo "Head ID 10 not found\n";
    exit;
}

echo "Initial Balance for Head 10: " . $head->balance_amount . "\n";
echo "Initial Ledger Count: " . HeadLedger::where('head_id', $headId)->count() . "\n";

// Use VisaApiService to create an agent application
$visaService = app(VisaApiService::class);
$data = [
    'country_id' => 1,
    'visa_pack_id' => 1,
    'client_type' => 'agent',
    'agent_id' => $agentId,
    'payment_method' => 'credit',
    'amount' => 100,
    'paid_amount' => 0,
    'applicants' => [
        [
            'f_name' => 'Test',
            'l_name' => 'Agent Booking',
            'passport_no' => 'T' . time(),
            'nationality' => 'Bahrain',
            'email_id' => 'test@agent.com',
            'contact_no' => '12345678',
            'amount' => 100,
            'paid_amount' => 0,
            'payment_method' => 'credit'
        ]
    ]
];

echo "Creating agent visa application...\n";
$result = $visaService->createApplication($data);

if ($result['success']) {
    echo "Application created successfully!\n";
    
    // Check ledger
    $latestLedger = HeadLedger::where('head_id', $headId)->latest()->first();
    if ($latestLedger) {
        echo "Latest Ledger Entry: " . $latestLedger->description . " | Debit: " . $latestLedger->debit . "\n";
    } else {
        echo "No ledger entry found!\n";
    }
    
    // Sync balance
    app(BookingPaymentService::class)->syncHeadBalance($headId);
    $head->refresh();
    echo "New Balance for Head 10: " . $head->balance_amount . "\n";
    
    if ($head->balance_amount > 0) {
        echo "SUCCESS: Agent booking correctly reflected in Head totals.\n";
    } else {
        echo "FAILURE: Head balance still zero.\n";
    }
} else {
    echo "Failed to create application: " . ($result['message'] ?? 'Unknown error') . "\n";
}
