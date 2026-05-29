<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddApprovalRejectionColumnsToSalesVisaApplicationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales_visa_applications', function (Blueprint $table) {
            $table->string('visa_document')->nullable();
            $table->text('approval_note')->nullable();
            $table->string('rejection_document')->nullable();
            $table->text('rejection_note')->nullable();
            $table->text('refund_note')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sales_visa_applications', function (Blueprint $table) {
            $table->dropColumn([
                'visa_document',
                'approval_note',
                'rejection_document',
                'rejection_note',
                'refund_note'
            ]);
        });
    }
}
