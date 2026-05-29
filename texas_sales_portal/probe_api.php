<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$service = new App\Services\AccountsApiService();
$baseUrl = config('services.accounts_api.base_url');
$key = config('services.accounts_api.key');

$endpoints = ['/users', '/salesmen', '/staff'];

foreach ($endpoints as $endpoint) {
    echo "Probing $endpoint...\n";
    $response = Illuminate\Support\Facades\Http::withHeaders([
        'X-API-KEY' => $key,
        'Accept' => 'application/json',
    ])->get($baseUrl . $endpoint);
    
    echo "Status: " . $response->status() . "\n";
    if ($response->successful()) {
        echo "Success! Response snippet:\n";
        echo substr($response->body(), 0, 200) . "\n\n";
    } else {
        echo "Failed.\n\n";
    }
}
