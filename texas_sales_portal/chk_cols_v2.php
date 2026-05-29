<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;

$tables = ['flight_bookings', 'hotel_bookings', 'transportations', 'other_services'];

foreach ($tables as $table) {
    if (Schema::hasTable($table)) {
        $columns = Schema::getColumnListing($table);
        echo "Table: $table\nColumns: " . implode(', ', $columns) . "\n\n";
    } else {
        echo "Table: $table does not exist.\n\n";
    }
}
