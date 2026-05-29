<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddResolutionToDisputesTable extends Migration
{
    public function up()
    {
        Schema::table('disputes', function (Blueprint $table) {
            $table->text('resolution')->nullable()->after('description');
            $table->string('resolved_by')->nullable()->after('resolution');
            $table->timestamp('resolved_at')->nullable()->after('resolved_by');
        });
    }

    public function down()
    {
        Schema::table('disputes', function (Blueprint $table) {
            $table->dropColumn(['resolution', 'resolved_by', 'resolved_at']);
        });
    }
}
