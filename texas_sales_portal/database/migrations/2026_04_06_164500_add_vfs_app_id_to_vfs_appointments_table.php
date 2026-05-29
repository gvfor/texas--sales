<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVfsAppIdToVfsAppointmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('vfs_appointments', function (Blueprint $row) {
            $row->string('vfs_app_id')->nullable()->after('vfs_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('vfs_appointments', function (Blueprint $row) {
            $row->dropColumn('vfs_app_id');
        });
    }
}
