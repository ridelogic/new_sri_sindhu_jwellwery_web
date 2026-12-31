<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('golden_family_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('golden_family_member_id')->constrained('golden_family_members')->cascadeOnDelete();
            // Denormalized alongside golden_family_member_id for direct lookup,
            // same pattern as scheme_payments carrying both user_scheme_id and
            // user_id.
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('bill_number', 100)->unique();
            $table->date('purchase_date');
            $table->decimal('purchase_amount', 12, 2);
            // Snapshots of golden_family_settings.reward_percentage and the
            // computed points AT THE TIME of this purchase — never
            // recalculated later, so a later change to the global
            // percentage never rewrites history.
            $table->decimal('reward_percentage_applied', 5, 2);
            $table->unsignedInteger('points_awarded');
            // Same idempotency convention as scheme_payments: one token per
            // form render, checked before the transaction and again in the
            // catch block, so a duplicate submit is never double-recorded.
            $table->string('idempotency_key', 36)->unique();
            // admins.id is a SIGNED int(11); match its signedness here.
            $table->integer('entered_by')->nullable();
            $table->timestamps();

            $table->foreign('entered_by')->references('id')->on('admins')->nullOnDelete();

            // Explicit short name: MySQL's 64-char identifier limit rejects
            // the auto-generated name for this column pair.
            $table->index(['golden_family_member_id', 'purchase_date'], 'gfc_purchases_member_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('golden_family_purchases');
    }
};
