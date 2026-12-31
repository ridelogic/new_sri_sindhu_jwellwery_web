<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('golden_family_redemption_rules', function (Blueprint $table) {
            $table->id();
            // "500 points = Rs.100" is one row here, not a formula — no
            // conversion rate is hardcoded anywhere in code.
            $table->unsignedInteger('points_required');
            $table->decimal('discount_amount', 10, 2);
            $table->boolean('is_active')->default(true);
            // admins.id is a SIGNED int(11); match its signedness here.
            $table->integer('created_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('admins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('golden_family_redemption_rules');
    }
};
