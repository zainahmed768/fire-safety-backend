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
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // Unique promo code
            $table->decimal('discount', 10, 2); // Discount value
            $table->enum('type', ['percentage', 'fixed'])->default('fixed'); // Discount type
            $table->date('start_date')->nullable(); // Optional start date
            $table->date('end_date')->nullable(); // Optional expiration date
            $table->integer('usage_limit')->nullable(); // Maximum number of uses
            $table->integer('used_count')->default(0); // Track usage count
            $table->boolean('is_active')->default(true); // Promo code status
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
    }
};
