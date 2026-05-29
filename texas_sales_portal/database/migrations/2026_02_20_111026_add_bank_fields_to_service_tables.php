<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBankFieldsToServiceTables extends Migration
{
    /**
     * Tables that need bank_id and bank_name columns.
     */
    private array $tables = [
        'flight_bookings',
        'hotel_bookings',
        'holiday_packages',
        'visa_applications',
        'transportations',
        'vfs_appointments',
        'other_services',
    ];

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        foreach ($this->tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $hasPaymentMethod = Schema::hasColumn($tableName, 'payment_method');

                if (!Schema::hasColumn($tableName, 'bank_id')) {
                    $col = $table->unsignedBigInteger('bank_id')->nullable();
                    if ($hasPaymentMethod) {
                        $col->after('payment_method');
                    }
                }
                if (!Schema::hasColumn($tableName, 'bank_name')) {
                    $col = $table->string('bank_name')->nullable();
                    if ($hasPaymentMethod) {
                        // bank_id was just added (or existed), place after it
                        $col->after('bank_id');
                    }
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        foreach ($this->tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $cols = [];
                if (Schema::hasColumn($tableName, 'bank_id')) {
                    $cols[] = 'bank_id';
                }
                if (Schema::hasColumn($tableName, 'bank_name')) {
                    $cols[] = 'bank_name';
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
}
