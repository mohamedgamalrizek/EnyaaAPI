<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('website_home_contents', function (Blueprint $table) {
            for ($i = 1; $i <= 6; $i++) {
                $table->string('review_image_' . $i)->nullable();
            }
        });
    }
    public function down(): void
    {
        Schema::table('website_home_contents', function (Blueprint $table) {
            for ($i = 1; $i <= 6; $i++) {
                $table->dropColumn('review_image_' . $i);
            }
        });
    }
};
