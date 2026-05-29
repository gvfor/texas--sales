<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFlightBookingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('flight_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('prefix')->nullable();
            $table->string('passenger_name');
            $table->string('care_of')->nullable(); // Stores Head name
            $table->string('supplier')->nullable();
            $table->string('from_location');
            $table->string('to_location');
            $table->decimal('amount', 10, 2);
            $table->string('payment_method'); // cash, wallet, credit, online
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
        Schema::dropIfExists('flight_bookings');
    }
}
