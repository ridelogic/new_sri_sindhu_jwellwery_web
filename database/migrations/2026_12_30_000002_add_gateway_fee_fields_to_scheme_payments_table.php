<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional gateway-fee breakdown for the Razorpay customer fee
     * pass-through. 'amount' keeps its existing meaning (the gold-purchase
     * base) unchanged — verifyPayment()'s grams calculation must keep
     * reading 'amount', never total_charged_amount, or the customer would
     * be credited bonus gold for the fee portion they paid.
     */
    public function up(): void
    {
        if (!Schema::hasTable('scheme_payments')) {
            return;
        }

        Schema::table('scheme_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('scheme_payments', 'payment_mode')) {
                $table->string('payment_mode')->nullable()->after('payment_type');
            }
            if (!Schema::hasColumn('scheme_payments', 'gateway_fee')) {
                $table->decimal('gateway_fee', 10, 2)->nullable()->after('amount');
            }
            if (!Schema::hasColumn('scheme_payments', 'gateway_gst')) {
                $table->decimal('gateway_gst', 10, 2)->nullable()->after('gateway_fee');
            }
            if (!Schema::hasColumn('scheme_payments', 'total_charged_amount')) {
                $table->decimal('total_charged_amount', 10, 2)->nullable()->after('gateway_gst');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('scheme_payments')) {
            return;
        }

        Schema::table('scheme_payments', function (Blueprint $table) {
            foreach (['payment_mode', 'gateway_fee', 'gateway_gst', 'total_charged_amount'] as $column) {
                if (Schema::hasColumn('scheme_payments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
