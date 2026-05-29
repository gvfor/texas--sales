<?php
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

if (!Schema::hasColumn('receipts', 'bank_id')) {
    Schema::table('receipts', function (Blueprint $table) {
        $table->unsignedBigInteger('bank_id')->nullable()->after('payment_mode');
        $table->string('bank_name')->nullable()->after('bank_id');
    });
    echo "Columns bank_id and bank_name added to receipts table.\n";
} else {
    echo "Columns already exist in receipts table.\n";
}
