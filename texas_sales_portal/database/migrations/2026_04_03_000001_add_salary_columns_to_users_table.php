<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSalaryColumnsToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('basic_salary', 10, 3)->default(0)->after('monthly_target');
            $table->decimal('housing_allowance', 10, 3)->default(0)->after('basic_salary');
            $table->decimal('transport_allowance', 10, 3)->default(0)->after('housing_allowance');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['basic_salary', 'housing_allowance', 'transport_allowance']);
        });
    }
}
