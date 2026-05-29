<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDepositsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->decimal('amount', 15, 3);
            $table->string('status')->default('pending'); // pending, success, failed
            $table->string('type'); // bank, account
            $table->unsignedBigInteger('destination_id'); // bank_id or account_id
            $table->string('narration')->nullable();
            $table->date('date');
            $table->string('payment_proof')->nullable(); // path to file
            $table->string('api_transaction_id')->nullable();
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
        Schema::dropIfExists('deposits');
    }
}
