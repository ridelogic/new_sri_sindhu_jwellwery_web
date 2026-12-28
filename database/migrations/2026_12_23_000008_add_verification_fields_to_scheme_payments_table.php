<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 'scheme_payments' has no creating migration (legacy table). Adds a
     * verification layer that is kept separate from payment_status, which
     * already drives gold crediting and must not be touched: a cash payment
     * is credited immediately on entry, and verified_status only records a
     * later Super Admin review of that same payment.
     */
    public function up(): void
    {
        if (!Schema::hasTable('scheme_payments')) {
            return;
        }

        Schema::table('scheme_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('scheme_payments', 'verified_status')) {
                $table->boolean('verified_status')->default(0)->after('payment_status');
            }
            if (!Schema::hasColumn('scheme_payments', 'verified_by')) {
                $table->unsignedBigInteger('verified_by')->nullable()->after('verified_status');
            }
            if (!Schema::hasColumn('scheme_payments', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('verified_by');
            }
            if (!Schema::hasColumn('scheme_payments', 'verification_remarks')) {
                $table->string('verification_remarks', 500)->nullable()->after('verified_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('scheme_payments')) {
            return;
        }

        Schema::table('scheme_payments', function (Blueprint $table) {
            foreach (['verified_status', 'verified_by', 'verified_at', 'verification_remarks'] as $column) {
                if (Schema::hasColumn('scheme_payments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
