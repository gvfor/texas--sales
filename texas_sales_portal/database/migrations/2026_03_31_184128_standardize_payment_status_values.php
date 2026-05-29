<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class StandardizePaymentStatusValues extends Migration
{
    /**
     * The tables and their payment columns to standardize.
     * Tables that have a payment_mode column for cash detection.
     */
    protected $tables = [
        'flight_bookings',
        'hotel_bookings',
        'transportations',
        'other_services',
        'sales_visa_applicants',
        'vfs_appointments',
        'holiday_packages',
    ];

    /**
     * Run the migrations.
     * Normalize all non-pending payment_status values to 'success' or 'collected'.
     */
    public function up()
    {
        $nonPending = ['paid', 'confirmed', 'completed', 'collected', 'success', 'approved'];

        foreach ($this->tables as $table) {
            // Determine payment mode column name
            $paymentModeCol = DB::select("SHOW COLUMNS FROM `{$table}` LIKE 'payment_mode'");
            $hasPaymentMode = !empty($paymentModeCol);

            if ($hasPaymentMode) {
                // Cash payments -> 'collected'
                DB::table($table)
                    ->whereIn('payment_status', $nonPending)
                    ->where('payment_mode', 'cash')
                    ->update(['payment_status' => 'collected']);

                // All other non-pending (non-cash) -> 'success'
                DB::table($table)
                    ->whereIn('payment_status', $nonPending)
                    ->where('payment_mode', '!=', 'cash')
                    ->update(['payment_status' => 'success']);
            } else {
                // No payment_mode column: just mark all non-pending as 'success'
                DB::table($table)
                    ->whereIn('payment_status', $nonPending)
                    ->update(['payment_status' => 'success']);
            }

            // Any remaining edge-case non-standard values -> 'pending'
            DB::table($table)
                ->whereNotIn('payment_status', ['pending', 'success', 'collected'])
                ->whereNotNull('payment_status')
                ->update(['payment_status' => 'pending']);
        }
    }

    /**
     * Reverse the migrations.
     * Cannot reliably reverse this migration as original data is lost.
     */
    public function down()
    {
        // Irreversible data migration - no-op
    }
}
