<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddHolidayAppIdToHolidayPackagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('holiday_packages', function (Blueprint $row) {
            $row->string('holiday_app_id')->nullable()->after('payment_proof');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('holiday_packages', function (Blueprint $row) {
            $row->dropColumn('holiday_app_id');
        });
    }
}
