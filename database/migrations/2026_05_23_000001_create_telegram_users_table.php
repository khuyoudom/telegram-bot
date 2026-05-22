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
        Schema::create('telegram_users', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary(); // Telegram User ID
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('username')->nullable();
            $table->unsignedBigInteger('chat_id')->unique();
            $table->string('language', 5)->default('en'); // 'en' or 'kh'
            $table->string('status', 10)->default('active'); // 'active' or 'banned'
            $table->string('referral_code', 20)->unique();
            $table->unsignedBigInteger('referred_by')->nullable();
            $table->unsignedInteger('referrals_count')->default(0);
            $table->string('current_step')->nullable(); // For Telegram conversation states
            $table->json('temp_data')->nullable(); // Temporary step data for multi-step bot flows
            $table->timestamps();

            $table->foreign('referred_by')->references('id')->on('telegram_users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_users');
    }
};
