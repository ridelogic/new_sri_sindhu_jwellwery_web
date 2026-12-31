<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('golden_family_settings', function (Blueprint $table) {
            $table->id();
            // Singleton row, same convention as siteinfo: read via
            // GoldenFamilySetting::latest()->value('reward_percentage').
            // Intentionally not seeded here — Super Admin sets this in Phase 3;
            // no percentage is hardcoded.
            $table->decimal('reward_percentage', 5, 2);
            // admins.id is a SIGNED int(11); match its signedness here.
            $table->integer('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('updated_by')->references('id')->on('admins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('golden_family_settings');
    }
};
