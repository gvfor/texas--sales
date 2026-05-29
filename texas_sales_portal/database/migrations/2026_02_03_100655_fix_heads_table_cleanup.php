<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class FixHeadsTableCleanup extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // First, ensure all first_name/last_name are populated from name if they are null
        $heads = DB::table('heads')->whereNull('first_name')->orWhereNull('last_name')->get();
        foreach ($heads as $head) {
             // Use name if available, otherwise default to empty or placeholder
             $fullName = $head->name ?? 'Unknown User';
             $parts = explode(' ', $fullName, 2);
             $firstName = $parts[0] ?? '-';
             $lastName = $parts[1] ?? '-'; // Ensure not null
             
             DB::table('heads')
                 ->where('id', $head->id)
                 ->update([
                     'first_name' => $firstName,
                     'last_name' => $lastName,
                 ]);
        }

        Schema::table('heads', function (Blueprint $table) {
            // Drop name column if it exists
            if (Schema::hasColumn('heads', 'name')) {
                $table->dropColumn('name');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('heads', function (Blueprint $table) {
            if (!Schema::hasColumn('heads', 'name')) {
                $table->string('name')->nullable();
            }
        });
        
        // Restore name from first/last
        $heads = DB::table('heads')->get();
        foreach ($heads as $head) {
            DB::table('heads')
                ->where('id', $head->id)
                ->update([
                    'name' => trim(($head->first_name ?? '') . ' ' . ($head->last_name ?? '')),
                ]);
        }
    }
}
