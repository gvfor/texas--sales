<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaidAmountToServiceTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $tables = [
            'flight_bookings',
            'hotel_bookings',
            'sales_visa_applications',
            'transportations',
            'vfs_appointments',
            'holiday_packages',
            'other_services'
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    if (!Schema::hasColumn($table->getTable(), 'paid_amount')) {
                        $table->decimal('paid_amount', 10, 3)->default(0);
                    }
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $tables = [
            'flight_bookings',
            'hotel_bookings',
            'sales_visa_applications',
            'transportations',
            'vfs_appointments',
            'holiday_packages',
            'other_services'
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    if (Schema::hasColumn($table->getTable(), 'paid_amount')) {
                        $table->dropColumn('paid_amount');
                    }
                });
            }
        }
    }
}
