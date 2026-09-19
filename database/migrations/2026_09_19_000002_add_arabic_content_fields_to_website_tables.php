<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_home_contents', function (Blueprint $table) {
            $table->string('hero_title_ar')->nullable()->after('hero_title');
            $table->text('hero_description_ar')->nullable()->after('hero_description');
            $table->text('hero_sub_description_ar')->nullable()->after('hero_sub_description');
            $table->string('hero_button_text_ar')->nullable()->after('hero_button_text');
            $table->string('features_title_ar')->nullable()->after('features_title');
            $table->text('features_description_ar')->nullable()->after('features_description');
            $table->string('cta_title_ar')->nullable()->after('cta_title');
            $table->text('cta_description_ar')->nullable()->after('cta_description');
            $table->string('cta_first_title_ar')->nullable()->after('cta_first_title');
            $table->string('cta_second_title_ar')->nullable()->after('cta_second_title');
            $table->string('cta_button_text_ar')->nullable()->after('cta_button_text');
        });

        Schema::table('website_home_features', function (Blueprint $table) {
            $table->string('title_ar')->nullable()->after('title');
            $table->text('description_ar')->nullable()->after('description');
        });

        Schema::table('website_about_contents', function (Blueprint $table) {
            $table->text('description_ar')->nullable()->after('description');
            $table->string('section_one_title_ar')->nullable()->after('section_one_title');
            $table->text('section_one_description_ar')->nullable()->after('section_one_description');
            $table->string('section_two_title_ar')->nullable()->after('section_two_title');
            $table->text('section_two_description_one_ar')->nullable()->after('section_two_description_one');
            $table->text('section_two_description_two_ar')->nullable()->after('section_two_description_two');
            $table->text('section_two_description_three_ar')->nullable()->after('section_two_description_three');
        });

        Schema::table('blog_categories', function (Blueprint $table) {
            $table->string('name_ar')->nullable()->after('name');
        });

        Schema::table('blogs', function (Blueprint $table) {
            $table->string('title_ar')->nullable()->after('title');
            $table->text('description_ar')->nullable()->after('description');
            $table->longText('content_ar')->nullable()->after('content');
        });

        Schema::table('website_faqs', function (Blueprint $table) {
            $table->string('question_ar')->nullable()->after('question');
            $table->text('answer_ar')->nullable()->after('answer');
        });
    }

    public function down(): void
    {
        Schema::table('website_home_contents', function (Blueprint $table) {
            $table->dropColumn([
                'hero_title_ar',
                'hero_description_ar',
                'hero_sub_description_ar',
                'hero_button_text_ar',
                'features_title_ar',
                'features_description_ar',
                'cta_title_ar',
                'cta_description_ar',
                'cta_first_title_ar',
                'cta_second_title_ar',
                'cta_button_text_ar',
            ]);
        });

        Schema::table('website_home_features', function (Blueprint $table) {
            $table->dropColumn(['title_ar', 'description_ar']);
        });

        Schema::table('website_about_contents', function (Blueprint $table) {
            $table->dropColumn([
                'description_ar',
                'section_one_title_ar',
                'section_one_description_ar',
                'section_two_title_ar',
                'section_two_description_one_ar',
                'section_two_description_two_ar',
                'section_two_description_three_ar',
            ]);
        });

        Schema::table('blog_categories', function (Blueprint $table) {
            $table->dropColumn('name_ar');
        });

        Schema::table('blogs', function (Blueprint $table) {
            $table->dropColumn(['title_ar', 'description_ar', 'content_ar']);
        });

        Schema::table('website_faqs', function (Blueprint $table) {
            $table->dropColumn(['question_ar', 'answer_ar']);
        });
    }
};
