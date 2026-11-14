<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Sh3Expense;
use App\Models\Sh3FinanceLedger;
use App\Services\FileService;
use App\Services\FinanceExportService;
use App\Services\FinanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FinanceController extends Controller
{
    public function __construct(
        private FinanceService $financeService,
        private FinanceExportService $financeExportService,
        private FileService $fileService,
    ) {}

    /**
     * Dashboard Keuangan SH3
     */
    public function index(Request $request)
    {
        $yearInput = $request->input('year');
        $isAllYears = ($yearInput === 'all');
        $year = $isAllYears ? 'all' : ($request->integer('year') ?: (int) date('Y'));

        $summary = $this->financeService->getDashboardSummary($isAllYears ? null : (int) $year, $isAllYears);

        $ledgerQuery = Sh3FinanceLedger::with('creator')
            ->where('source_type', '!=', 'membership_forfeit');
        if (!$isAllYears) {
            $ledgerQuery->whereYear('recorded_at', (int) $year);
        }

        $ledgers = $ledgerQuery->latest('recorded_at')
            ->paginate(15)
            ->withQueryString();

        $currentYear = (int) date('Y');
        $availableYears = Sh3FinanceLedger::selectRaw('DISTINCT YEAR(recorded_at) as yr')
            ->pluck('yr')
            ->merge(Sh3Expense::selectRaw('DISTINCT YEAR(expense_date) as yr')->pluck('yr'))
            ->merge([$currentYear, $currentYear - 2, $currentYear - 1, $currentYear + 1, $currentYear + 2, 2026])
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        return view('finances.index', compact('summary', 'ledgers', 'year', 'availableYears'));
    }

    /**
     * Download Laporan Tutup Buku Tahunan (31 Desember) dalam format Excel (.xlsx)
     */
    public function exportExcel(Request $request)
    {
        $yearInput = $request->input('year');
        $isAllYears = ($yearInput === 'all');
        $year = $isAllYears ? null : ($request->integer('year') ?: (int) date('Y'));

        $export = $this->financeExportService->exportAnnualClosing(
            $year,
            $isAllYears,
            $request->user()?->name
        );

        return response()->download(
            $export['path'],
            $export['filename'],
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    /**
     * Monitor Saldo & Kontribusi Member (Livewire reactive component)
     */
    public function members()
    {
        return view('finances.members');
    }

    /**
     * Pengeluaran SH3
     */
    public function expenses(Request $request)
    {
        $category = $request->string('category')->toString();
        $yearInput = $request->input('year');
        $isAllYears = ($yearInput === 'all');
        $year = $isAllYears ? 'all' : ($request->integer('year') ?: (int) date('Y'));

        $query = Sh3Expense::with(['recorder', 'event']);

        if (!$isAllYears) {
            $query->whereYear('expense_date', (int) $year);
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        $expenses = $query->latest('expense_date')
            ->paginate(15)
            ->withQueryString();

        $events = Event::latest('start_date')->limit(50)->get(['id', 'title']);
        $categories = Sh3Expense::CATEGORIES;

        $totalQuery = Sh3Expense::query();
        if (!$isAllYears) {
            $totalQuery->whereYear('expense_date', (int) $year);
        }
        $totalExpensesYear = (int) $totalQuery->sum('amount');

        $currentYear = (int) date('Y');
        $availableYears = Sh3Expense::selectRaw('DISTINCT YEAR(expense_date) as yr')
            ->pluck('yr')
            ->merge(Sh3FinanceLedger::selectRaw('DISTINCT YEAR(recorded_at) as yr')->pluck('yr'))
            ->merge([$currentYear, $currentYear - 2, $currentYear - 1, $currentYear + 1, $currentYear + 2, 2026])
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        return view('finances.expenses', compact('expenses', 'events', 'categories', 'year', 'category', 'totalExpensesYear', 'availableYears'));
    }

    /**
     * Catat Pengeluaran Baru
     */
    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|in:' . implode(',', array_keys(Sh3Expense::CATEGORIES)),
            'amount' => 'required|integer|min:1000|max:1000000000',
            'expense_date' => 'required|date',
            'description' => 'required|string|max:1000',
            'event_id' => 'nullable|integer|exists:events,id',
            'receipt_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($request->hasFile('receipt_proof')) {
            $data['receipt_proof'] = $this->fileService->upload($request->file('receipt_proof'), 'expenses');
        }

        $userId = (int) ($request->user()?->id ?? Auth::id());
        $this->financeService->recordExpense($data, $userId);

        return redirect()->route('admin.expenses.index')
            ->with('success', 'Pengeluaran operasional berhasil dicatat ke buku kas SH3.');
    }

    /**
     * Hapus Pengeluaran
     */
    public function destroyExpense(int $id)
    {
        $expense = Sh3Expense::findOrFail($id);

        // Remove receipt proof if exists
        if ($expense->receipt_proof) {
            $this->fileService->delete($expense->receipt_proof);
        }

        // Remove associated ledger entry
        Sh3FinanceLedger::where('source_type', 'operational_expense')
            ->where('source_id', $expense->id)
            ->delete();

        $expense->delete();

        return redirect()->route('admin.expenses.index')
            ->with('success', 'Data pengeluaran berhasil dihapus.');
    }
}

