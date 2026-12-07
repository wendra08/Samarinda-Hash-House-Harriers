<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE payments MODIFY COLUMN payment_method ENUM('transfer', 'cash', 'qris', 'points') NOT NULL DEFAULT 'transfer'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('payments')->where('payment_method', 'points')->update(['payment_method' => 'transfer']);
            DB::statement("ALTER TABLE payments MODIFY COLUMN payment_method ENUM('transfer', 'cash', 'qris') NOT NULL DEFAULT 'transfer'");
        }
    }
};
