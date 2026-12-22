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
        // Check if the chapters table exists and drop the watch_time column if it exists
        if (Schema::hasTable('chapters') && Schema::hasColumn('chapters', 'watch_time')) {
            Schema::table('chapters', function (Blueprint $table) {
                $table->dropColumn('watch_time');
            });
        }

        // Create the user_chapters table if it doesn't already exist
        if (!Schema::hasTable('user_chapters')) {
            Schema::create('user_chapters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->foreignId('chapter_id')->constrained()->onDelete('cascade');
                $table->boolean('completed')->default(false);
                $table->decimal('watch_time', 8, 2)->nullable(); // Define the watch_time field with precision
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('chapters') && !Schema::hasColumn('chapters', 'watch_time')) {
            Schema::table('chapters', function (Blueprint $table) {
                $table->decimal('watch_time', 8, 2)->nullable();
            });
        }
        Schema::dropIfExists('user_chapters');
    }
};
