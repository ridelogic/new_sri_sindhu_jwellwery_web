<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('golden_family_points_ledger')->count() > 0) {
            throw new \RuntimeException('golden_family_points_ledger has existing rows — stop and resolve the customer-identity mapping manually before running this migration.');
        }

        Schema::table('golden_family_points_ledger', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::table('golden_family_points_ledger', function (Blueprint $table) {
            $table->foreignId('golden_family_customer_id')->after('golden_family_member_id')
                ->constrained('golden_family_customers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('golden_family_points_ledger', function (Blueprint $table) {
            $table->dropForeign(['golden_family_customer_id']);
            $table->dropColumn('golden_family_customer_id');
        });

        Schema::table('golden_family_points_ledger', function (Blueprint $table) {
            $table->foreignId('user_id')->after('golden_family_member_id')->constrained('users')->cascadeOnDelete();
        });
    }
};
