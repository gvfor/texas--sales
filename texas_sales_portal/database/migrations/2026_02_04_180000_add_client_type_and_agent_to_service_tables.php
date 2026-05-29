<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = [
            'vfs_appointments',
            'holiday_packages',
            'hotel_bookings',
            'transportations',
            'other_services',
            'flight_bookings'
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) {
                    if (!Schema::hasColumn($table->getTable(), 'client_type')) {
                        $table->string('client_type')->nullable()->after('id');
                    }
                    if (!Schema::hasColumn($table->getTable(), 'agent')) {
                        $table->string('agent')->nullable()->after('client_type');
                    }
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'vfs_appointments',
            'holiday_packages',
            'hotel_bookings',
            'transportations',
            'other_services',
            'flight_bookings'
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn(['client_type', 'agent']);
                });
            }
        }
    }
};
