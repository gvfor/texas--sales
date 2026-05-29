<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transportations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by');
            $table->string('prefix')->nullable();
            $table->string('name')->nullable();
            $table->string('care_of')->nullable();
            $table->string('supplier')->nullable();
            $table->string('pickup')->nullable();
            $table->string('drop')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('payment_method');
            $table->string('vehicle')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transportations');
    }
};
