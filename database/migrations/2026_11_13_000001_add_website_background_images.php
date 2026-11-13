<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_home_contents', function (Blueprint $table) {
            $table->string('hero_banner_2')->nullable();
            $table->string('hero_banner_3')->nullable();
        });
        Schema::table('website_about_contents', function (Blueprint $table) {
            $table->string('description_background_image')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('website_home_contents', function (Blueprint $table) {
            $table->dropColumn(['hero_banner_2', 'hero_banner_3']);
        });
        Schema::table('website_about_contents', function (Blueprint $table) {
            $table->dropColumn('description_background_image');
        });
    }
};
