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
        Schema::table('pages', function (Blueprint $table) {
            $table->string('home_banner_heading', 255)->nullable()->after("meta_description");
            $table->string("homepage_section_1_heading", 150)->nullable()->after("meta_description");
            $table->string("homepage_section_1_des", 150)->nullable()->after("meta_description");
            $table->string("homepage_banner_ticker", 100)->nullable()->after("meta_description");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('home_banner_heading');
            $table->dropColumn('homepage_section_1_heading');
            $table->dropColumn('homepage_section_1_des');
            $table->dropColumn('homepage_banner_ticker');
        });
    }
};
