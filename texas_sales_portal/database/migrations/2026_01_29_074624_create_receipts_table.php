<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReceiptsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
 public function up()
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_id')->unique();
            $table->foreignId('head_id')->constrained('heads')->onDelete('cascade');
            $table->string('narration');
            $table->string('service');
            $table->decimal('amount', 10, 3);
            $table->enum('payment_mode', ['cash', 'online']);
            $table->string('payment_proof')->nullable();
            $table->enum('status', ['pending', 'collection', 'collected', 'success'])->default('pending');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('receipts');
    }
}
