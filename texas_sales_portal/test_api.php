<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$service = app(\App\Services\VisaApiService::class);
$countries = $service->getCountries();
$packs = $service->getVisaPacks(3);

file_put_contents('test_api_output.json', json_encode([
    'countries' => $countries,
    'packs' => $packs
], JSON_PRETTY_PRINT));
