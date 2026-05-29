<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that need the supplier_name column.
     */
    private array $tables = [
        'sales_visa_applicants',
        'holiday_packages',
        'flight_passengers',
        'hotel_bookings',
        'transportations',
        'other_services',
        'vfs_appointments',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            // Check if table exists first to avoid errors (good practice)
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    if (!Schema::hasColumn($table, 'supplier_name')) {
                        // Start after supplier_id if it exists, otherwise just add it
                        if (Schema::hasColumn($table, 'supplier_id')) {
                             $t->string('supplier_name')->nullable()->after('supplier_id');
                        } else {
                            // Fallback position
                             $t->string('supplier_name')->nullable();
                        }
                    }
                });
            }
        }
    }

    public function down(): void
    {
         foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                if (Schema::hasColumn($table, 'supplier_name')) {
                    Schema::table($table, function (Blueprint $t) {
                        $t->dropColumn(['supplier_name']);
                    });
                }
            }
        }
    }
};
