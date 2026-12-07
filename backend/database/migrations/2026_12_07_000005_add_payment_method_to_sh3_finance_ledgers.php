<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sh3_finance_ledgers', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable()->after('source_type')->index();
        });

        // Backfill payment_method on existing inflow rows
        DB::table('sh3_finance_ledgers')
            ->where('source_type', 'membership_deduction')
            ->update(['payment_method' => 'wallet']);

        DB::table('sh3_finance_ledgers')
            ->where('source_type', 'sponsor_contribution')
            ->update(['payment_method' => 'transfer']);

        $paymentLedgers = DB::table('sh3_finance_ledgers')
            ->whereIn('source_type', ['event_payment', 'merchandise_sale'])
            ->whereNotNull('source_id')
            ->get(['id', 'source_id']);

        foreach ($paymentLedgers as $row) {
            $method = DB::table('payments')->where('id', $row->source_id)->value('payment_method');
            DB::table('sh3_finance_ledgers')
                ->where('id', $row->id)
                ->update(['payment_method' => $method ?: 'transfer']);
        }
    }

    public function down(): void
    {
        Schema::table('sh3_finance_ledgers', function (Blueprint $table) {
            $table->dropIndex(['payment_method']);
            $table->dropColumn('payment_method');
        });
    }
};
