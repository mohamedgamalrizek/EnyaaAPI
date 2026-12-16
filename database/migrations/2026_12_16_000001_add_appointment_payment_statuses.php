<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE appointments MODIFY payment_status ENUM('Paid','Unpaid','Partially Paid','Refunded','Deferred','Pending') NULL DEFAULT NULL");
    }

    public function down(): void
    {
        if (DB::table('appointments')->whereIn('payment_status', ['Deferred', 'Pending'])->exists()) {
            throw new \RuntimeException('Resolve deferred and pending appointment payments before rolling back.');
        }

        DB::statement("ALTER TABLE appointments MODIFY payment_status ENUM('Paid','Unpaid','Partially Paid','Refunded') NULL DEFAULT NULL");
    }
};
