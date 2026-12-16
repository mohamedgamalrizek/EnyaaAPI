<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE appointment_payments MODIFY payment_method ENUM('Cash','Online','Other','Wallet','UPI','Association') NULL DEFAULT NULL");
    }

    public function down(): void
    {
        if (DB::table('appointment_payments')->where('payment_method', 'Association')->exists()) {
            throw new \RuntimeException('Resolve association payments before rolling back.');
        }

        DB::statement("ALTER TABLE appointment_payments MODIFY payment_method ENUM('Cash','Online','Other','Wallet','UPI') NULL DEFAULT NULL");
    }
};
