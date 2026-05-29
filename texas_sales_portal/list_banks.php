<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$service = new App\Services\AccountsApiService();
$data = [
    'banks' => $service->getBanks(),
    'accounts' => $service->getAccounts()
];
file_put_contents('banks_debug.json', json_encode($data, JSON_PRETTY_PRINT));
echo "Saved to banks_debug.json\n";
