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
            $table->string('scope', 20)->default('regular')->after('type')->index();
            $table->foreignId('event_id')->nullable()->after('source_id')->constrained('events')->nullOnDelete();
            $table->index(['scope', 'type', 'source_type'], 'idx_ledger_scope_type_source');
        });

        Schema::table('sh3_expenses', function (Blueprint $table) {
            $table->string('scope', 20)->default('regular')->after('category')->index();
        });

        // Backfill existing Major Event expenses & ledgers
        $majorEventIds = DB::table('events')
            ->join('categories', 'events.category_id', '=', 'categories.id')
            ->whereRaw('LOWER(TRIM(categories.name)) = ?', ['major events'])
            ->pluck('events.id')
            ->all();

        if ($majorEventIds !== []) {
            // 1. Expenses linked to a Major Event
            DB::table('sh3_expenses')
                ->whereIn('event_id', $majorEventIds)
                ->update(['scope' => 'major_event']);

            $majorExpenses = DB::table('sh3_expenses')
                ->whereIn('event_id', $majorEventIds)
                ->get(['id', 'event_id']);

            foreach ($majorExpenses as $exp) {
                DB::table('sh3_finance_ledgers')
                    ->where('source_type', 'operational_expense')
                    ->where('source_id', $exp->id)
                    ->update([
                        'scope' => 'major_event',
                        'event_id' => $exp->event_id,
                    ]);
            }

            // 2. Event registration payments linked to a Major Event
            $majorPaymentRows = DB::table('payments')
                ->join('event_participants', function ($join) {
                    $join->on('payments.paymentable_id', '=', 'event_participants.id')
                        ->where('payments.paymentable_type', '=', \App\Models\EventParticipant::class);
                })
                ->where('payments.payment_type', 'event_registration')
                ->whereIn('event_participants.event_id', $majorEventIds)
                ->get(['payments.id as payment_id', 'event_participants.event_id']);

            foreach ($majorPaymentRows as $row) {
                DB::table('sh3_finance_ledgers')
                    ->where('source_type', 'event_payment')
                    ->where('source_id', $row->payment_id)
                    ->update([
                        'scope' => 'major_event',
                        'event_id' => $row->event_id,
                    ]);
            }

            // 3. Sponsor contributions linked to a Major Event
            $majorContribRows = DB::table('sponsor_contributions')
                ->whereIn('event_id', $majorEventIds)
                ->get(['id', 'event_id']);

            foreach ($majorContribRows as $row) {
                DB::table('sh3_finance_ledgers')
                    ->where('source_type', 'sponsor_contribution')
                    ->where('source_id', $row->id)
                    ->update([
                        'scope' => 'major_event',
                        'event_id' => $row->event_id,
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('sh3_expenses', function (Blueprint $table) {
            $table->dropIndex(['scope']);
            $table->dropColumn('scope');
        });

        Schema::table('sh3_finance_ledgers', function (Blueprint $table) {
            $table->dropIndex('idx_ledger_scope_type_source');
            $table->dropIndex(['scope']);
            $table->dropConstrainedForeignId('event_id');
            $table->dropColumn('scope');
        });
    }
};
