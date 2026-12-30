<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-payment-method gateway fee configuration for the optional customer
     * fee pass-through (Razorpay gross-up). Seeded here with Razorpay's
     * published "Standard Domestic" reference rates as of 2026-12-30 — NOT
     * confirmed as this account's actual negotiated pricing. is_active
     * starts false for every row: until a row is explicitly activated (after
     * the real account pricing is confirmed), getOrderId() behaves exactly
     * as it did before this table existed — no fee, no behavior change.
     */
    public function up(): void
    {
        if (Schema::hasTable('payment_fee_rates')) {
            return;
        }

        Schema::create('payment_fee_rates', function (Blueprint $table) {
            $table->id();
            $table->string('method')->unique();
            $table->decimal('fee_percent', 5, 2);
            $table->decimal('gst_percent', 5, 2)->default(18.00);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        $rate = function (string $method, float $feePercent) {
            return [
                'method' => $method,
                'fee_percent' => $feePercent,
                'gst_percent' => 18.00,
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        };

        DB::table('payment_fee_rates')->insert([
            $rate('upi', 2.00),
            $rate('debit_card', 2.00),
            $rate('credit_card', 2.00),
            $rate('netbanking', 2.00),
            $rate('wallet', 2.00),
            $rate('rupay_credit_upi', 2.15),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_fee_rates');
    }
};
