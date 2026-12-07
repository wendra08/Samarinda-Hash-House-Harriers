<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('payment_bank_name', 100)->nullable()->after('member_price');
            $table->string('payment_account_number', 60)->nullable()->after('payment_bank_name');
            $table->string('payment_account_holder', 150)->nullable()->after('payment_account_number');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'payment_bank_name',
                'payment_account_number',
                'payment_account_holder',
            ]);
        });
    }
};
