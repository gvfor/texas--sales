<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCostAndProfitColsToServices extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $tables = [
            'flight_passengers',
            'holiday_packages',
            'transportations',
            'vfs_appointments',
            'other_services',
            'sales_visa_applicants'
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                if (!Schema::hasColumn($table->getTable(), 'supplier_cost')) {
                    $table->decimal('supplier_cost', 10, 3)->nullable()->default(0); 
                    // Actually, 'flight_passengers' doesn't have status, but it has amount. 
                    // 'sales_visa_applicants' has unpaid_amount etc.
                    // For safety, let's just add them without 'after' or check specifically.
                    // To keep it simple, I won't specify 'after' for the loop.
                }
            });
             Schema::table($table, function (Blueprint $table) {
                if (!Schema::hasColumn($table->getTable(), 'profit')) {
                    $table->decimal('profit', 10, 3)->nullable()->default(0);
                }
             });
        }
        
        // hotel_bookings only needs profit
        Schema::table('hotel_bookings', function (Blueprint $table) {
             if (!Schema::hasColumn('hotel_bookings', 'profit')) {
                $table->decimal('profit', 10, 3)->nullable()->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $tables = [
            'flight_passengers',
            'holiday_packages',
            'transportations',
            'vfs_appointments',
            'other_services',
            'sales_visa_applicants'
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['supplier_cost', 'profit']);
            });
        }

        Schema::table('hotel_bookings', function (Blueprint $table) {
            $table->dropColumn(['profit']);
        });
    }
}
