<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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

    public function down(): void
    {
        Schema::dropIfExists('gold_rates');
    }
};
