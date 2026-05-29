<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyReceiptsTableMakeHeadIdNullableAddAgentFields extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->foreignId('head_id')->nullable()->change();
            $table->string('agent_id')->nullable()->after('head_id');
            $table->string('agent_name')->nullable()->after('agent_id');
        });

        // Update payment_mode enum (Note: doctrine/dbal might be needed for change() on enum, 
        // but if we are on MySQL we can use a raw statement if needed. 
        // Let's try standard first if they have DBAL)
        // Actually, many Laravel systems use string for enums now to avoid DBAL issues.
        // Let's check if they have dbal.
        // For now, I'll just change it to string or use a raw SQL.
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE receipts MODIFY COLUMN payment_mode ENUM('cash', 'online', 'wallet')");
    }

    public function down()
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->foreignId('head_id')->nullable(false)->change();
            $table->dropColumn(['agent_id', 'agent_name']);
        });
        \Illuminate\Support\Facades\DB::statement("ALTER TABLE receipts MODIFY COLUMN payment_mode ENUM('cash', 'online')");
    }

}
