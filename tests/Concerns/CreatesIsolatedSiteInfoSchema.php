<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A self-contained, per-test SQLite schema for the `siteinfo` table only —
 * used exclusively by BannerPermissionTest. `siteinfo` is a legacy table
 * (no CREATE migration touches a live database — see
 * 2026_12_23_000002_create_siteinfo_table.php's own "already exists in the
 * live database" guard), so it only reaches its real shape by replaying
 * every migration that alters it, in order, against a database that
 * already has it. Two unrelated migrations elsewhere in this project —
 * 2026_12_30_000007_set_permanent_extra_collection_payment_fee_defaults.php
 * and
 * 2026_12_31_000009_add_points_redeemed_event_type_to_golden_family_notifications_table.php
 * — use raw MySQL-only `ALTER TABLE ... MODIFY ... ENUM(...)` syntax that
 * SQLite cannot parse at all, so a full `artisan migrate` run can never
 * complete against an in-memory SQLite connection, regardless of table
 * ordering. Neither file is read, run, or modified by this trait.
 *
 * This trait never calls `artisan migrate` and never touches
 * Illuminate\Foundation\Testing\RefreshDatabaseState's shared, process-wide
 * $migrated flag (which every other RefreshDatabase-based test class in
 * this project relies on for its own, real, MySQL-only schema) — so it
 * cannot affect any other test class. It rebuilds `siteinfo` from scratch
 * at the start of every single test method, which both guarantees an
 * empty, isolated table per test and makes this trait correct whether the
 * underlying SQLite connection is fresh or reused between tests.
 *
 * The columns below mirror `siteinfo` as left by, in order:
 *   - 2026_12_23_000002_create_siteinfo_table.php
 *   - 2026_12_23_000003_add_website_settings_fields_to_siteinfo_table.php
 *   - 2026_12_23_000004_add_rate_timestamps_to_siteinfo_table.php
 *   - 2026_12_23_000006_add_gold_22k_24k_rates_to_siteinfo_table.php
 *   - 2026_12_30_000003_add_payment_calculation_mode_to_siteinfo_table.php
 *   - 2026_12_30_000007_set_permanent_extra_collection_payment_fee_defaults.php
 *     (only its final default value, 'EXTRA_COLLECTION', is mirrored below;
 *     that migration's own raw SQL is never executed by this trait)
 */
trait CreatesIsolatedSiteInfoSchema
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->rebuildSiteInfoTestSchema();
    }

    protected function rebuildSiteInfoTestSchema(): void
    {
        Schema::dropIfExists('siteinfo');

        Schema::create('siteinfo', function (Blueprint $table) {
            $table->id();

            // 2026_12_23_000003_add_website_settings_fields_to_siteinfo_table.php
            $table->string('company_name')->nullable();
            $table->text('company_description')->nullable();
            $table->text('footer_description')->nullable();
            $table->string('primary_mobile', 20)->nullable();
            $table->string('secondary_mobile', 20)->nullable();
            $table->string('whatsapp_number', 20)->nullable();
            $table->string('email')->nullable();
            $table->text('office_address')->nullable();
            $table->string('maps_url')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('youtube_url')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('playstore_url')->nullable();
            $table->string('appstore_url')->nullable();

            // 2026_12_23_000002_create_siteinfo_table.php (+ 000004 timestamps)
            $table->decimal('gold_rate', 10, 2);
            $table->timestamp('gold_rate_updated_at')->nullable();
            $table->decimal('silver_rate', 10, 2);
            $table->timestamp('silver_rate_updated_at')->nullable();
            $table->decimal('gold_selling_price', 10, 2)->nullable();
            $table->decimal('silver_selling_price', 10, 2)->nullable();

            // 2026_12_30_000003_add_payment_calculation_mode_to_siteinfo_table.php
            // + 2026_12_30_000007's final default value mirrored, not its SQL.
            $table->string('payment_calculation_mode', 20)->default('EXTRA_COLLECTION');

            $table->string('logo_image')->nullable();
            $table->string('banner_image')->nullable();
            $table->string('banner_image1')->nullable();
            $table->string('banner_image2')->nullable();
            $table->string('banner_image3')->nullable();
            $table->string('splash_image')->nullable();

            // 2026_12_23_000006_add_gold_22k_24k_rates_to_siteinfo_table.php
            $table->decimal('gold_rate_22k', 10, 2)->nullable();
            $table->timestamp('gold_rate_22k_updated_at')->nullable();
            $table->decimal('gold_rate_24k', 10, 2)->nullable();
            $table->timestamp('gold_rate_24k_updated_at')->nullable();

            $table->timestamps();
        });
    }
}
