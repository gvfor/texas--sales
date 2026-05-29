<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\SalesVisaApplication;
$app = SalesVisaApplication::with('applicants')->find(23);
if ($app) {
    echo json_encode($app->toArray(), JSON_PRETTY_PRINT);
} else {
    echo "Service not found";
}
