<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSoftDeletesToVfsAndHolidayTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('vfs_appointments', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('holiday_packages', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('vfs_appointments', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('holiday_packages', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
}
