<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 'scheme_payments' has no creating migration (legacy table). Adds the
     * columns needed for the UPI entry/verification/rejection workflow and
     * for recording which staff member entered a payment (Cash and UPI
     * alike). payment_status keeps its existing meaning (0=pending,
     * 1=paid/credited, 3=cancelled) and gains 2=rejected for UPI only;
     * verified_status/verified_by/verified_at/verification_remarks are
     * reused as-is for the UPI approve path. Rejection gets its own
     * separate columns so it never collides with the existing cash
     * verification review flag.
     */
    public function up(): void
    {
        if (!Schema::hasTable('scheme_payments')) {
            return;
        }

        Schema::table('scheme_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('scheme_payments', 'entered_by')) {
                $table->unsignedBigInteger('entered_by')->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('scheme_payments', 'transaction_reference')) {
                $table->string('transaction_reference', 100)->nullable()->unique()->after('payment_type');
            }
            if (!Schema::hasColumn('scheme_payments', 'screenshot_path')) {
                $table->string('screenshot_path', 255)->nullable()->after('transaction_reference');
            }
            if (!Schema::hasColumn('scheme_payments', 'rejected_by')) {
                $table->unsignedBigInteger('rejected_by')->nullable()->after('verification_remarks');
            }
            if (!Schema::hasColumn('scheme_payments', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            }
            if (!Schema::hasColumn('scheme_payments', 'rejection_remarks')) {
                $table->string('rejection_remarks', 500)->nullable()->after('rejected_at');
            }
            if (!Schema::hasColumn('scheme_payments', 'previous_payment_id')) {
                $table->unsignedBigInteger('previous_payment_id')->nullable()->after('rejection_remarks');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('scheme_payments')) {
            return;
        }

        Schema::table('scheme_payments', function (Blueprint $table) {
            foreach ([
                'entered_by',
                'transaction_reference',
                'screenshot_path',
                'rejected_by',
                'rejected_at',
                'rejection_remarks',
                'previous_payment_id',
            ] as $column) {
                if (Schema::hasColumn('scheme_payments', $column)) {
                    if ($column === 'transaction_reference') {
                        $table->dropUnique(['transaction_reference']);
                    }
                    $table->dropColumn($column);
                }
            }
        });
    }
};
