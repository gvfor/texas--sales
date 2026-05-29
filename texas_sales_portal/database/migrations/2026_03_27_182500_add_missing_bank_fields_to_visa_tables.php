<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sales_visa_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_visa_applications', 'bank_id')) {
                $table->unsignedBigInteger('bank_id')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('sales_visa_applications', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('bank_id');
            }
        });

        Schema::table('sales_visa_applicants', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_visa_applicants', 'bank_id')) {
                $table->unsignedBigInteger('bank_id')->nullable()->after('payment_method');
            }
            if (!Schema::hasColumn('sales_visa_applicants', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('bank_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_visa_applications', function (Blueprint $table) {
            $table->dropColumn(['bank_id', 'bank_name']);
        });

        Schema::table('sales_visa_applicants', function (Blueprint $table) {
            $table->dropColumn(['bank_id', 'bank_name']);
        });
    }
};
