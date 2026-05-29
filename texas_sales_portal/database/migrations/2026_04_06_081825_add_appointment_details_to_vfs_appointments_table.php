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
        Schema::table('vfs_appointments', function (Blueprint $table) {
            $table->date('appointment_date')->nullable()->after('visa_type');
            $table->time('appointment_time')->nullable()->after('appointment_date');
            $table->text('description')->nullable()->after('appointment_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vfs_appointments', function (Blueprint $table) {
            $table->dropColumn(['appointment_date', 'appointment_time', 'description']);
        });
    }
};
