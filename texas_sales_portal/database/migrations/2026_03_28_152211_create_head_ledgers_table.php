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
        Schema::create('head_ledgers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('head_id');
            $table->string('service_type'); // Flight, Hotel, Receipt, etc.
            $table->unsignedBigInteger('service_id');
            $table->decimal('debit', 15, 3)->default(0.000);
            $table->decimal('credit', 15, 3)->default(0.000);
            $table->string('description')->nullable();
            $table->timestamps();

            $table->foreign('head_id')->references('id')->on('heads')->onDelete('cascade');
            
            $table->index(['service_type', 'service_id']);
            $table->index('head_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('head_ledgers');
    }
};
