<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Global switch between the two payment-fee business models:
     * - EXTRA_COLLECTION: customer pays base + fee + GST (gross-up), gold is
     *   credited on the base amount.
     * - NET_CREDIT: customer pays the base amount only, gold is credited on
     *   (base - actual fee - actual GST).
     * Defaults to NET_CREDIT, which — while no payment_fee_rates row is
     * active — behaves identically to the pre-existing no-fee flow (no rate
     * to deduct means nothing is deducted), so this migration changes no
     * live behavior by itself.
     */
    public function up(): void
    {
        Schema::table('siteinfo', function (Blueprint $table) {
            if (!Schema::hasColumn('siteinfo', 'payment_calculation_mode')) {
                $table->enum('payment_calculation_mode', ['EXTRA_COLLECTION', 'NET_CREDIT'])
                    ->default('NET_CREDIT')
                    ->after('silver_selling_price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('siteinfo', function (Blueprint $table) {
            if (Schema::hasColumn('siteinfo', 'payment_calculation_mode')) {
                $table->dropColumn('payment_calculation_mode');
            }
        });
    }
};
