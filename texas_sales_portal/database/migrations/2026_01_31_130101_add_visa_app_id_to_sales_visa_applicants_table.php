<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVisaAppIdToSalesVisaApplicantsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales_visa_applicants', function (Blueprint $table) {
            $table->string('visa_app_id')->nullable()->after('sales_visa_application_id');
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
            $table->dropColumn('visa_app_id');
        });
    }
}
