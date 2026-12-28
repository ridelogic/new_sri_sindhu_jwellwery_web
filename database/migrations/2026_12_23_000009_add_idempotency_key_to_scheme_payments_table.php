<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 'scheme_payments' has no creating migration (legacy table). Adds a
     * nullable, unique idempotency key so a cash-payment form submission can
     * be safely retried (double-click, browser back/resubmit, network retry)
     * without crediting the wallet twice. A fresh token is issued each time
     * the Cash Payment Entry form is rendered, so two genuinely separate
     * installments always carry different keys and are never blocked.
     */
    public function up(): void
    {
        if (!Schema::hasTable('scheme_payments')) {
            return;
        }

        Schema::table('scheme_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('scheme_payments', 'idempotency_key')) {
                $table->string('idempotency_key', 36)->nullable()->unique()->after('payment_type');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('scheme_payments')) {
            return;
        }

        Schema::table('scheme_payments', function (Blueprint $table) {
            if (Schema::hasColumn('scheme_payments', 'idempotency_key')) {
                $table->dropColumn('idempotency_key');
            }
        });
    }
};
