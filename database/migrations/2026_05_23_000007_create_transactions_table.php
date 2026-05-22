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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wallet_id');
            $table->unsignedBigInteger('telegram_user_id');
            $table->string('type', 20); // 'deposit', 'purchase', 'referral_bonus', 'cashback', 'refund'
            $table->decimal('amount', 12, 2);
            $table->string('direction', 5); // 'in' or 'out'
            $table->string('description')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable(); // Can be order_id or payment_id depending on type
            $table->string('reference_type')->nullable(); // 'Order' or 'Payment'
            $table->timestamps();

            $table->foreign('wallet_id')->references('id')->on('wallets')->onDelete('cascade');
            $table->foreign('telegram_user_id')->references('id')->on('telegram_users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
