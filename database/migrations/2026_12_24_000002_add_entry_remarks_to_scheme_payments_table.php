<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 'scheme_payments' has no creating migration (legacy table). Adds an
     * optional staff-entered note captured on the unified Add Payment form
     * at entry time — kept separate from verification_remarks/rejection_remarks,
     * which are a later reviewer's note, not the entering staff member's.
     */
    public function up(): void
    {
        if (!Schema::hasTable('scheme_payments')) {
            return;
        }

        Schema::table('scheme_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('scheme_payments', 'entry_remarks')) {
                $table->string('entry_remarks', 500)->nullable()->after('entered_by');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('scheme_payments')) {
            return;
        }

        Schema::table('scheme_payments', function (Blueprint $table) {
            if (Schema::hasColumn('scheme_payments', 'entry_remarks')) {
                $table->dropColumn('entry_remarks');
            }
        });
    }
};
