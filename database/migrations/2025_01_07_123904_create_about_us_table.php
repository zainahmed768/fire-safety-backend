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
        Schema::create('about_us', function (Blueprint $table) {
            $table->id();
            $table->string('section_one_image')->nullable();
            $table->string('section_one_title')->nullable();
            $table->longText('section_one_description')->nullable();
            $table->string('section_one_title_two')->nullable();
            $table->longText('section_one_description_two')->nullable();
            $table->string('section_one_image_two')->nullable();
            $table->string('section_two_title')->nullable();
            $table->string('section_two_description')->nullable();
            $table->string('section_two_perc_one')->nullable();
            $table->string('section_two_perc_one_description')->nullable();
            $table->string('section_two_perc_two')->nullable();
            $table->string('section_two_perc_two_description')->nullable();
            $table->string('section_two_perc_three')->nullable();
            $table->string('section_two_perc_description')->nullable();
            $table->string('section_three_title')->nullable();
            $table->string('section_three_description')->nullable();
            $table->string('section_four_title')->nullable();
            $table->string('section_four_title_one')->nullable();
            $table->string('section_four_description_one')->nullable();
            $table->string('section_four_title_two')->nullable();
            $table->string('section_four_description_two')->nullable();
            $table->string('section_four_title_three')->nullable();
            $table->string('section_four_description_three')->nullable();
            $table->string('section_four_title_four')->nullable();
            $table->string('section_four_description_four')->nullable();
            $table->string('section_five_title')->nullable();
            $table->string('section_five_description')->nullable();
            $table->string('section_five_image')->nullable();
            $table->string('section_six_title')->nullable();
            $table->string('section_six_description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('about_us');
    }
};
