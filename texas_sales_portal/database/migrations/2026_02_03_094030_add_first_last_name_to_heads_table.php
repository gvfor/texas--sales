<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddFirstLastNameToHeadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('heads', function (Blueprint $table) {
            if (!Schema::hasColumn('heads', 'first_name')) {
                $table->string('first_name')->after('type')->nullable();
            }
            if (!Schema::hasColumn('heads', 'last_name')) {
                $table->string('last_name')->after('first_name')->nullable();
            }
        });
        
        // Populate new columns from existing name only if name column exists
        if (Schema::hasColumn('heads', 'name')) {
            $heads = DB::table('heads')->get();
            foreach ($heads as $head) {
                // Ensure name is not null
                if ($head->name) {
                    $parts = explode(' ', $head->name, 2);
                    $firstName = $parts[0] ?? '';
                    $lastName = $parts[1] ?? '';
                    
                    DB::table('heads')
                        ->where('id', $head->id)
                        ->update([
                            'first_name' => $firstName,
                            'last_name' => $lastName,
                        ]);
                }
            }

            // Make columns required after population and drop name
            Schema::table('heads', function (Blueprint $table) {
                $table->string('first_name')->nullable(false)->change();
                $table->string('last_name')->nullable(false)->change();
                $table->dropColumn('name');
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
        if (!Schema::hasColumn('heads', 'name')) {
            Schema::table('heads', function (Blueprint $table) {
                $table->string('name')->after('type')->nullable();
            });
        }
        
        // Populate name from first/last
        $heads = DB::table('heads')->get();
        foreach ($heads as $head) {
            DB::table('heads')
                ->where('id', $head->id)
                ->update([
                    'name' => trim($head->first_name . ' ' . $head->last_name),
                ]);
        }
        
        Schema::table('heads', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
            $table->dropColumn(['first_name', 'last_name']);
        });
    }
}
