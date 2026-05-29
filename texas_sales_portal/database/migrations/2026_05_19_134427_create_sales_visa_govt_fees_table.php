<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateSalesVisaGovtFeesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('sales_visa_govt_fees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sales_visa_applicant_id');
            $table->decimal('amount', 15, 3)->default(0.000);
            $table->string('transaction_no')->nullable();
            $table->string('payment_proof')->nullable();
            $table->timestamps();

            $table->foreign('sales_visa_applicant_id')
                  ->references('id')
                  ->on('sales_visa_applicants')
                  ->onDelete('cascade');
        });

        // Migrate existing single government fee payments
        try {
            $applicants = DB::table('sales_visa_applicants')
                ->whereNotNull('govt_fee_amount')
                ->orWhereNotNull('govt_fee_transaction_no')
                ->orWhereNotNull('govt_fee_payment_proof')
                ->get();

            foreach ($applicants as $applicant) {
                DB::table('sales_visa_govt_fees')->insert([
                    'sales_visa_applicant_id' => $applicant->id,
                    'amount' => $applicant->govt_fee_amount ?? 0.000,
                    'transaction_no' => $applicant->govt_fee_transaction_no,
                    'payment_proof' => $applicant->govt_fee_payment_proof,
                    'created_at' => $applicant->updated_at ?? now(),
                    'updated_at' => $applicant->updated_at ?? now(),
                ]);
            }
        } catch (\Exception $e) {
            // Log or ignore if table columns don't exist yet in target env
            \Log::warning('Data migration to sales_visa_govt_fees skipped or failed: ' . $e->getMessage());
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('sales_visa_govt_fees');
    }
}
