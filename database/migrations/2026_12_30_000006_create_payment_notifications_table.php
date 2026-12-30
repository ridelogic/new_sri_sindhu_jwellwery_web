<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_notifications', function (Blueprint $table) {
            $table->id();
            // Unique: one notification per credited payment, no matter how
            // many times the Razorpay callback/verification fires.
            $table->unsignedBigInteger('scheme_payment_id')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('user_scheme_id');
            $table->unsignedBigInteger('scheme_id');
            $table->string('customer_name')->nullable();
            $table->string('customer_mobile', 20)->nullable();
            $table->string('plan_name');
            $table->decimal('amount', 12, 2);
            $table->decimal('gateway_fee', 12, 2)->nullable();
            $table->decimal('gateway_gst', 12, 2)->nullable();
            $table->decimal('credited_amount', 12, 2)->nullable();
            $table->decimal('credited_grams', 12, 6)->nullable();
            $table->string('payment_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            // Shared read state: either role marking it read clears it for
            // both, since Super Admin and Admin see the same single event.
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_notifications');
    }
};
