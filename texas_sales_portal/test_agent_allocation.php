<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\SalesVisaApplicant;
use App\Models\Receipt;
use App\Services\BookingPaymentService;

// Find an agent with outstanding visa applicants
$agentId = 9; // Based on previous checks
$applicants = SalesVisaApplicant::whereHas('application', function($q) use ($agentId) {
    $q->where('agent_id', $agentId);
})->where('balance_amount', '>', 0)->oldest()->get();

if ($applicants->count() > 0) {
    echo "Found " . $applicants->count() . " outstanding applicants for Agent " . $agentId . "\n";
    $firstApplicant = $applicants->first();
    $oldBal = $firstApplicant->balance_amount;
    
    // Create a manual agent receipt
    $receipt = Receipt::create([
        'receipt_id' => 'AGENT-TEST-' . time(),
        'created_by' => 1,
        'agent_id' => $agentId,
        'agent_name' => 'Test Agent',
        'amount' => 5.0,
        'service' => 'visas',
        'booking_id' => null, // Manual allocation
        'status' => 'success',
        'narration' => 'Manual agent allocation test',
        'payment_mode' => 'cash'
    ]);
    
    app(BookingPaymentService::class)->allocateReceipt($receipt);
    
    $firstApplicant->refresh();
    echo "Applicant ID: " . $firstApplicant->id . "\n";
    echo "Old Balance: " . $oldBal . " | New Balance: " . $firstApplicant->balance_amount . "\n";
    
    if ($firstApplicant->balance_amount < $oldBal) {
        echo "SUCCESS: Manual agent allocation working.\n";
    } else {
        echo "FAILURE: Manual agent allocation failed.\n";
    }
} else {
    echo "No outstanding visa applicants found for Agent " . $agentId . "\n";
}
