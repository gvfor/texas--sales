<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaymentColumnsToSalesVisaApplicantsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales_visa_applicants', function (Blueprint $table) {
            $table->string('payment_reference')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('payment_status')->default('pending')->nullable();
            $table->string('payment_proof')->nullable(); // Path to file
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->unsignedBigInteger('payment_confirmed_by')->nullable();

            // Optional: Foreign keys if users table is used for these
            // $table->foreign('processed_by')->references('id')->on('users');
            // $table->foreign('payment_confirmed_by')->references('id')->on('users');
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
            $table->dropColumn([
                'payment_reference',
                'payment_method',
                'payment_status',
                'payment_proof',
                'processed_by',
                'payment_confirmed_by'
            ]);
        });
    }
}
