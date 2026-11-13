<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('website_service_sections', function (Blueprint $table) {
            $table->text('youtube_video_url_1')->nullable();
            $table->text('youtube_video_url_2')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('website_service_sections', function (Blueprint $table) {
            $table->dropColumn(['youtube_video_url_1', 'youtube_video_url_2']);
        });
    }
};
