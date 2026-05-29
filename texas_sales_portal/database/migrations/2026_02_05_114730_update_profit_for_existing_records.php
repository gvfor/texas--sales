<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateProfitForExistingRecords extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $tables = [
            'hotel_bookings',
            'holiday_packages',
            'transportations',
            'vfs_appointments',
            'other_services',
            'flight_passengers',
            'sales_visa_applicants'
        ];

        foreach ($tables as $table) {
            DB::statement("UPDATE $table SET profit = amount - supplier_cost WHERE profit IS NULL AND supplier_cost IS NOT NULL AND amount IS NOT NULL");
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
