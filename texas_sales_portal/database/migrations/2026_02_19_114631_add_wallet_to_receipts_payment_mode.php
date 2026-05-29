<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddWalletToReceiptsPaymentMode extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // MySQL ENUM change requires raw SQL statement
        DB::statement("ALTER TABLE receipts MODIFY COLUMN payment_mode ENUM('cash', 'online', 'wallet') NOT NULL");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE receipts MODIFY COLUMN payment_mode ENUM('cash', 'online') NOT NULL");
    }
}
