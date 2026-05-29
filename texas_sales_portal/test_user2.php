<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $factoryUser = App\Models\User::factory()->make();
    echo "Made User: \n";
    print_r($factoryUser->toArray());
    echo "\nCreating User in DB... \n";
    $dbUser = App\Models\User::factory()->create();
    echo "Success! ID: " . $dbUser->id . "\n";
} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
