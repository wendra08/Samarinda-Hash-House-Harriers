<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Participant;
use App\Models\Sh3Expense;
use App\Models\Sh3FinanceLedger;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    /**
     * Record cash inflow into SH3 Finance Ledger.
     */
    public function recordInflow(
        string $sourceType,
        int $amount,
        string $reference,
        string $description,
        ?int $sourceId = null,
        ?int $createdBy = null,
        string $scope = Sh3FinanceLedger::SCOPE_REGULAR,
        ?int $eventId = null,
        ?string $paymentMethod = null
    ): Sh3FinanceLedger {
        return Sh3FinanceLedger::create([
            'type' => 'IN',
            'scope' => $scope,
            'source_type' => $sourceType,
            'payment_method' => $paymentMethod ?? ($sourceType === 'membership_deduction' ? 'wallet' : 'transfer'),
            'source_id' => $sourceId,
            'event_id' => $eventId,
            'amount' => $amount,
            'reference' => $reference,
            'description' => $description,
            'recorded_at' => now(),
            'created_by' => $createdBy,
        ]);
    }

    /**
     * Record operational expense (cash outflow) by Admin/Bendahara.
     */
    public function recordExpense(array $data, int $userId): Sh3Expense
    {
        return DB::transaction(function () use ($data, $userId) {
            $eventId = ! empty($data['event_id']) ? (int) $data['event_id'] : null;
            $scope = $data['scope'] ?? Sh3Expense::SCOPE_REGULAR;

            if ($eventId) {
                $event = Event::with('category')->find($eventId);
                if ($event?->isMajorEvent()) {
                    $scope = Sh3Expense::SCOPE_MAJOR_EVENT;
                }
            }

            $expense = Sh3Expense::create([
                'category' => $data['category'],
                'scope' => $scope,
                'event_id' => $eventId,
                'amount' => (int) $data['amount'],
                'expense_date' => $data['expense_date'] ?? now()->toDateString(),
                'receipt_proof' => $data['receipt_proof'] ?? null,
                'description' => $data['description'],
                'recorded_by' => $userId,
            ]);

            Sh3FinanceLedger::create([
                'type' => 'OUT',
                'scope' => $scope,
                'source_type' => 'operational_expense',
                'source_id' => $expense->id,
                'event_id' => $eventId,
                'amount' => (int) $expense->amount,
                'reference' => 'EXP-' . str_pad((string) $expense->id, 5, '0', STR_PAD_LEFT),
                'description' => "[{$expense->categoryLabel()}] {$expense->description}",
                'recorded_at' => now(),
                'created_by' => $userId,
            ]);

            return $expense;
        }, 3);
    }

    /**
     * Get overall financial metrics for Admin Regular Finance Dashboard (excludes Major Events).
     */
    public function getDashboardSummary(?int $year = null, bool $allYears = false): array
    {
        // Ensure weekly Sunday membership e-wallet deductions are up to date
        app(MemberWalletService::class)->processWeeklySundayDeductions();

        if (!$allYears && $year === null) {
            $year = (int) date('Y');
        }

        $ledgerQuery = Sh3FinanceLedger::regular();
        if (!$allYears && $year !== null) {
            $ledgerQuery->whereYear('recorded_at', $year);
        }

        // 1. Total Member Wallet (Dana titipan yang masih mengendap di seluruh member)
        $totalMemberWalletBalance = (int) Participant::sum('wallet_balance');

        // 2. Breakdown Uang Masuk ke SH3 Reguler (tanpa membership_forfeit & tanpa Major Event)
        $inflows = (clone $ledgerQuery)
            ->where('type', 'IN')
            ->whereIn('source_type', [
                'membership_deduction',
                'event_payment',
                'sponsor_contribution',
                'merchandise_sale',
            ])
            ->selectRaw('source_type, SUM(amount) as total')
            ->groupBy('source_type')
            ->pluck('total', 'source_type');

        $membershipDeduction = (int) ($inflows['membership_deduction'] ?? 0);
        $eventPayment = (int) ($inflows['event_payment'] ?? 0);
        $sponsorContribution = (int) ($inflows['sponsor_contribution'] ?? 0);
        $merchandiseSale = (int) ($inflows['merchandise_sale'] ?? 0);

        $totalSh3Inflow = $membershipDeduction + $eventPayment + $sponsorContribution + $merchandiseSale;

        // 2b. Pemisahan Pemasukan Tunai vs Non-Tunai
        $inflowCash = (int) (clone $ledgerQuery)
            ->where('type', 'IN')
            ->whereIn('source_type', ['membership_deduction', 'event_payment', 'sponsor_contribution', 'merchandise_sale'])
            ->where('payment_method', 'cash')
            ->sum('amount');
        $inflowNonCash = max(0, $totalSh3Inflow - $inflowCash);

        // 3. Pengeluaran SH3 Reguler
        $totalSh3Expense = (int) (clone $ledgerQuery)
            ->where('type', 'OUT')
            ->sum('amount');

        // 4. Saldo Bersih SH3 Reguler yang Siap Digunakan (boleh minus jika defisit)
        $sh3AvailableBalance = $totalSh3Inflow - $totalSh3Expense;

        // 5. Total Uang Fisik di Rekening Bank Reguler (Saldo SH3 + Saldo Titipan Member)
        $totalPhysicalBankEstimate = $sh3AvailableBalance + $totalMemberWalletBalance;

        // 6. Pengeluaran Reguler per Kategori
        $expenseQuery = Sh3Expense::regular();
        if (!$allYears && $year !== null) {
            $expenseQuery->whereYear('expense_date', $year);
        }
        $expensesByCategory = $expenseQuery
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->all();

        return [
            'year' => $allYears ? 'all' : $year,
            'is_all_years' => $allYears,
            'total_member_wallet_balance' => $totalMemberWalletBalance,
            'sh3_available_balance' => $sh3AvailableBalance,
            'total_sh3_inflow' => $totalSh3Inflow,
            'inflow_cash' => $inflowCash,
            'inflow_non_cash' => $inflowNonCash,
            'total_sh3_expense' => $totalSh3Expense,
            'total_physical_bank_estimate' => $totalPhysicalBankEstimate,
            'inflows' => [
                'membership_deduction' => $membershipDeduction,
                'event_payment' => $eventPayment,
                'sponsor_contribution' => $sponsorContribution,
                'merchandise_sale' => $merchandiseSale,
            ],
            'expenses_by_category' => $expensesByCategory,
        ];
    }

    /**
     * Get isolated financial metrics for Major Events (optional filter by specific Major Event and/or year).
     */
    public function getMajorEventSummary(?int $eventId = null, ?int $year = null, bool $allYears = false): array
    {
        if (!$allYears && $year === null) {
            $year = (int) date('Y');
        }

        $ledgerQuery = Sh3FinanceLedger::majorEvent();
        if ($eventId !== null) {
            $ledgerQuery->where('event_id', $eventId);
        }
        if (!$allYears && $year !== null) {
            $ledgerQuery->whereYear('recorded_at', $year);
        }

        $inflows = (clone $ledgerQuery)
            ->where('type', 'IN')
            ->whereIn('source_type', ['event_payment', 'sponsor_contribution'])
            ->selectRaw('source_type, SUM(amount) as total')
            ->groupBy('source_type')
            ->pluck('total', 'source_type');

        $ticketInflow = (int) ($inflows['event_payment'] ?? 0);
        $sponsorInflow = (int) ($inflows['sponsor_contribution'] ?? 0);
        $totalInflow = $ticketInflow + $sponsorInflow;

        $inflowCash = (int) (clone $ledgerQuery)
            ->where('type', 'IN')
            ->whereIn('source_type', ['event_payment', 'sponsor_contribution'])
            ->where('payment_method', 'cash')
            ->sum('amount');
        $inflowNonCash = max(0, $totalInflow - $inflowCash);

        $totalExpense = (int) (clone $ledgerQuery)
            ->where('type', 'OUT')
            ->sum('amount');

        $netBalance = $totalInflow - $totalExpense;

        $expenseQuery = Sh3Expense::majorEvent();
        if ($eventId !== null) {
            $expenseQuery->where('event_id', $eventId);
        }
        if (!$allYears && $year !== null) {
            $expenseQuery->whereYear('expense_date', $year);
        }
        $expensesByCategory = $expenseQuery
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->all();

        return [
            'year' => $allYears ? 'all' : $year,
            'is_all_years' => $allYears,
            'event_id' => $eventId,
            'ticket_inflow' => $ticketInflow,
            'sponsor_inflow' => $sponsorInflow,
            'total_inflow' => $totalInflow,
            'inflow_cash' => $inflowCash,
            'inflow_non_cash' => $inflowNonCash,
            'total_expense' => $totalExpense,
            'net_balance' => $netBalance,
            'expenses_by_category' => $expensesByCategory,
        ];
    }
}

