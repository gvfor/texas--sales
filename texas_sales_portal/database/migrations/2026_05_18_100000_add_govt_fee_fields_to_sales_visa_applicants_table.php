<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales_visa_applicants', function (Blueprint $table) {
            $table->decimal('govt_fee_amount', 10, 2)->nullable()->after('visa_app_id');
            $table->string('govt_fee_transaction_no')->nullable()->after('govt_fee_amount');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sales_visa_applicants', function (Blueprint $table) {
            $table->dropColumn(['govt_fee_amount', 'govt_fee_transaction_no']);
        });
    }
};
