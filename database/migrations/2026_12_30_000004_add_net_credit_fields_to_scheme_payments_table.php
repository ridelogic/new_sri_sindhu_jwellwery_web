<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Supports NET_CREDIT mode:
     * - calculation_mode: frozen on the row at order-creation time (not
     *   re-read dynamically), so a later admin change to the global setting
     *   never changes how an in-flight payment is verified.
     * - credited_amount: the rupee amount actually used for the gold-gram
     *   calculation. NULL for legacy/EXTRA_COLLECTION rows, where it always
     *   equals `amount`; the controller falls back to `amount` when NULL.
     * - reconciliation_status / fee_is_estimated: when Razorpay's actual
     *   fee/tax are not yet available at verification time, the gateway fee
     *   is estimated from the configured rate and explicitly flagged as an
     *   estimate rather than silently treated as final.
     */
    public function up(): void
    {
        Schema::table('scheme_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('scheme_payments', 'calculation_mode')) {
                $table->string('calculation_mode', 20)->nullable()->after('payment_mode');
            }
            if (!Schema::hasColumn('scheme_payments', 'credited_amount')) {
                $table->decimal('credited_amount', 10, 2)->nullable()->after('total_charged_amount');
            }
            if (!Schema::hasColumn('scheme_payments', 'reconciliation_status')) {
                $table->string('reconciliation_status', 20)->nullable()->after('credited_amount');
            }
            if (!Schema::hasColumn('scheme_payments', 'fee_is_estimated')) {
                $table->boolean('fee_is_estimated')->default(false)->after('reconciliation_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('scheme_payments', function (Blueprint $table) {
            foreach (['calculation_mode', 'credited_amount', 'reconciliation_status', 'fee_is_estimated'] as $column) {
                if (Schema::hasColumn('scheme_payments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
