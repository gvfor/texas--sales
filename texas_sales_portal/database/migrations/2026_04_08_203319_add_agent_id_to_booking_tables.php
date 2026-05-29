<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAgentIdToBookingTables extends Migration
{
    private array $tables = [
        'flight_bookings',
        'hotel_bookings',
        'transportations',
        'holiday_packages',
        'vfs_appointments',
        'other_services',
        'sales_visa_applications',
    ];

    public function up()
    {
        foreach ($this->tables as $table) {
            if (!Schema::hasColumn($table, 'agent_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('agent_id')->nullable();
                });
            }
        }
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            if (Schema::hasColumn($table, 'agent_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('agent_id');
                });
            }
        }
    }
}
