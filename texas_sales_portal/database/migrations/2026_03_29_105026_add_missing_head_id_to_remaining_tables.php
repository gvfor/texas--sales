<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMissingHeadIdToRemainingTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $tables = [
            'sales_visa_applications',
            'vfs_appointments',
            'holiday_packages'
        ];

        foreach ($tables as $table) {
            if (!Schema::hasColumn($table, 'head_id')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->unsignedBigInteger('head_id')->nullable()->after('id');
                    $table->foreign('head_id')->references('id')->on('heads')->onDelete('set null');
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
            'sales_visa_applications',
            'vfs_appointments',
            'holiday_packages'
        ];

        foreach ($tables as $table) {
            if (Schema::hasColumn($table, 'head_id')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropForeign(['head_id']);
                    $table->dropColumn('head_id');
                });
            }
        }
    }
}
