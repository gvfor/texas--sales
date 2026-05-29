<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\HolidayPackage;
$app = HolidayPackage::find(1);
if ($app) {
    echo json_encode($app->toArray(), JSON_PRETTY_PRINT);
} else {
    echo "Service not found";
}
