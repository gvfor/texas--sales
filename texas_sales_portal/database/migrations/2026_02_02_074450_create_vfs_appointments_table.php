<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVfsAppointmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('vfs_appointments', function (Blueprint $table) {
            $table->id();
            $table->string('vfs_id')->unique();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('head_id')->constrained('heads')->onDelete('cascade');
            $table->string('prefix');
            $table->string('name');
            $table->string('supplier');
            $table->string('country');
            $table->string('visa_type');
            $table->decimal('amount', 10, 3);
            $table->string('payment_mode');
            $table->string('payment_proof')->nullable();
            $table->string('status')->default('pending');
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
        Schema::dropIfExists('vfs_appointments');
    }
}
