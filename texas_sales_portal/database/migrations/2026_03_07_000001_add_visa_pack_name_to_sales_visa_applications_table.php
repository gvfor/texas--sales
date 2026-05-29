<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_visa_applications', function (Blueprint $table) {
            $table->string('visa_pack_name')->nullable()->after('visa_pack_id');
        });
    }

    public function down(): void
    {
        Schema::table('sales_visa_applications', function (Blueprint $table) {
            $table->dropColumn('visa_pack_name');
        });
    }
};
