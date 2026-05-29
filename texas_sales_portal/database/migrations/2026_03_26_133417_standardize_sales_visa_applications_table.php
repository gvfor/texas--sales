<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class StandardizeSalesVisaApplicationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales_visa_applications', function (Blueprint $table) {
            if (Schema::hasColumn('sales_visa_applications', 'paid_amount')) {
                $table->renameColumn('paid_amount', 'advance_paid_amount');
            }
            if (!Schema::hasColumn('sales_visa_applications', 'payable_amount')) {
                $table->decimal('payable_amount', 15, 3)->default(0);
            }
            if (!Schema::hasColumn('sales_visa_applications', 'balance_amount')) {
                $table->decimal('balance_amount', 15, 3)->default(0);
            }
            if (Schema::hasColumn('sales_visa_applications', 'supplier')) {
                $table->dropColumn('supplier');
            }
        });

        // Sync data
        $apps = DB::table('sales_visa_applications')->get();
        foreach ($apps as $app) {
            $totalPayable = DB::table('sales_visa_applicants')
                ->where('sales_visa_application_id', $app->id)
                ->sum('payable_amount');
            
            DB::table('sales_visa_applications')->where('id', $app->id)->update([
                'payable_amount' => $totalPayable,
                'balance_amount' => $totalPayable - ($app->advance_paid_amount ?? 0)
            ]);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sales_visa_applications', function (Blueprint $table) {
            //
        });
    }
}
