<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('golden_family_points_ledger', function (Blueprint $table) {
            // Null for every entry that isn't a redemption debit (purchase
            // credits, and any future manual adjustment).
            $table->foreignId('golden_family_redemption_id')->nullable()->after('golden_family_purchase_id')
                ->constrained('golden_family_redemptions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('golden_family_points_ledger', function (Blueprint $table) {
            $table->dropConstrainedForeignId('golden_family_redemption_id');
        });
    }
};
