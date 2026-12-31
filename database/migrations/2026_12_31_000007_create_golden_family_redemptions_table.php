<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('golden_family_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('golden_family_member_id')->constrained('golden_family_members')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // nullOnDelete, not cascade: a rule can be deactivated but there is
            // no delete affordance today — if one is ever added, past
            // redemption history must still survive it.
            // Explicit short FK name: MySQL's 64-char identifier limit
            // rejects the auto-generated name for this column.
            $table->foreignId('golden_family_redemption_rule_id')->nullable();
            // Snapshots of the rule at the moment of redemption — a later
            // edit to the rule's points/discount must never rewrite history,
            // the same principle already used for purchases/reward_percentage.
            $table->unsignedInteger('points_redeemed');
            $table->decimal('discount_amount', 12, 2);
            // Optional context the admin enters for the bill this discount is
            // being applied against — not a foreign key to any purchase, since
            // a redemption is not necessarily tied to a recorded GFC purchase.
            $table->string('bill_reference', 100)->nullable();
            $table->decimal('bill_amount', 12, 2)->nullable();
            $table->decimal('payable_amount', 12, 2)->nullable();
            // Same idempotency convention as purchases: one token per form
            // render, checked before the transaction and again in the catch
            // block, so a duplicate submit is never double-processed.
            $table->string('idempotency_key', 36)->unique();
            // admins.id is a SIGNED int(11); match its signedness here.
            $table->integer('created_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('admins')->nullOnDelete();
            $table->foreign('golden_family_redemption_rule_id', 'gfc_redemptions_rule_fk')
                ->references('id')->on('golden_family_redemption_rules')->nullOnDelete();

            $table->index(['golden_family_member_id', 'created_at'], 'gfc_redemptions_member_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('golden_family_redemptions');
    }
};
