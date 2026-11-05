<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Participant;
use App\Models\Sh3Expense;
use App\Models\Sh3FinanceLedger;
use App\Services\FileService;
use App\Services\FinanceService;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function __construct(
        private FinanceService $financeService,
        private FileService $fileService,
    ) {}

    /**
     * Dashboard Keuangan SH3
     */
    public function index(Request $request)
    {
        $year = $request->integer('year') ?: (int) date('Y');
        $summary = $this->financeService->getDashboardSummary($year);

        $ledgers = Sh3FinanceLedger::with('creator')
            ->whereYear('recorded_at', $year)
            ->latest('recorded_at')
            ->paginate(15)
            ->withQueryString();

        $availableYears = Sh3FinanceLedger::selectRaw('DISTINCT YEAR(recorded_at) as year')
            ->pluck('year')
            ->push((int) date('Y'), 2026)
            ->unique()
            ->sortDesc()
            ->values();

        return view('finances.index', compact('summary', 'ledgers', 'year', 'availableYears'));
    }

    /**
     * Monitor Saldo & Kontribusi Member
     */
    public function members(Request $request)
    {
        $search = trim($request->string('search')->toString());

        $query = Participant::query()
            ->with([
                'membershipHistories' => fn ($q) => $q->latest('id'),
                'eventParticipants' => fn ($q) => $q->where('wallet_deducted', '>', 0),
            ])
            ->where(function ($q) {
                $q->where('membership_type', '!=', 'non_member')
                  ->orWhere('wallet_balance', '>', 0)
                  ->orWhereHas('membershipHistories');
            });

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('hash_id', 'like', "%{$search}%");
            });
        }

        $participants = $query->orderByDesc('wallet_balance')
            ->paginate(20)
            ->withQueryString();

        // Calculate member deductions for each participant
        $participants->getCollection()->transform(function (Participant $p) {
            $totalEventDeducted = (int) $p->eventParticipants->sum('wallet_deducted');
            $p->total_event_deducted = $totalEventDeducted;
            return $p;
        });

        $totalActiveMembers = Participant::where('is_active', true)
            ->where('membership_type', '!=', 'none')
            ->where('membership_type', '!=', 'non_member')
            ->whereDate('membership_end_date', '>=', now())
            ->count();

        $totalFloatingWallet = (int) Participant::sum('wallet_balance');
        $totalRealizedFromMembers = (int) EventParticipant::sum('wallet_deducted');

        return view('finances.members', compact('participants', 'totalActiveMembers', 'totalFloatingWallet', 'totalRealizedFromMembers', 'search'));
    }

    /**
     * Pengeluaran SH3
     */
    public function expenses(Request $request)
    {
        $category = $request->string('category')->toString();
        $year = $request->integer('year') ?: (int) date('Y');

        $query = Sh3Expense::with(['recorder', 'event'])
            ->whereYear('expense_date', $year);

        if ($category !== '') {
            $query->where('category', $category);
        }

        $expenses = $query->latest('expense_date')
            ->paginate(15)
            ->withQueryString();

        $events = Event::latest('start_date')->limit(30)->get(['id', 'title']);
        $categories = Sh3Expense::CATEGORIES;

        $totalExpensesYear = (int) Sh3Expense::whereYear('expense_date', $year)->sum('amount');

        return view('finances.expenses', compact('expenses', 'events', 'categories', 'year', 'category', 'totalExpensesYear'));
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

        $this->financeService->recordExpense($data, auth()->id());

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

