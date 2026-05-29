<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disputes', function (Blueprint $table) {
            // Whether this dispute is a refund request
            $table->boolean('is_refund')->default(false)->after('description');
            // Amount the salesman is requesting to be refunded
            $table->decimal('refund_amount', 15, 3)->nullable()->after('is_refund');
            // Amount the accountant actually approved (may differ from requested)
            $table->decimal('approved_refund_amount', 15, 3)->nullable()->after('refund_amount');
            // Which head/agent the refund should deduct from
            $table->unsignedBigInteger('head_id')->nullable()->after('approved_refund_amount');
            // Whether refund was processed to ledger
            $table->boolean('refund_processed')->default(false)->after('head_id');
        });
    }

    public function down(): void
    {
        Schema::table('disputes', function (Blueprint $table) {
            $table->dropColumn([
                'is_refund',
                'refund_amount',
                'approved_refund_amount',
                'head_id',
                'refund_processed',
            ]);
        });
    }
};
