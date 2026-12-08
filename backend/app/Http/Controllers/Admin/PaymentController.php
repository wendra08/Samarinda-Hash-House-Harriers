<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\PaymentRepository;
use App\Services\FinanceExportService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentRepository $paymentRepository,
        private PaymentService $paymentService,
        private FinanceExportService $financeExportService,
    ) {}

    public function index()
    {
        return view('payments.index');
    }

    public function export(Request $request)
    {
        $filters = [
            'type' => $request->string('type')->trim()->toString(),
            'method' => $request->string('method')->trim()->toString(),
            'status' => $request->string('status')->trim()->toString(),
            'start_date' => $request->string('start_date')->trim()->toString(),
            'end_date' => $request->string('end_date')->trim()->toString(),
            'search' => $request->string('search')->trim()->toString(),
        ];

        $result = $this->paymentRepository->getUnifiedInflows($filters);

        $typeLabels = [
            '' => 'Semua Tipe',
            'event_registration' => 'Pendaftaran Event',
            'membership_subscription' => 'Pendaftaran Membership',
            'merchandise' => 'Merchandise',
        ];

        $methodLabels = [
            '' => 'Semua Metode',
            'potongan_membership' => 'Potongan Membership',
            'transfer' => 'Transfer',
            'cash' => 'Cash / Tunai',
            'qris' => 'QRIS',
            'points' => 'Points',
        ];

        $periodLabel = 'Semua Periode';
        if ($filters['start_date'] !== '' && $filters['end_date'] !== '') {
            $periodLabel = Carbon::parse($filters['start_date'])->translatedFormat('l, d M Y')
                .' s/d '.Carbon::parse($filters['end_date'])->translatedFormat('l, d M Y');
        } elseif ($filters['start_date'] !== '') {
            $periodLabel = 'Mulai '.Carbon::parse($filters['start_date'])->translatedFormat('l, d M Y');
        } elseif ($filters['end_date'] !== '') {
            $periodLabel = 'Sampai '.Carbon::parse($filters['end_date'])->translatedFormat('l, d M Y');
        }

        $export = $this->financeExportService->exportInflowRecap(
            $result['items'],
            $result['recap'],
            [
                'period_label' => $periodLabel,
                'type_label' => ($typeLabels[$filters['type']] ?? $filters['type']).' | Metode: '.($methodLabels[strtolower($filters['method'])] ?? strtoupper($filters['method'])),
                'status_label' => $filters['status'] !== '' ? ucfirst($filters['status']) : 'Semua Status',
                'printed_by' => $request->user()?->name,
            ]
        );

        return response()->download(
            $export['path'],
            $export['filename'],
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    public function show(int $id)
    {
        $payment = $this->paymentRepository->findById($id, ['participant', 'confirmedBy']);

        return view('payments.show', compact('payment'));
    }

    public function confirm(int $id)
    {
        $payment = $this->paymentRepository->findById($id);
        $this->paymentService->confirmPayment($payment, (int) Auth::id());

        return redirect()->back()->with('success', 'Pembayaran dikonfirmasi');
    }

    public function reject(int $id)
    {
        $payment = $this->paymentRepository->findById($id);
        $this->paymentService->rejectPayment($payment, (int) Auth::id());

        return redirect()->back()->with('success', 'Pembayaran ditolak');
    }

    /**
     * Refund a payment (audit finding H5 / V12). For an event registration this
     * invalidates the attendance and reverses the EARN; for merchandise it
     * reverses the redemption. Idempotent.
     */
    public function refund(int $id)
    {
        $payment = $this->paymentRepository->findById($id);
        $this->paymentService->refundPayment($payment, (int) Auth::id());

        return redirect()->back()->with('success', 'Pembayaran direfund');
    }
}
