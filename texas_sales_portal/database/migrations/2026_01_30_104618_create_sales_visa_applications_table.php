<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSalesVisaApplicationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('sales_visa_applications', function (Blueprint $table) {
            $table->id();
            $table->integer('country_id');
            $table->integer('visa_pack_id');
            $table->foreignId('user_id')->constrained('users');
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('sales_visa_applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_visa_application_id')->constrained('sales_visa_applications')->onDelete('cascade');
            $table->string('prefix')->nullable();
            $table->string('f_name');
            $table->string('l_name');
            $table->date('dob')->nullable();
            $table->string('nationality');
            $table->string('care_of')->nullable();
            $table->string('contact_no');
            $table->string('email_id');
            $table->string('passport_no');
            $table->string('iqama_hotel_no')->nullable();
            $table->decimal('amount', 10, 2); // Assuming 2 decimal places is safer for currency
            $table->decimal('unpaid_amount', 10, 2)->nullable();
            $table->string('bank_doc')->nullable();
            $table->string('passport_front')->nullable(); // Added as per request
            $table->string('passport_back')->nullable(); // Added as per request
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('sales_visa_applicants');
        Schema::dropIfExists('sales_visa_applications');
    }
}
