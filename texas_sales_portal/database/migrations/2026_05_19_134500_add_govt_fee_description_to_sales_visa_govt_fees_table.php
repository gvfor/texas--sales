<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddGovtFeeDescriptionToSalesVisaGovtFeesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales_visa_govt_fees', function (Blueprint $table) {
            $table->string('govt_fee_description')->nullable()->after('sales_visa_applicant_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sales_visa_govt_fees', function (Blueprint $table) {
            $table->dropColumn('govt_fee_description');
        });
    }
}
