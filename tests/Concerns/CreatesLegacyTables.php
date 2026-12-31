<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 'admins' and 'schemes' have no migrations in this project (created
 * directly in the live DB, before migrations were adopted). This creates
 * minimal versions so the isolated in-memory test database has them too.
 */
trait CreatesLegacyTables
{
    protected function createLegacyTables(): void
    {
        // The stock Laravel migration creates a 'users' table shaped for the
        // default auth scaffold (name/email/password). This app's real
        // 'users' table (manually created, no migration) uses a different,
        // mobile-signup-shaped schema instead. Replace it so tests match
        // production.
        if (!Schema::hasColumn('users', 'mobile_no')) {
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
                $table->string('pan_image')->nullable();
                $table->string('aadhar_front_image')->nullable();
                $table->string('aadhar_back_image')->nullable();
                $table->string('address')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('landmark')->nullable();
                $table->date('dob')->nullable();
                $table->string('nominee_name')->nullable();
                $table->string('nominee_phone')->nullable();
                $table->string('nominee_address')->nullable();
                $table->string('nominee_relation')->nullable();
                $table->date('nominee_dob')->nullable();
                $table->string('nominee_pan_image')->nullable();
                $table->string('nominee_aadhar_front')->nullable();
                $table->string('nominee_aadhar_back_image')->nullable();
                $table->string('profile_image')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('admins')) {
            Schema::create('admins', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->nullable();
                $table->string('email', 150)->nullable()->unique();
                $table->string('password')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->string('role', 20)->default('admin');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('schemes')) {
            Schema::create('schemes', function (Blueprint $table) {
                $table->id();
                $table->string('plan_name');
                $table->enum('scheme_type', ['Saving', 'Exchange'])->default('Saving');
                $table->enum('exchange_type', ['Gold', 'Amount', 'Both'])->nullable();
                $table->enum('saving_frequency', ['Daily', 'Weekly', 'Monthly']);
                $table->decimal('min_amount', 12, 2)->nullable();
                $table->decimal('max_amount', 12, 2)->nullable();
                $table->decimal('min_gold', 10, 3)->nullable();
                $table->decimal('max_gold', 10, 3)->nullable();
                $table->unsignedInteger('plan_tenure')->nullable()->default(6);
                $table->enum('plan_tenure_unit', ['Days', 'Weeks', 'Months', 'Years', 'Unlimited'])->default('Months');
                $table->unsignedInteger('max_tenure')->nullable();
                $table->enum('bonus_applicable', ['Yes', 'No'])->default('No');
                $table->enum('bonus_type', ['Gift', 'Discount on Wastage', 'Both', 'None'])->default('None');
                $table->string('gift_description')->nullable();
                $table->decimal('bonus_value', 12, 2)->nullable();
                $table->string('output_type', 20);
                $table->enum('early_exit_allowed', ['Yes', 'No'])->nullable();
                $table->unsignedInteger('lock_in_period')->nullable();
                $table->enum('plan_status', ['Active', 'Inactive'])->default('Active');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('user_schemes')) {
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
                // Gold-Exchange feature columns (Exchangeapproval model shares this table).
                $table->tinyInteger('exchange_status')->default(0);
                $table->string('purity_karat', 20)->nullable();
                $table->boolean('bis_hallmark')->nullable();
                $table->decimal('purity_percentage', 5, 2)->nullable();
                $table->decimal('gross_weight', 10, 3)->nullable();
                $table->decimal('net_gold_weight', 10, 3)->nullable();
                $table->decimal('todays_gold_rate', 12, 2)->nullable();
                $table->decimal('melting_deduction_percent', 5, 2)->nullable();
                $table->decimal('deduction_amount', 12, 2)->nullable();
                $table->decimal('exchange_value', 12, 2)->nullable();
                $table->string('exchange_type', 30)->nullable();
                $table->decimal('making_charges', 12, 2)->nullable();
                $table->decimal('gst_amount', 12, 2)->nullable();
                $table->decimal('stone_charges', 12, 2)->nullable();
                $table->decimal('final_adjusted_amount', 12, 2)->nullable();
                $table->string('exchange_image', 255)->nullable();
                $table->text('admin_remarks')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
            });
        }

        if (!Schema::hasTable('scheme_payments')) {
            Schema::create('scheme_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_scheme_id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('entered_by')->nullable();
                $table->string('entry_remarks', 500)->nullable();
                $table->unsignedBigInteger('scheme_id');
                $table->decimal('amount', 12, 2);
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
        }

        if (!Schema::hasTable('user_wallets')) {
            Schema::create('user_wallets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->decimal('gold_balance', 12, 6)->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('wallet_transactions')) {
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
        }

        if (!Schema::hasTable('payment_gateways')) {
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
        }
    }
}
