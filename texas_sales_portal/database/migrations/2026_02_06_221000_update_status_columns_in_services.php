<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = [
            'sales_visa_applications',
            'flight_bookings',
            'hotel_bookings',
            'holiday_packages',
            'vfs_appointments',
            'transportations',
            'other_services'
        ];

        foreach ($tables as $table) {
            // 1. Rename status to payment_status using Raw SQL (Avoids doctrine/dbal requirement)
            if (Schema::hasColumn($table, 'status')) {
                // Assuming standard varchar(255) default 'pending' based on previous schema checks
                DB::statement("ALTER TABLE `{$table}` CHANGE `status` `payment_status` VARCHAR(255) DEFAULT 'pending'");
            }

            // 2. Add processing_status
            if (!Schema::hasColumn($table, 'processing_status')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->string('processing_status')->default('pending')->after('payment_status');
                });
            }

            // 3. Migrate data
            DB::table($table)
                ->whereIn('payment_status', ['approved', 'rejected', 'processing', 'confirmed', 'completed', 'cancelled'])
                ->update([
                    'processing_status' => DB::raw('payment_status'),
                    'payment_status' => 'pending'
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'sales_visa_applications',
            'flight_bookings',
            'hotel_bookings',
            'holiday_packages',
            'vfs_appointments',
            'transportations',
            'other_services'
        ];

        foreach ($tables as $table) {
            if (Schema::hasColumn($table, 'processing_status')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropColumn('processing_status');
                });
            }

            if (Schema::hasColumn($table, 'payment_status')) {
                // Rename back to status
                DB::statement("ALTER TABLE `{$table}` CHANGE `payment_status` `status` VARCHAR(255) DEFAULT 'pending'");
            }
        }
    }
};
