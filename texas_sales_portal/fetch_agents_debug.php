<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::find(auth()->id() ?? 1); // Fallback to 1 if no auth in script
if ($user) {
    echo "Local User: ID={$user->id}, Name={$user->name}, Email={$user->email}\n";
} else {
    // try to find any salesman
    $user = App\Models\User::where('user_type', 'Salesman')->first();
    if ($user) {
         echo "Local Salesman (Sample): ID={$user->id}, Name={$user->name}, Email={$user->email}\n";
    }
}

$service = new App\Services\AccountsApiService();
$agents = $service->getAgents(null, true);

file_put_contents('agents_debug.json', json_encode($agents, JSON_PRETTY_PRINT));
echo "Agents saved to agents_debug.json\n";
