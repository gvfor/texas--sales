<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "--- receipts ---\n";
$columns = Schema::getColumnListing('receipts');
foreach ($columns as $column) {
    echo $column . PHP_EOL;
}
