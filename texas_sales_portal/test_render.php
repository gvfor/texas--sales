<?php
$heads = App\Models\Head::take(1)->get();
$services = ['flights'=>'Flights', 'hotels'=>'Hotels'];
$banks = [];
$outstandingBalance = 0;
try {
    $html = (string) view('receipts.create', compact('heads', 'services', 'banks', 'outstandingBalance'))->render();
    echo "RENDER_SUCCESS\n";
} catch (\Exception $e) {
    echo "RENDER_ERROR: " . $e->getMessage() . "\n";
}
