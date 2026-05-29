<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sales/Booking Tables
        if (Schema::hasTable('flight_bookings')) {
            Schema::table('flight_bookings', function (Blueprint $table) {
                if (Schema::hasColumn('flight_bookings', 'amount')) {
                    $table->decimal('amount', 10, 3)->change();
                }
                if (Schema::hasColumn('flight_bookings', 'paid_amount')) {
                    $table->decimal('paid_amount', 10, 3)->change();
                }
            });
        }
        if (Schema::hasTable('flight_passengers')) {
            Schema::table('flight_passengers', function (Blueprint $table) {
                if (Schema::hasColumn('flight_passengers', 'amount')) {
                    $table->decimal('amount', 10, 3)->change();
                }
            });
        }
        if (Schema::hasTable('hotel_bookings')) {
            Schema::table('hotel_bookings', function (Blueprint $table) {
                if (Schema::hasColumn('hotel_bookings', 'amount')) $table->decimal('amount', 10, 3)->change();
                if (Schema::hasColumn('hotel_bookings', 'supplier_cost')) $table->decimal('supplier_cost', 10, 3)->change();
                if (Schema::hasColumn('hotel_bookings', 'expected_supplier_cost')) $table->decimal('expected_supplier_cost', 10, 3)->change();
                if (Schema::hasColumn('hotel_bookings', 'paid_amount')) $table->decimal('paid_amount', 10, 3)->change();
                if (Schema::hasColumn('hotel_bookings', 'profit')) $table->decimal('profit', 10, 3)->change();
            });
        }
        if (Schema::hasTable('transportations')) {
            Schema::table('transportations', function (Blueprint $table) {
                if (Schema::hasColumn('transportations', 'amount')) $table->decimal('amount', 10, 3)->change();
                if (Schema::hasColumn('transportations', 'supplier_cost')) $table->decimal('supplier_cost', 10, 3)->change();
                if (Schema::hasColumn('transportations', 'expected_supplier_cost')) $table->decimal('expected_supplier_cost', 10, 3)->change();
                if (Schema::hasColumn('transportations', 'paid_amount')) $table->decimal('paid_amount', 10, 3)->change();
                if (Schema::hasColumn('transportations', 'profit')) $table->decimal('profit', 10, 3)->change();
            });
        }
        if (Schema::hasTable('other_services')) {
            Schema::table('other_services', function (Blueprint $table) {
                if (Schema::hasColumn('other_services', 'amount')) $table->decimal('amount', 10, 3)->change();
                if (Schema::hasColumn('other_services', 'supplier_cost')) $table->decimal('supplier_cost', 10, 3)->change();
                if (Schema::hasColumn('other_services', 'expected_supplier_cost')) $table->decimal('expected_supplier_cost', 10, 3)->change();
                if (Schema::hasColumn('other_services', 'paid_amount')) $table->decimal('paid_amount', 10, 3)->change();
                if (Schema::hasColumn('other_services', 'profit')) $table->decimal('profit', 10, 3)->change();
            });
        }
        if (Schema::hasTable('sales_visa_applications')) {
            Schema::table('sales_visa_applications', function (Blueprint $table) {
                if (Schema::hasColumn('sales_visa_applications', 'amount')) $table->decimal('amount', 10, 3)->change();
                if (Schema::hasColumn('sales_visa_applications', 'unpaid_amount')) $table->decimal('unpaid_amount', 10, 3)->change();
                if (Schema::hasColumn('sales_visa_applications', 'supplier_cost')) $table->decimal('supplier_cost', 10, 3)->change();
                if (Schema::hasColumn('sales_visa_applications', 'expected_supplier_cost')) $table->decimal('expected_supplier_cost', 10, 3)->change();
                if (Schema::hasColumn('sales_visa_applications', 'profit')) $table->decimal('profit', 10, 3)->change();
            });
        }
        if (Schema::hasTable('holiday_packages')) {
            Schema::table('holiday_packages', function (Blueprint $table) {
                if (Schema::hasColumn('holiday_packages', 'amount')) $table->decimal('amount', 10, 3)->change();
                if (Schema::hasColumn('holiday_packages', 'paid_amount')) $table->decimal('paid_amount', 10, 3)->change();
            });
        }
        if (Schema::hasTable('vfs_appointments')) {
            Schema::table('vfs_appointments', function (Blueprint $table) {
                if (Schema::hasColumn('vfs_appointments', 'amount')) $table->decimal('amount', 10, 3)->change();
                if (Schema::hasColumn('vfs_appointments', 'supplier_cost')) $table->decimal('supplier_cost', 10, 3)->change();
                if (Schema::hasColumn('vfs_appointments', 'expected_supplier_cost')) $table->decimal('expected_supplier_cost', 10, 3)->change();
                if (Schema::hasColumn('vfs_appointments', 'paid_amount')) $table->decimal('paid_amount', 10, 3)->change();
                if (Schema::hasColumn('vfs_appointments', 'profit')) $table->decimal('profit', 10, 3)->change();
            });
        }

        // Financial/Accounts Tables
        if (Schema::hasTable('heads')) {
            Schema::table('heads', function (Blueprint $table) {
                if (Schema::hasColumn('heads', 'balance')) $table->decimal('balance', 10, 3)->change();
            });
        }
        if (Schema::hasTable('receipts')) {
            Schema::table('receipts', function (Blueprint $table) {
                if (Schema::hasColumn('receipts', 'amount')) $table->decimal('amount', 10, 3)->change();
            });
        }
        if (Schema::hasTable('banks')) {
            Schema::table('banks', function (Blueprint $table) {
                if (Schema::hasColumn('banks', 'balance')) $table->decimal('balance', 10, 3)->change();
            });
        }
        if (Schema::hasTable('accounts')) {
            Schema::table('accounts', function (Blueprint $table) {
                if (Schema::hasColumn('accounts', 'balance')) $table->decimal('balance', 10, 3)->change();
            });
        }
        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                if (Schema::hasColumn('transactions', 'amount')) $table->decimal('amount', 10, 3)->change();
                if (Schema::hasColumn('transactions', 'balance_after')) $table->decimal('balance_after', 10, 3)->change();
            });
        }
        if (Schema::hasTable('balance_corrections')) {
            Schema::table('balance_corrections', function (Blueprint $table) {
                if (Schema::hasColumn('balance_corrections', 'amount')) $table->decimal('amount', 10, 3)->change();
                if (Schema::hasColumn('balance_corrections', 'balance_after')) $table->decimal('balance_after', 10, 3)->change();
            });
        }
        if (Schema::hasTable('agents')) {
            Schema::table('agents', function (Blueprint $table) {
                if (Schema::hasColumn('agents', 'balance')) $table->decimal('balance', 10, 3)->change();
            });
        }
        if (Schema::hasTable('suppliers')) {
            Schema::table('suppliers', function (Blueprint $table) {
                if (Schema::hasColumn('suppliers', 'wallet_balance')) $table->decimal('wallet_balance', 10, 3)->change();
            });
        }

        // Staff/Performance Tables
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'profit_generated')) $table->decimal('profit_generated', 10, 3)->change();
                if (Schema::hasColumn('users', 'incentive')) $table->decimal('incentive', 10, 3)->change();
                if (Schema::hasColumn('users', 'profit_target')) $table->decimal('profit_target', 10, 3)->change();
                if (Schema::hasColumn('users', 'monthly_target')) $table->decimal('monthly_target', 10, 3)->change();
            });
        }
        if (Schema::hasTable('staff_monthly_records')) {
            Schema::table('staff_monthly_records', function (Blueprint $table) {
                if (Schema::hasColumn('staff_monthly_records', 'profit_generated')) $table->decimal('profit_generated', 10, 3)->change();
                if (Schema::hasColumn('staff_monthly_records', 'incentive')) $table->decimal('incentive', 10, 3)->change();
                if (Schema::hasColumn('staff_monthly_records', 'profit_target')) $table->decimal('profit_target', 10, 3)->change();
                if (Schema::hasColumn('staff_monthly_records', 'monthly_target')) $table->decimal('monthly_target', 10, 3)->change();
            });
        }
    }

    public function down(): void
    {
        // Revert to (10, 2)
        // Simplified revert omitted.
    }
};
