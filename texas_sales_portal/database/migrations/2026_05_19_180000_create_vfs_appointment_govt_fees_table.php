<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVfsAppointmentGovtFeesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('vfs_appointment_govt_fees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vfs_appointment_id');
            $table->decimal('amount', 15, 3)->default(0.000);
            $table->string('transaction_no')->nullable();
            $table->string('payment_proof')->nullable();
            $table->string('govt_fee_description')->nullable();
            $table->timestamps();

            $table->foreign('vfs_appointment_id')
                  ->references('id')
                  ->on('vfs_appointments')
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
        Schema::dropIfExists('vfs_appointment_govt_fees');
    }
}
