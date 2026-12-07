<?php

namespace App\Services;

use App\Models\EventParticipant;
use App\Models\Payment;
use App\Repositories\PaymentRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private PaymentRepository $paymentRepository,
        private NotificationService $notificationService,
        private AttendanceService $attendanceService,
        private RewardService $rewards,
    ) {}

    public function createPayment(array $data): Payment
    {
        return DB::transaction(function () use ($data) {
            $data['invoice_number'] = $this->generateInvoiceNumber();

            $payment = $this->paymentRepository->create($data);

            $this->notificationService->notifyRoles(
                ['bendahara', 'admin_full_access'],
                'Pembayaran baru',
                'Pembayaran baru dengan invoice '.$payment->invoice_number.' menunggu konfirmasi.',
                'money',
                route('admin.payments.show', $payment->id),
            );

            return $payment;
        }, 3);
    }

    public function confirmPayment(Payment $payment, int $confirmedByUserId): void
    {
        DB::transaction(function () use ($payment, $confirmedByUserId) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === 'confirmed') return;
            if ($payment->status !== 'pending') throw \Illuminate\Validation\ValidationException::withMessages(['status'=>'Hanya pembayaran pending yang dapat dikonfirmasi.']);
            if ($payment->paymentable instanceof \App\Models\MerchandiseOrder && $payment->paymentable->payment_status !== 'pending') throw \Illuminate\Validation\ValidationException::withMessages(['status'=>'Pesanan sudah tidak aktif.']);
            $payment->update([
                'status' => 'confirmed',
                'confirmed_by' => $confirmedByUserId,
                'paid_at' => now(),
            ]);

            if ($payment->paymentable) {
                if ($payment->paymentable instanceof \App\Models\MembershipHistory) {
                    app(\App\Services\MembershipService::class)->activate($payment->paymentable);
                } else {
                    $payment->paymentable->markAsPaid();
                }
            }
            if ($payment->payment_type === 'event_registration') {
                /** @var \App\Models\Event|null $event */
                $event = $payment->paymentable instanceof EventParticipant
                    ? $payment->paymentable->event()->with('category')->first()
                    : null;
                $isMajorEvent = $event?->isMajorEvent() ?? false;

                app(\App\Services\FinanceService::class)->recordInflow(
                    'event_payment',
                    (int) $payment->amount,
                    $payment->invoice_number,
                    ($isMajorEvent ? "Pemasukan tiket Major Event ({$event->title})" : 'Pembayaran event') . " invoice {$payment->invoice_number} oleh {$payment->participant?->name}",
                    $payment->id,
                    $confirmedByUserId,
                    $isMajorEvent ? \App\Models\Sh3FinanceLedger::SCOPE_MAJOR_EVENT : \App\Models\Sh3FinanceLedger::SCOPE_REGULAR,
                    $event?->id,
                    $payment->payment_method ?: 'transfer'
                );
            } elseif ($payment->payment_type === 'merchandise') {
                app(\App\Services\FinanceService::class)->recordInflow(
                    'merchandise_sale',
                    (int) $payment->amount,
                    $payment->invoice_number,
                    "Pembelian merchandise invoice {$payment->invoice_number} oleh {$payment->participant?->name}",
                    $payment->id,
                    $confirmedByUserId,
                    \App\Models\Sh3FinanceLedger::SCOPE_REGULAR,
                    null,
                    $payment->payment_method ?: 'transfer'
                );
            }

            $this->rewards->awardPayment($payment);
        }, 3);

        $this->notificationService->notifyAdmins(
            'Pembayaran dikonfirmasi',
            'Pembayaran '.$payment->invoice_number.' telah dikonfirmasi.',
            'check',
            route('admin.payments.show', $payment->id),
        );

        $this->notificationService->notifyParticipant(
            $payment->participant,
            'Pembayaran dikonfirmasi',
            'Pembayaran '.$payment->invoice_number.' telah dikonfirmasi.',
            'check',
        );
    }

    public function rejectPayment(Payment $payment, int $confirmedByUserId): void
    {
        DB::transaction(function () use ($payment, $confirmedByUserId) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if (in_array($payment->status, ['rejected','refunded'], true)) return;
            $this->rewards->reversePayment($payment, $confirmedByUserId);
            $payment->update([
                'status' => 'rejected',
                'confirmed_by' => $confirmedByUserId,
            ]);

            $paymentable = $payment->paymentable;
            if ($paymentable instanceof \App\Models\MerchandiseOrder) {
                $order = \App\Models\MerchandiseOrder::lockForUpdate()->findOrFail($paymentable->id);
                $this->rewards->returnRedemption($order);
                if ($order->payment_status !== 'cancelled') {
                    /** @var \App\Models\Merchandise|null $lockedMerch */
                    $lockedMerch = \App\Models\Merchandise::lockForUpdate()->find($order->merchandise_id);
                    if ($lockedMerch) {
                        if ($lockedMerch->hasSizeStocks()) {
                            $lockedMerch->adjustSizeStock((string) $order->size, (int) $order->quantity);
                        } else {
                            $lockedMerch->increment('stock', (int) $order->quantity);
                        }
                    }
                    $order->update(['payment_status'=>'cancelled']);
                }
            }

            if ($paymentable && method_exists($paymentable, 'markAsRejected')) {
                $paymentable->markAsRejected();
            }

            // V12 (audit H1): an EVENT REGISTRATION payment rejection must
            // invalidate the attendance (if any). This is idempotent —
            // invalidating the same attendance twice is a no-op.
            if ($paymentable instanceof EventParticipant) {
                $attendance = $paymentable->attendance;
                if ($attendance) {
                    $this->attendanceService->invalidateAttendance(
                        $attendance->id,
                        $confirmedByUserId,
                        'Pembayaran event ditolak.'
                    );
                }
            }
        }, 3);

        $this->notificationService->notifyAdmins(
            'Pembayaran ditolak',
            'Pembayaran '.$payment->invoice_number.' telah ditolak.',
            'x',
            route('admin.payments.show', $payment->id),
        );

        $this->notificationService->notifyParticipant(
            $payment->participant,
            'Pembayaran ditolak',
            'Pembayaran '.$payment->invoice_number.' telah ditolak.',
            'x',
        );
    }

    /**
     * Refund a confirmed payment (audit finding H5 / V12).
     *
     * Lifecycle:
     *   EVENT REGISTRATION refund -> attendance invalid
     *
     * All transitions are idempotent: re-calling on an already-refunded payment
     * is a clean no-op.
     */
    public function refundPayment(Payment $payment, int $refundedByUserId): void
    {
        if ($payment->status === 'refunded') {
            return; // idempotent no-op
        }

        if ($payment->payment_type === 'membership_subscription') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'payment' => 'Pembayaran membership tidak dapat direfund.',
            ]);
        }

        DB::transaction(function () use ($payment, $refundedByUserId) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === 'refunded') return;
            if ($payment->status !== 'confirmed') throw \Illuminate\Validation\ValidationException::withMessages(['status'=>'Hanya pembayaran terkonfirmasi yang dapat direfund.']);
            if ($payment->payment_type === 'membership_subscription') {
                throw \Illuminate\Validation\ValidationException::withMessages(['payment' => 'Pembayaran membership tidak dapat direfund.']);
            }
            $this->rewards->reversePayment($payment, $refundedByUserId);
            $payment->update([
                'status' => 'refunded',
                'refunded_by' => $refundedByUserId,
                'refunded_at' => now(),
            ]);

            \App\Models\Sh3FinanceLedger::where('source_id', $payment->id)
                ->whereIn('source_type', ['event_payment', 'merchandise_sale'])
                ->delete();

            $paymentable = $payment->paymentable;
            if ($paymentable instanceof \App\Models\MerchandiseOrder) {
                $order = \App\Models\MerchandiseOrder::lockForUpdate()->findOrFail($paymentable->id);
                $this->rewards->returnRedemption($order);
                if ($order->payment_status !== 'cancelled') {
                    /** @var \App\Models\Merchandise|null $lockedMerch */
                    $lockedMerch = \App\Models\Merchandise::lockForUpdate()->find($order->merchandise_id);
                    if ($lockedMerch) {
                        if ($lockedMerch->hasSizeStocks()) {
                            $lockedMerch->adjustSizeStock((string) $order->size, (int) $order->quantity);
                        } else {
                            $lockedMerch->increment('stock', (int) $order->quantity);
                        }
                    }
                    $order->update(['payment_status'=>'cancelled']);
                }
            }

            // V12 (audit H1): event registration refund invalidates attendance
            // (if any).
            if ($paymentable instanceof EventParticipant) {
                if (method_exists($paymentable, 'markAsRejected')) {
                    $paymentable->markAsRejected();
                }

                $attendance = $paymentable->attendance;
                if ($attendance) {
                    $this->attendanceService->invalidateAttendance(
                        $attendance->id,
                        $refundedByUserId,
                        'Pembayaran event direfund.'
                    );
                }
            }
        }, 3);

        $this->notificationService->notifyAdmins(
            'Pembayaran direfund',
            'Pembayaran '.$payment->invoice_number.' telah direfund.',
            'x',
            route('admin.payments.show', $payment->id),
        );

        $this->notificationService->notifyParticipant(
            $payment->participant,
            'Pembayaran direfund',
            'Pembayaran '.$payment->invoice_number.' telah direfund.',
            'x',
        );
    }

    private function generateInvoiceNumber(): string
    {
        $prefix = 'INV/'.now()->format('Ymd').'/';
        $random = strtoupper(Str::random(6));

        return $prefix.$random;
    }
}
