<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDocsToVfsAppointmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('vfs_appointments', function (Blueprint $row) {
            $row->string('vfs_doc')->nullable()->after('vfs_app_id');
            $row->string('verified_reciept')->nullable()->after('vfs_doc');
            $row->string('rejected_reciept')->nullable()->after('verified_reciept');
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
            $row->dropColumn(['vfs_doc', 'verified_reciept', 'rejected_reciept']);
        });
    }
}
