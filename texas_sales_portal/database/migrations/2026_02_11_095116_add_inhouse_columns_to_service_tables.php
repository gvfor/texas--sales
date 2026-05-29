<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that need the inhouse columns.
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
            Schema::table($table, function (Blueprint $t) {
                $t->tinyInteger('is_inhouse')->default(1)->after('id');
                $t->decimal('expected_supplier_cost', 10, 2)->default(0)->after('is_inhouse');
                $t->bigInteger('supplier_id')->nullable()->after('expected_supplier_cost');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['is_inhouse', 'expected_supplier_cost', 'supplier_id']);
            });
        }
    }
};
