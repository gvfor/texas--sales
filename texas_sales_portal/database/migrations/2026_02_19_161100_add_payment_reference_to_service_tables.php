<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaymentReferenceToServiceTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('flight_bookings', function (Blueprint $table) {
            $table->string('payment_reference')->nullable()->after('payment_status');
        });

        Schema::table('hotel_bookings', function (Blueprint $table) {
            $table->string('payment_reference')->nullable()->after('payment_status');
        });

        Schema::table('holiday_packages', function (Blueprint $table) {
            $table->string('payment_reference')->nullable()->after('payment_status');
        });

        Schema::table('transportations', function (Blueprint $table) {
            $table->string('payment_reference')->nullable()->after('payment_status');
        });

        Schema::table('vfs_appointments', function (Blueprint $table) {
            $table->string('payment_reference')->nullable()->after('payment_status');
        });

        Schema::table('other_services', function (Blueprint $table) {
            $table->string('payment_reference')->nullable()->after('payment_status');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('flight_bookings', function (Blueprint $table) {
            $table->dropColumn('payment_reference');
        });

        Schema::table('hotel_bookings', function (Blueprint $table) {
            $table->dropColumn('payment_reference');
        });

        Schema::table('holiday_packages', function (Blueprint $table) {
            $table->dropColumn('payment_reference');
        });

        Schema::table('transportations', function (Blueprint $table) {
            $table->dropColumn('payment_reference');
        });

        Schema::table('vfs_appointments', function (Blueprint $table) {
            $table->dropColumn('payment_reference');
        });

        Schema::table('other_services', function (Blueprint $table) {
            $table->dropColumn('payment_reference');
        });
    }
}
