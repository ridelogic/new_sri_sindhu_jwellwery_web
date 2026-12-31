<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * GFC now maintains its own independent customer identity
 * (golden_family_customers), separate from the Gold Savings Scheme's
 * users table. This retargets the membership's customer reference.
 *
 * Safe to run as a drop+add rather than a value-preserving rename: every
 * golden_family_members row was confirmed empty (0 rows) before this
 * migration was written — there is no existing data to remap.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('golden_family_members')->count() > 0) {
            throw new \RuntimeException('golden_family_members has existing rows — stop and resolve the customer-identity mapping manually before running this migration.');
        }

        Schema::table('golden_family_members', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::table('golden_family_members', function (Blueprint $table) {
            $table->foreignId('golden_family_customer_id')->after('id')
                ->unique() // one GFC customer, one GFC membership
                ->constrained('golden_family_customers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('golden_family_members', function (Blueprint $table) {
            $table->dropForeign(['golden_family_customer_id']);
            $table->dropUnique(['golden_family_customer_id']);
            $table->dropColumn('golden_family_customer_id');
        });

        Schema::table('golden_family_members', function (Blueprint $table) {
            $table->foreignId('user_id')->after('id')->unique()->constrained('users')->cascadeOnDelete();
        });
    }
};
