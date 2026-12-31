<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * This API has no bearer-token/session auth anywhere: every existing
 * endpoint trusts a plain user_id the client sends in the request body
 * (confirmed by reading every Api controller — no middleware is applied to
 * any route in routes/api.php). That is unchanged and out of scope here.
 *
 * The new Golden Family Club customer endpoints must not repeat that
 * pattern: a customer's GFC balance and redemption are too sensitive to
 * trust from an unverified user_id. This column is the minimal addition
 * needed — a random opaque token issued once at the EXISTING OTP-verify
 * step (no new login screen, no new login endpoint) and required as a
 * bearer token only by the new GFC routes. Every other existing endpoint
 * is completely unaffected: nothing reads this column except the new GFC
 * auth middleware and verifyOtp()'s own write to it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'api_token')) {
                $table->string('api_token', 80)->nullable()->unique()->after('device_token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'api_token')) {
                $table->dropColumn('api_token');
            }
        });
    }
};
