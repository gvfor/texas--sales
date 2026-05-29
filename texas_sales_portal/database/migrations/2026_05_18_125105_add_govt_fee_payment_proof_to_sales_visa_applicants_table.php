<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGovtFeePaymentProofToSalesVisaApplicantsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales_visa_applicants', function (Blueprint $table) {
            $table->string('govt_fee_payment_proof')->nullable()->after('govt_fee_transaction_no');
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
            $table->dropColumn('govt_fee_payment_proof');
        });
    }
}
