<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = [
            'holiday_packages',
            'vfs_appointments',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                DB::statement("ALTER TABLE `{$tableName}` MODIFY `head_id` BIGINT UNSIGNED NULL");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'holiday_packages',
            'vfs_appointments',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName)) {
                // Determine if we need to revert to NOT NULL. 
                // Careful: if existing data has NULLs, this will fail.
                // For now, we leaving it as is or revert carefully.
                // Ideally: DB::statement("ALTER TABLE `{$tableName}` MODIFY `head_id` BIGINT UNSIGNED NOT NULL");
            }
        }
    }
};
