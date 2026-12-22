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
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string("title", 200);
            $table->string('course_img');
            $table->string('slug');
            $table->string("short_des", 250);
            $table->text("description"); 
            $table->decimal("price", 8, 2); 
            $table->text("requirements")->nullable(); 
            $table->json("what_you_will_learn")->nullable(); 
            $table->json("course_includes")->nullable();
            $table->string("introductory_video")->nullable();
            $table->string('thumbnail')->nullable();
            $table->string('status', 60)->default('published');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
