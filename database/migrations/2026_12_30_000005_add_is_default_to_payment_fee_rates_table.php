<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * With the payment-method selection screen removed, Android no longer
     * tells the backend which method the customer will use — Checkout
     * shows every method directly, and the customer picks one inside it.
     * Since the order (and its grossed-up/net amount) must be created
     * *before* Checkout opens, the backend cannot price by the actual
     * method chosen. is_default marks the single rate used as the blind,
     * pre-Checkout basis in that case, instead of guessing or silently
     * picking an arbitrary active row.
     */
    public function up(): void
    {
        Schema::table('payment_fee_rates', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_fee_rates', 'is_default')) {
                $table->boolean('is_default')->default(false)->after('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payment_fee_rates', function (Blueprint $table) {
            if (Schema::hasColumn('payment_fee_rates', 'is_default')) {
                $table->dropColumn('is_default');
            }
        });
    }
};
