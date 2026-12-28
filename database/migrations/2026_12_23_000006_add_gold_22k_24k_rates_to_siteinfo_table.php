<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The website needs 22K and 24K gold rates shown separately. The only
     * existing gold field (siteinfo.gold_rate) is a single blended value
     * already relied on by the mobile API and is left untouched; these are
     * new, independent columns purpose-built for the public rate bar and
     * its admin inputs, each with its own "last updated" timestamp.
     */
    public function up(): void
    {
        Schema::table('siteinfo', function (Blueprint $table) {
            $table->decimal('gold_rate_22k', 10, 2)->nullable()->after('gold_rate_updated_at');
            $table->timestamp('gold_rate_22k_updated_at')->nullable()->after('gold_rate_22k');
            $table->decimal('gold_rate_24k', 10, 2)->nullable()->after('gold_rate_22k_updated_at');
            $table->timestamp('gold_rate_24k_updated_at')->nullable()->after('gold_rate_24k');
        });
    }

    public function down(): void
    {
        Schema::table('siteinfo', function (Blueprint $table) {
            $table->dropColumn([
                'gold_rate_22k',
                'gold_rate_22k_updated_at',
                'gold_rate_24k',
                'gold_rate_24k_updated_at',
            ]);
        });
    }
};
