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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('name_en');
            $table->string('name_kh');
            $table->decimal('price_usd', 10, 2);
            $table->integer('stock_count')->default(0); // If 0 and auto stock is off, out of stock
            $table->boolean('is_auto_stock')->default(true); // Unlimited stocks or dynamic delivery
            $table->string('status', 10)->default('active'); // 'active', 'inactive'
            $table->text('description_en')->nullable();
            $table->text('description_kh')->nullable();
            $table->string('image_url')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
