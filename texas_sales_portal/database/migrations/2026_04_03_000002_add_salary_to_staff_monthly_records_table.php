<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSalaryToStaffMonthlyRecordsTable extends Migration
{
    public function up()
    {
        Schema::table('staff_monthly_records', function (Blueprint $table) {
            $table->decimal('salary', 10, 3)->default(0)->after('incentive');
        });
    }

    public function down()
    {
        Schema::table('staff_monthly_records', function (Blueprint $table) {
            $table->dropColumn('salary');
        });
    }
}
