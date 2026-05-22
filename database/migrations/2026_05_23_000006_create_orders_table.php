<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 30)->unique(); // ORD-XXXXXX
            $table->unsignedBigInteger('telegram_user_id');
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('payment_id')->nullable(); // Set if paid via QR directly
            $table->string('player_id');
            $table->string('zone_id')->nullable();
            $table->decimal('price_usd', 10, 2);
            $table->string('status', 15)->default('pending'); // 'pending', 'processing', 'completed', 'cancelled'
            $table->string('payment_method', 15)->default('wallet'); // 'wallet' or 'khqr'
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('telegram_user_id')->references('id')->on('telegram_users')->onDelete('cascade');
            $table->foreign('service_id')->references('id')->on('services')->onDelete('cascade');
            $table->foreign('payment_id')->references('id')->on('payments')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
