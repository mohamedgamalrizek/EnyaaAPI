<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_about_contents', function (Blueprint $table) {
            $table->id();
            $table->text('description')->nullable();
            $table->string('section_one_title')->nullable();
            $table->text('section_one_description')->nullable();
            $table->json('section_one_images')->nullable();
            $table->string('section_two_title')->nullable();
            $table->text('section_two_description_one')->nullable();
            $table->text('section_two_description_two')->nullable();
            $table->text('section_two_description_three')->nullable();
            $table->string('section_two_image_one')->nullable();
            $table->string('section_two_image_two')->nullable();
            $table->string('section_two_image_three')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_about_contents');
    }
};
