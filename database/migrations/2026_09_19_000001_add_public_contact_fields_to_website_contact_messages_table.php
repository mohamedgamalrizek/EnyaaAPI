<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_contact_messages', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('id');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('country_code')->nullable()->after('email');
            $table->date('date')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('website_contact_messages', function (Blueprint $table) {
            $table->dropColumn([
                'first_name',
                'last_name',
                'country_code',
                'date',
            ]);
        });
    }
};
