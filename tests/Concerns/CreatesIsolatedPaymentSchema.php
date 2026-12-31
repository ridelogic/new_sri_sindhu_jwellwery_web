<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Self-contained, per-test SQLite schema for the full cash/UPI/Razorpay
 * scheme-payment flow, used only by GoldSellingPriceSourceOfTruthTest
 * alongside CreatesIsolatedSiteInfoSchema (see that trait for why
 * `artisan migrate` can never complete against SQLite in this project, and
 * why neither trait can leak into any other test class — same rationale
 * applies here: no migrate, no RefreshDatabaseState::$migrated, every table
 * rebuilt from scratch at the start of each test method).
 *
 * users/schemes/user_schemes/scheme_payments/user_wallets/
 * wallet_transactions/payment_gateways have no CREATE migration in this
 * project at all — they are legacy tables, already mirrored (as a
 * hasTable()-guarded supplement to an already-migrated real database) by
 * CreatesLegacyTables. This trait instead builds each one from scratch,
 * with every column any migration has ever added to it, since no migration
 * runs here at all. scheme_payments' extra columns and the two genuinely
 * migrated tables mirror, in order:
 *   - 2026_12_23_000008_add_verification_fields_to_scheme_payments_table.php
 *   - 2026_12_23_000009_add_idempotency_key_to_scheme_payments_table.php
 *   - 2026_12_24_000001_add_upi_and_entry_tracking_fields_to_scheme_payments_table.php
 *   - 2026_12_24_000002_add_entry_remarks_to_scheme_payments_table.php
 *   - 2026_12_30_000001_create_payment_fee_rates_table.php
 *   - 2026_12_30_000002_add_gateway_fee_fields_to_scheme_payments_table.php
 *   - 2026_12_30_000004_add_net_credit_fields_to_scheme_payments_table.php
 *   - 2026_12_30_000005_add_is_default_to_payment_fee_rates_table.php
 *   - 2026_12_30_000006_create_payment_notifications_table.php
 * Deliberately excludes 2026_12_30_000007_set_permanent_extra_collection_payment_fee_defaults.php
 * (raw MySQL-only DDL — see CreatesIsolatedSiteInfoSchema) and never reads
 * or runs it.
 */
trait CreatesIsolatedPaymentSchema
{
    protected function rebuildPaymentTestSchema(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('user_wallets');
        Schema::dropIfExists('scheme_payments');
        Schema::dropIfExists('user_schemes');
        Schema::dropIfExists('schemes');
        Schema::dropIfExists('payment_fee_rates');
        Schema::dropIfExists('payment_notifications');
        Schema::dropIfExists('payment_gateways');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('device_token')->nullable();
            $table->string('mobile_no')->unique();
            $table->string('otp')->nullable();
            $table->string('api_token', 80)->nullable()->unique();
            $table->boolean('verified_status')->default(0);
            $table->boolean('user_status')->default(1);
            $table->timestamps();
        });

        Schema::create('schemes', function (Blueprint $table) {
            $table->id();
            $table->string('plan_name');
            $table->string('scheme_type')->default('Saving');
            $table->string('saving_frequency');
            $table->decimal('min_amount', 12, 2)->nullable();
            $table->decimal('max_amount', 12, 2)->nullable();
            $table->unsignedInteger('plan_tenure')->nullable()->default(6);
            $table->string('plan_tenure_unit')->default('Months');
            $table->unsignedInteger('max_tenure')->nullable();
            $table->string('output_type', 20);
            $table->string('early_exit_allowed')->nullable();
            $table->string('plan_status')->default('Active');
            $table->timestamps();
        });

        Schema::create('user_schemes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('scheme_id');
            $table->decimal('join_amount', 12, 2)->nullable();
            $table->string('saving_frequency', 20)->nullable();
            $table->unsignedInteger('plan_tenure')->nullable();
            $table->string('plan_tenure_unit', 20)->nullable();
            $table->decimal('total_paid', 12, 2)->default(0);
            $table->unsignedInteger('installments_paid')->default(0);
            $table->tinyInteger('status')->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            // Exchangeapproval shares this table (see CreatesLegacyTables);
            // only the column DashboardController's exchange counts query
            // actually needs is mirrored here.
            $table->tinyInteger('exchange_status')->default(0);
        });

        Schema::create('scheme_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_scheme_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('entered_by')->nullable();
            $table->string('entry_remarks', 500)->nullable();
            $table->unsignedBigInteger('scheme_id');
            $table->decimal('amount', 12, 2);
            $table->string('payment_mode')->nullable();
            $table->decimal('gateway_fee', 10, 2)->nullable();
            $table->decimal('gateway_gst', 10, 2)->nullable();
            $table->decimal('total_charged_amount', 10, 2)->nullable();
            $table->string('calculation_mode', 20)->nullable();
            $table->decimal('credited_amount', 10, 2)->nullable();
            $table->string('reconciliation_status', 20)->nullable();
            $table->boolean('fee_is_estimated')->default(false);
            $table->decimal('credited_grams', 12, 6)->nullable();
            $table->string('payment_type', 20)->nullable();
            $table->string('transaction_reference', 100)->nullable()->unique();
            $table->string('screenshot_path', 255)->nullable();
            $table->string('idempotency_key', 36)->nullable()->unique();
            $table->tinyInteger('payment_status')->default(0);
            $table->boolean('verified_status')->default(0);
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_remarks', 500)->nullable();
            $table->unsignedBigInteger('rejected_by')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->string('rejection_remarks', 500)->nullable();
            $table->unsignedBigInteger('previous_payment_id')->nullable();
            $table->string('razorpay_order_id')->nullable();
            $table->string('razorpay_payment_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('user_wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->decimal('gold_balance', 12, 6)->default(0);
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('scheme_payment_id')->nullable();
            $table->string('metal_type', 10)->nullable();
            $table->decimal('grams', 12, 6)->nullable();
            $table->string('type', 10)->nullable();
            $table->string('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('gateway_name')->nullable();
            $table->string('payment_method', 5)->nullable();
            $table->string('test_key')->nullable();
            $table->string('test_secret')->nullable();
            $table->string('live_key')->nullable();
            $table->string('live_secret')->nullable();
            $table->boolean('is_default')->default(0);
            $table->boolean('status')->default(1);
            $table->timestamps();
        });

        Schema::create('payment_fee_rates', function (Blueprint $table) {
            $table->id();
            $table->string('method')->unique();
            $table->decimal('fee_percent', 5, 2);
            $table->decimal('gst_percent', 5, 2)->default(18.00);
            $table->boolean('is_active')->default(false);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('payment_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('scheme_payment_id')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('user_scheme_id');
            $table->unsignedBigInteger('scheme_id');
            $table->string('customer_name')->nullable();
            $table->string('customer_mobile', 20)->nullable();
            $table->string('plan_name');
            $table->decimal('amount', 12, 2);
            $table->decimal('gateway_fee', 12, 2)->nullable();
            $table->decimal('gateway_gst', 12, 2)->nullable();
            $table->decimal('credited_amount', 12, 2)->nullable();
            $table->decimal('credited_grams', 12, 6)->nullable();
            $table->string('payment_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }
}
