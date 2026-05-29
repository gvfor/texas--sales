<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$service = new App\Services\AccountsApiService();
$agents = $service->getAgents(null, true); // true might include salesmen
print_r($agents);
