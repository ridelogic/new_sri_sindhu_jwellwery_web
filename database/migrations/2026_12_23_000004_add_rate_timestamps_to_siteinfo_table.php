<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dedicated "last updated" tracking per rate, independent of siteinfo's
     * shared updated_at (which the mobile API's existing updated_date field
     * relies on and must keep its current meaning).
     */
    public function up(): void
    {
        Schema::table('siteinfo', function (Blueprint $table) {
            $table->timestamp('gold_rate_updated_at')->nullable()->after('gold_rate');
            $table->timestamp('silver_rate_updated_at')->nullable()->after('silver_rate');
        });
    }

    public function down(): void
    {
        Schema::table('siteinfo', function (Blueprint $table) {
            $table->dropColumn(['gold_rate_updated_at', 'silver_rate_updated_at']);
        });
    }
};
