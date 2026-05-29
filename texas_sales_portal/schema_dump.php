<?php

use Illuminate\Support\Facades\Schema;

$tables = [
    'flight_bookings',
    'hotel_bookings',
    'holiday_packages',
    'visa_applications',
    'transportations',
    'vfs_appointments',
    'other_services',
];

$output = "";
foreach ($tables as $t) {
    if (Schema::hasTable($t)) {
        $cols = Schema::getColumnListing($t);
        $output .= "Table: $t\n";
        $output .= print_r($cols, true);
        $output .= "\n-------------------\n";
    }
}
@file_put_contents('schema_dump.txt', $output);
echo "Done";
