<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The session-based (morning/afternoon/evening, 22K/24K) gold_rates
     * table is replaced by two single-current-value columns on siteinfo
     * (gold_rate, silver_rate — already used by the mobile API). The table
     * held zero rows at the time of this migration, so no historical data
     * is lost; the schema is restored in down() for reversibility only.
     */
    public function up(): void
    {
        Schema::dropIfExists('gold_rates');
    }

    public function down(): void
    {
        Schema::create('gold_rates', function (Blueprint $table) {
            $table->id();
            $table->date('rate_date');
            $table->enum('session', ['morning', 'afternoon', 'evening']);
            $table->decimal('rate_22k', 10, 2);
            $table->decimal('rate_24k', 10, 2);
            $table->integer('admin_id')->nullable();
            $table->timestamps();

            $table->index(['rate_date', 'session']);
        });
    }
};
