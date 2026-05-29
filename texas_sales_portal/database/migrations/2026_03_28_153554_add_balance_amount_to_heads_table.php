<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBalanceAmountToHeadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('heads', 'balance_amount')) {
            Schema::table('heads', function (Blueprint $table) {
                $table->decimal('balance_amount', 15, 3)->default(0.000)->after('balance');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('heads', function (Blueprint $table) {
            //
        });
    }
}
