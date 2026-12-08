<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Sh3Expense;
use App\Models\Sh3FinanceLedger;
use App\Repositories\PaymentRepository;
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
        private PaymentRepository $paymentRepository,
    ) {}

    /**
     * Dashboard Keuangan SH3
     */
    public function index(Request $request)
    {
        $yearInput = $request->input('year');
        $isAllYears = ($yearInput === 'all');
        $parsedYear = $request->integer('year');
        $year = $isAllYears ? 'all' : (($parsedYear >= 1970 && $parsedYear <= 9999) ? $parsedYear : (int) date('Y'));

        $summary = $this->financeService->getDashboardSummary($isAllYears ? null : (int) $year, $isAllYears);

        $ledgerQuery = Sh3FinanceLedger::regular()->with('creator')
            ->where('source_type', '!=', 'membership_forfeit');
        if (!$isAllYears) {
            $ledgerQuery->whereYear('recorded_at', (int) $year);
        }

        $ledgers = $ledgerQuery->latest('recorded_at')
            ->paginate(15)
            ->withQueryString();

        $availableYears = $this->buildAvailableYears($year);

        return view('finances.index', compact('summary', 'ledgers', 'year', 'availableYears'));
    }

    /**
     * Keuangan Khusus Major Event (terpisah dari kas reguler SH3)
     */
    public function majorEvents(Request $request)
    {
        $yearInput = $request->input('year');
        $isAllYears = ($yearInput === 'all' || $yearInput === null || $yearInput === '');
        $parsedYear = $request->integer('year');
        $year = $isAllYears ? 'all' : (($parsedYear >= 1970 && $parsedYear <= 9999) ? $parsedYear : (int) date('Y'));

        $majorEvents = Event::whereHas('category', fn ($q) => $q->whereRaw('LOWER(TRIM(name)) = ?', ['major events']))
            ->orderByDesc('start_date')
            ->get(['id', 'title', 'start_date', 'status', 'payment_bank_name', 'payment_account_number', 'payment_account_holder']);

        $eventIdInput = $request->integer('event_id');
        $selectedEvent = $eventIdInput > 0 ? $majorEvents->firstWhere('id', $eventIdInput) : null;
        $selectedEventId = $selectedEvent?->id;

        $summary = $this->financeService->getMajorEventSummary(
            $selectedEventId,
            $isAllYears ? null : (int) $year,
            $isAllYears
        );

        $ledgerQuery = Sh3FinanceLedger::majorEvent()->with(['creator', 'event']);
        if ($selectedEventId !== null) {
            $ledgerQuery->where('event_id', $selectedEventId);
        }
        if (!$isAllYears) {
            $ledgerQuery->whereYear('recorded_at', (int) $year);
        }
        $ledgers = $ledgerQuery->latest('recorded_at')->paginate(15, ['*'], 'ledger_page')->withQueryString();

        $expenseQuery = Sh3Expense::majorEvent()->with(['recorder', 'event']);
        if ($selectedEventId !== null) {
            $expenseQuery->where('event_id', $selectedEventId);
        }
        if (!$isAllYears) {
            $expenseQuery->whereYear('expense_date', (int) $year);
        }
        $expenses = $expenseQuery->latest('expense_date')->paginate(10, ['*'], 'expense_page')->withQueryString();

        $categories = Sh3Expense::CATEGORIES;
        $availableYears = $this->buildAvailableYears($year);
        $pendingMajorPaymentsCount = Payment::majorEvent()->where('status', 'pending')->count();

        return view('finances.major-events', compact(
            'majorEvents',
            'selectedEvent',
            'selectedEventId',
            'summary',
            'ledgers',
            'expenses',
            'categories',
            'year',
            'availableYears',
            'pendingMajorPaymentsCount'
        ));
    }

    /**
     * Halaman Konfirmasi Pembayaran Khusus Major Event (terpisah dari Pemasukan reguler).
     */
    public function majorEventPayments(Request $request)
    {
        $majorEvents = Event::whereHas('category', fn ($q) => $q->whereRaw('LOWER(TRIM(name)) = ?', ['major events']))
            ->orderByDesc('start_date')
            ->get(['id', 'title', 'start_date', 'status']);

        $eventIdInput = $request->integer('event_id');
        $selectedEvent = $eventIdInput > 0 ? $majorEvents->firstWhere('id', $eventIdInput) : null;
        $selectedEventId = $selectedEvent?->id;
        $statusFilter = $request->string('status')->trim()->toString();
        $search = $request->string('search')->trim()->toString();

        $payments = $this->paymentRepository->paginateMajorEventWithParticipant(
            15,
            $selectedEventId,
            $statusFilter !== '' ? $statusFilter : null,
            $search !== '' ? $search : null
        );

        $statsQuery = Payment::majorEvent();
        if ($selectedEventId !== null) {
            $statsQuery->whereExists(function ($sub) use ($selectedEventId) {
                $sub->selectRaw('1')
                    ->from('event_participants as ep_stat')
                    ->whereColumn('ep_stat.id', 'payments.paymentable_id')
                    ->where('ep_stat.event_id', $selectedEventId);
            });
        }

        $pendingCount = (clone $statsQuery)->where('status', 'pending')->count();
        $confirmedCount = (clone $statsQuery)->where('status', 'confirmed')->count();
        $confirmedAmount = (int) round((float) (clone $statsQuery)->where('status', 'confirmed')->sum('amount'));
        $pendingMajorPaymentsCount = Payment::majorEvent()->where('status', 'pending')->count();

        return view('finances.major-event-payments', compact(
            'majorEvents',
            'selectedEvent',
            'selectedEventId',
            'statusFilter',
            'search',
            'payments',
            'pendingCount',
            'confirmedCount',
            'confirmedAmount',
            'pendingMajorPaymentsCount'
        ));
    }

    /**
     * Download Laporan Keuangan Major Event (.xlsx)
     */
    public function exportMajorEventsExcel(Request $request)
    {
        $yearInput = $request->input('year');
        $isAllYears = ($yearInput === 'all' || $yearInput === null || $yearInput === '');
        $parsedYear = $request->integer('year');
        $year = $isAllYears ? null : (($parsedYear >= 1970 && $parsedYear <= 9999) ? $parsedYear : (int) date('Y'));
        $eventId = $request->integer('event_id') ?: null;

        $export = $this->financeExportService->exportMajorEventClosing(
            $eventId,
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
     * Download Laporan Tutup Buku Tahunan (31 Desember) dalam format Excel (.xlsx)
     */
    public function exportExcel(Request $request)
    {
        $yearInput = $request->input('year');
        $isAllYears = ($yearInput === 'all');
        $parsedYear = $request->integer('year');
        $year = $isAllYears ? null : (($parsedYear >= 1970 && $parsedYear <= 9999) ? $parsedYear : (int) date('Y'));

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
        $parsedYear = $request->integer('year');
        $year = $isAllYears ? 'all' : (($parsedYear >= 1970 && $parsedYear <= 9999) ? $parsedYear : (int) date('Y'));

        $query = Sh3Expense::regular()->with(['recorder', 'event']);

        if (!$isAllYears) {
            $query->whereYear('expense_date', (int) $year);
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        $expenses = $query->latest('expense_date')
            ->paginate(15)
            ->withQueryString();

        $events = Event::whereDoesntHave('category', fn ($q) => $q->whereRaw('LOWER(TRIM(name)) = ?', ['major events']))
            ->latest('start_date')
            ->limit(50)
            ->get(['id', 'title']);
        $categories = Sh3Expense::CATEGORIES;

        $totalQuery = Sh3Expense::regular();
        if (!$isAllYears) {
            $totalQuery->whereYear('expense_date', (int) $year);
        }
        $totalExpensesYear = (int) $totalQuery->sum('amount');

        $availableYears = $this->buildAvailableYears($year);

        return view('finances.expenses', compact('expenses', 'events', 'categories', 'year', 'category', 'totalExpensesYear', 'availableYears'));
    }

    /**
     * Bangun daftar tahun secara dinamis tanpa batas atas statis:
     * mencakup tahun berjalan +10 tahun ke depan (rolling), seluruh tahun yang
     * ada di database, serta otomatis meluas mengikuti tahun berapa pun yang dipilih user.
     */
    private function buildAvailableYears(int|string $selectedYear): \Illuminate\Support\Collection
    {
        $currentYear = (int) date('Y');
        $focusYear = is_numeric($selectedYear) ? (int) $selectedYear : $currentYear;

        $dbYears = Sh3FinanceLedger::selectRaw('DISTINCT YEAR(recorded_at) as yr')
            ->pluck('yr')
            ->merge(Sh3Expense::selectRaw('DISTINCT YEAR(expense_date) as yr')->pluck('yr'))
            ->merge(\App\Models\MembershipHistory::selectRaw('DISTINCT YEAR(end_date) as yr')->pluck('yr'))
            ->merge(Event::selectRaw('DISTINCT YEAR(start_date) as yr')->pluck('yr'))
            ->filter()
            ->map(fn ($y) => (int) $y);

        $minYear = max(1970, min(2024, $currentYear - 2, $focusYear - 2, $dbYears->min() ?: $currentYear));
        $maxYear = min(9999, max($currentYear + 10, $focusYear + 5, $dbYears->max() ?: $currentYear));

        return collect(range($minYear, $maxYear))
            ->merge($dbYears)
            ->unique()
            ->sortDesc()
            ->values();
    }

    /**
     * Catat Pengeluaran Baru
     */
    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|in:' . implode(',', array_keys(Sh3Expense::CATEGORIES)),
            'scope' => 'nullable|in:regular,major_event',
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
        $expense = $this->financeService->recordExpense($data, $userId);

        if ($expense->scope === Sh3Expense::SCOPE_MAJOR_EVENT || $request->input('redirect_to') === 'major_events') {
            $params = array_filter([
                'event_id' => $request->input('return_event_id') ?: $expense->event_id,
                'year' => $request->input('return_year'),
            ], fn ($v) => $v !== null && $v !== '');

            return redirect()->route('admin.finances.major-events', $params)
                ->with('success', 'Pengeluaran Major Event berhasil dicatat ke buku kas Major Event.');
        }

        return redirect()->route('admin.expenses.index')
            ->with('success', 'Pengeluaran operasional berhasil dicatat ke buku kas SH3.');
    }

    /**
     * Hapus Pengeluaran
     */
    public function destroyExpense(int $id, Request $request)
    {
        $expense = Sh3Expense::findOrFail($id);
        $wasMajorEvent = $expense->scope === Sh3Expense::SCOPE_MAJOR_EVENT;
        $eventId = $expense->event_id;

        // Remove receipt proof if exists
        if ($expense->receipt_proof) {
            $this->fileService->delete($expense->receipt_proof);
        }

        // Remove associated ledger entry
        Sh3FinanceLedger::where('source_type', 'operational_expense')
            ->where('source_id', $expense->id)
            ->delete();

        $expense->delete();

        if ($wasMajorEvent || $request->input('redirect_to') === 'major_events') {
            $params = array_filter([
                'event_id' => $request->input('return_event_id') ?: $eventId,
                'year' => $request->input('return_year'),
            ], fn ($v) => $v !== null && $v !== '');

            return redirect()->route('admin.finances.major-events', $params)
                ->with('success', 'Data pengeluaran Major Event berhasil dihapus.');
        }

        return redirect()->route('admin.expenses.index')
            ->with('success', 'Data pengeluaran berhasil dihapus.');
    }
}

