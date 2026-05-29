<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StandardizeServicePaymentColumnsAndCleanupDeprecated extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        try {
            // All service tables to standardize
            $tables = [
                'hotel_bookings',
                'transportations',
                'vfs_appointments',
                'holiday_packages',
                'other_services',
                'sales_visa_applicants'
            ];

            foreach ($tables as $t) {
                if (!Schema::hasTable($t)) continue;

                // 1. Rename columns
                Schema::table($t, function (Blueprint $table) use ($t) {
                    if (Schema::hasColumn($t, 'amount')) {
                        $table->renameColumn('amount', 'payable_amount');
                    }
                    if (Schema::hasColumn($t, 'paid_amount')) {
                        $table->renameColumn('paid_amount', 'advance_paid_amount');
                    }
                    if ($t === 'sales_visa_applicants' && Schema::hasColumn($t, 'unpaid_amount')) {
                        $table->renameColumn('unpaid_amount', 'balance_amount');
                    }
                });

                // 2. Add new columns
                Schema::table($t, function (Blueprint $table) use ($t) {
                    if ($t !== 'sales_visa_applicants' && !Schema::hasColumn($t, 'balance_amount')) {
                        $table->decimal('balance_amount', 15, 3)->default(0);
                    }
                    if ($t === 'sales_visa_applicants' && !Schema::hasColumn($t, 'advance_paid_amount')) {
                        $table->decimal('advance_paid_amount', 15, 3)->default(0);
                    }
                });

                // 3. Cleanup
                Schema::table($t, function (Blueprint $table) use ($t) {
                    $deprecated = ['supplier', 'supplier_cost'];
                    foreach ($deprecated as $col) {
                        if (Schema::hasColumn($t, $col)) {
                            $table->dropColumn($col);
                        }
                    }
                });
            }

            // Handle Flight Passenger Rename (it is inside a sub-table)
            if (Schema::hasTable('flight_passengers')) {
                Schema::table('flight_passengers', function (Blueprint $table) {
                    if (Schema::hasColumn('flight_passengers', 'amount')) {
                        $table->renameColumn('amount', 'payable_amount');
                    }
                    if (Schema::hasColumn('flight_passengers', 'supplier_cost')) {
                        $table->dropColumn('supplier_cost');
                    }
                });
            }

            // Handle Flight Booking Additions (if not already done)
            if (Schema::hasTable('flight_bookings')) {
                Schema::table('flight_bookings', function (Blueprint $table) {
                    if (Schema::hasColumn('flight_bookings', 'paid_amount')) {
                        $table->renameColumn('paid_amount', 'advance_paid_amount');
                    }
                    if (!Schema::hasColumn('flight_bookings', 'payable_amount')) {
                        $table->decimal('payable_amount', 15, 3)->default(0);
                    }
                    if (!Schema::hasColumn('flight_bookings', 'balance_amount')) {
                        $table->decimal('balance_amount', 15, 3)->default(0);
                    }
                    if (Schema::hasColumn('flight_bookings', 'supplier')) {
                        $table->dropColumn('supplier');
                    }
                });
            }

            // Final data sync
            $this->updateLegacyBalances();

        } catch (\Exception $e) {
            Log::error('Migration Error: ' . $e->getMessage());
            throw $e;
        }
    }

    private function updateLegacyBalances()
    {
        Log::info('Migration: Starting updateLegacyBalances');

        // Flights: populate payable_amount from passengers and calc balance
        if (Schema::hasColumn('flight_bookings', 'advance_paid_amount') && Schema::hasColumn('flight_passengers', 'payable_amount')) {
            $bookings = DB::table('flight_bookings')->get();
            foreach ($bookings as $b) {
                $payable = DB::table('flight_passengers')->where('flight_booking_id', $b->id)->sum('payable_amount');
                DB::table('flight_bookings')->where('id', $b->id)->update([
                    'payable_amount' => $payable,
                    'balance_amount' => $payable - ($b->advance_paid_amount ?? 0)
                ]);
            }
            Log::info('Migration: Updated flight_bookings balances');
        }

        // Generic services
        $tables = ['hotel_bookings', 'transportations', 'vfs_appointments', 'holiday_packages', 'other_services'];
        foreach ($tables as $t) {
            if (Schema::hasColumn($t, 'payable_amount') && Schema::hasColumn($t, 'advance_paid_amount') && Schema::hasColumn($t, 'balance_amount')) {
                DB::statement("UPDATE $t SET balance_amount = payable_amount - advance_paid_amount");
                Log::info("Migration: Updated $t balances");
            }
        }

        // Visas
        if (Schema::hasColumn('sales_visa_applicants', 'payable_amount') && Schema::hasColumn('sales_visa_applicants', 'balance_amount') && Schema::hasColumn('sales_visa_applicants', 'advance_paid_amount')) {
            DB::statement("UPDATE sales_visa_applicants SET advance_paid_amount = payable_amount - balance_amount");
            Log::info('Migration: Updated sales_visa_applicants balances');
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Reversal logic (optional for this specific complex standardization, but good practice)
        // Note: Dropped columns cannot be recovered easily, but we can rename back and drop new ones.
        
        // 1. Flights
        Schema::table('flight_bookings', function (Blueprint $table) {
            $table->renameColumn('advance_paid_amount', 'paid_amount');
            $table->dropColumn(['payable_amount', 'balance_amount']);
            $table->string('supplier')->nullable();
        });

        Schema::table('flight_passengers', function (Blueprint $table) {
            $table->renameColumn('payable_amount', 'amount');
            $table->decimal('supplier_cost', 15, 3)->default(0);
        });

        // ... and so on for others if rollback is critical. 
        // Given the scale, standard 'rename back' logic applies.
    }
}
