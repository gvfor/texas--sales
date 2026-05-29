<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUniqueConstraintToHeadLedgersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Remove strictly duplicate receipts safely (DB Agnostic)
        $duplicates = DB::table('head_ledgers')
            ->select('service_type', 'service_id', DB::raw('MIN(id) as min_id'))
            ->groupBy('service_type', 'service_id')
            ->havingRaw('COUNT(id) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            DB::table('head_ledgers')
                ->where('service_type', $duplicate->service_type)
                ->where('service_id', $duplicate->service_id)
                ->where('id', '!=', $duplicate->min_id)
                ->delete();
        }

        Schema::table('head_ledgers', function (Blueprint $table) {
            $table->unique(['service_type', 'service_id'], 'unique_service_ledger_entry');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('head_ledgers', function (Blueprint $table) {
            $table->dropUnique('unique_service_ledger_entry');
        });
    }
}
