<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::find(1);
auth()->login($user);

$service = new App\Services\AccountsApiService();
// Use account id 3 for testing
$result = $service->storeDeposit([
    'type' => 'account',
    'id' => 3,
    'amount' => 10,
    'date' => date('Y-m-d'),
    'narration' => 'Test Deposit: Simplified API Key Auth'
]);

print_r($result);
