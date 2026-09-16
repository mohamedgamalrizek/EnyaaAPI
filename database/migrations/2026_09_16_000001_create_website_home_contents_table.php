<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_home_contents', function (Blueprint $table) {
            $table->id();
            $table->string('hero_banner')->nullable();
            $table->string('hero_title')->nullable();
            $table->text('hero_description')->nullable();
            $table->text('hero_sub_description')->nullable();
            $table->string('hero_button_text')->nullable();
            $table->string('hero_button_href')->nullable();
            $table->string('features_title')->nullable();
            $table->text('features_description')->nullable();
            $table->string('cta_title')->nullable();
            $table->text('cta_description')->nullable();
            $table->string('cta_first_icon')->nullable();
            $table->string('cta_first_title')->nullable();
            $table->string('cta_second_icon')->nullable();
            $table->string('cta_second_title')->nullable();
            $table->string('cta_button_text')->nullable();
            $table->string('cta_button_href')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_home_contents');
    }
};
