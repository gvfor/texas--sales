<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddWalletToHeadsTable extends Migration
{
    public function up()
    {
        Schema::table('heads', function (Blueprint $table) {
            $table->decimal('wallet', 10, 3)->default(0)->after('balance');
        });
    }

    public function down()
    {
        Schema::table('heads', function (Blueprint $table) {
            $table->dropColumn('wallet');
        });
    }
}
