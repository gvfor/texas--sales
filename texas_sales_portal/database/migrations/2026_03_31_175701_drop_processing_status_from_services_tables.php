<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class DropProcessingStatusFromServicesTables extends Migration
{
    protected $tables = [
        'flight_bookings',
        'hotel_bookings',
        'transportations',
        'other_services'
    ];

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        foreach ($this->tables as $table) {
            // First, migrate data from processing_status back to payment_status
            if (Schema::hasColumn($table, 'processing_status') && Schema::hasColumn($table, 'payment_status')) {
                // If payment_status is pending, but processing_status has a real value, restore it.
                DB::table($table)
                    ->where('payment_status', 'pending')
                    ->whereNotIn('processing_status', ['pending'])
                    ->update([
                        'payment_status' => DB::raw('processing_status')
                    ]);
            }

            // Then, drop the processing_status column
            if (Schema::hasColumn($table, 'processing_status')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('processing_status');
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
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('processing_status')->default('pending');
            });

            // Re-sync data on rollback
            DB::table($table)
                ->whereIn('payment_status', ['confirmed', 'cancelled', 'completed', 'approved', 'rejected', 'success', 'failed'])
                ->update([
                    'processing_status' => DB::raw('payment_status')
                ]);
        }
    }
}
