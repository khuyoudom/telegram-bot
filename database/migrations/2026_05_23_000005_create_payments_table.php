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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_code', 30)->unique(); // PM-XXXXXX
            $table->unsignedBigInteger('telegram_user_id');
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('type', 15)->default('deposit'); // 'deposit' or 'direct_purchase'
            $table->string('status', 15)->default('pending'); // 'pending', 'paid', 'expired', 'failed'
            $table->text('qr_payload')->nullable(); // EMVCo string
            $table->text('qr_image_url')->nullable(); // Local or public path to pre-generated QR code image
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('txn_id')->nullable()->unique(); // Bank transaction reference from ABA
            $table->json('raw_callback_payload')->nullable(); // Full bank callback log
            $table->timestamps();

            $table->foreign('telegram_user_id')->references('id')->on('telegram_users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
