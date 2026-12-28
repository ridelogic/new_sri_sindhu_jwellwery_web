<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * This table already exists in the live database (created directly,
     * outside migrations, before this project adopted them). This
     * migration only backfills tracking for a fresh/test database where
     * the table does not exist yet; it is a safe no-op otherwise.
     */
    public function up(): void
    {
        if (Schema::hasTable('siteinfo')) {
            return;
        }

        Schema::create('siteinfo', function (Blueprint $table) {
            $table->id();
            $table->decimal('gold_rate', 10, 2);
            $table->decimal('silver_rate', 10, 2);
            $table->decimal('gold_selling_price', 10, 2)->nullable();
            $table->decimal('silver_selling_price', 10, 2)->nullable();
            $table->string('logo_image')->nullable();
            $table->string('banner_image')->nullable();
            $table->string('banner_image1')->nullable();
            $table->string('banner_image2')->nullable();
            $table->string('banner_image3')->nullable();
            $table->string('splash_image')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Never drop a table this project did not create via migration.
    }
};
