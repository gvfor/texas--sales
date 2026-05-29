<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHolidayPackageGovtFeesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('holiday_package_govt_fees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('holiday_package_id');
            $table->decimal('amount', 15, 3)->default(0.000);
            $table->string('transaction_no')->nullable();
            $table->string('payment_proof')->nullable();
            $table->string('govt_fee_description')->nullable();
            $table->timestamps();

            $table->foreign('holiday_package_id')
                  ->references('id')
                  ->on('holiday_packages')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('holiday_package_govt_fees');
    }
}
