<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('golden_family_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('golden_family_member_id')->constrained('golden_family_members')->cascadeOnDelete();
            $table->enum('event_type', ['membership_created', 'purchase_recorded', 'points_credited']);
            $table->string('title');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // Explicit short name: MySQL's 64-char identifier limit rejects
            // the auto-generated name for this column pair.
            $table->index(['golden_family_member_id', 'is_read'], 'gfc_notifications_member_read_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('golden_family_notifications');
    }
};
