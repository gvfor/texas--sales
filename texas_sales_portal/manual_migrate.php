<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

$tables = [
    'flight_bookings',
    'hotel_bookings',
    'holiday_packages',
    'visa_applications',
    'transportations',
    'vfs_appointments',
    'other_services',
];

foreach ($tables as $tableItem) {
    echo "Checking $tableItem...\n";
    try {
        Schema::table($tableItem, function (Blueprint $table) use ($tableItem) {
            if (!Schema::hasColumn($tableItem, 'bank_id')) {
                $table->unsignedBigInteger('bank_id')->nullable();
                echo "- Added bank_id\n";
            } else {
                echo "- bank_id already exists\n";
            }
            if (!Schema::hasColumn($tableItem, 'bank_name')) {
                $table->string('bank_name')->nullable();
                echo "- Added bank_name\n";
            } else {
                echo "- bank_name already exists\n";
            }
        });
        echo "Success for $tableItem\n";
    } catch (\Exception $e) {
        echo "Error on $tableItem: " . $e->getMessage() . "\n";
    }
}
