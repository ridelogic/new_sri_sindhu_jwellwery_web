<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('golden_family_points_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('golden_family_member_id')->constrained('golden_family_members')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // Null for manual admin adjustments that have no purchase behind them.
            $table->foreignId('golden_family_purchase_id')->nullable()
                ->constrained('golden_family_purchases')->nullOnDelete();
            $table->enum('transaction_type', ['credit', 'debit', 'adjustment']);
            $table->integer('points');
            // Running balance snapshot at this entry, so the current balance
            // never needs summing the whole ledger to display — but the
            // ledger itself, not this column, stays the source of truth.
            $table->integer('balance_after');
            $table->string('description', 255)->nullable();
            // admins.id is a SIGNED int(11); match its signedness here.
            $table->integer('created_by')->nullable();
            // Append-only: entries are never updated once written, so
            // historical points never change retroactively.
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('admins')->nullOnDelete();

            // Explicit short name: MySQL's 64-char identifier limit rejects
            // the auto-generated name for this column pair.
            $table->index(['golden_family_member_id', 'created_at'], 'gfc_ledger_member_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('golden_family_points_ledger');
    }
};
