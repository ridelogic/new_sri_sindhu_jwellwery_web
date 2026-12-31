<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL has no ALTER ... ADD VALUE for enums — the column is redefined
        // with the enlarged value list, which is safe and non-destructive:
        // existing rows keep whichever value they already hold.
        DB::statement("ALTER TABLE golden_family_notifications MODIFY event_type ENUM('membership_created', 'purchase_recorded', 'points_credited', 'points_redeemed') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE golden_family_notifications MODIFY event_type ENUM('membership_created', 'purchase_recorded', 'points_credited') NOT NULL");
    }
};
