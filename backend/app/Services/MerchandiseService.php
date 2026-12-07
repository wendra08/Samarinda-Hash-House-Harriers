<?php

namespace App\Services;

use App\Models\Merchandise;
use App\Models\MerchandiseOrder;
use App\Repositories\MerchandiseRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MerchandiseService
{
    public function __construct(
        private MerchandiseRepository $merchandiseRepository,
        private PaymentService $paymentService,
        private NotificationService $notificationService,
        private RewardService $rewards,
    ) {}

    public function createOrder(Merchandise $merchandise, array $data): MerchandiseOrder
    {
        return DB::transaction(function () use ($merchandise, $data) {
            // Lock the merchandise row FOR UPDATE so stock is serialized
            // across concurrent requests.
            $merchandise = Merchandise::query()->whereKey($merchandise->id)->lockForUpdate()->firstOrFail();

            $quantity = (int) $data['quantity'];
            if ($quantity < 1 || $merchandise->status !== 'available') throw ValidationException::withMessages(['quantity'=>'Merchandise tidak tersedia.']);

            if ($merchandise->hasSizeStocks()) {
                $size = trim((string) ($data['size'] ?? ''));
                if ($size === '' || ! array_key_exists($size, $merchandise->size_stocks)) {
                    throw ValidationException::withMessages([
                        'size' => ['Ukuran tidak tersedia untuk merchandise ini.'],
                    ]);
                }

                $availableForSize = $merchandise->stockForSize($size);
                if ($availableForSize < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => ["Stok ukuran {$size} tidak mencukupi (tersisa {$availableForSize})."],
                    ]);
                }
            } else {
                if ($merchandise->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => ['Stok tidak mencukupi.'],
                    ]);
                }

                if (! empty($merchandise->size_options)
                    && ! in_array($data['size'], $merchandise->size_options, true)) {
                    throw ValidationException::withMessages([
                        'size' => ['Ukuran tidak tersedia untuk merchandise ini.'],
                    ]);
                }
            }

            $cashAmount = (float) $merchandise->price * $quantity;
            $points = 0; $discount = 0;
            if (!empty($data['use_points'])) {
                $unitPoints = $merchandise->effectivePointsRequired();
                $unitCashAfterPoints = $merchandise->effectivePriceAfterPoints();
                if ($unitPoints < 1 || $unitCashAfterPoints < 0 || $unitCashAfterPoints > (float) $merchandise->price) {
                    throw ValidationException::withMessages(['use_points' => 'Merchandise belum mendukung penukaran poin.']);
                }
                $points = $unitPoints * $quantity;
                $cashAmount = $unitCashAfterPoints * $quantity;
                $discount = ((float) $merchandise->price - $unitCashAfterPoints) * $quantity;
            }

            $order = $merchandise->orders()->create([
                'participant_id' => $data['participant_id'],
                'customer_name' => $data['customer_name'],
                'customer_contact' => $data['customer_contact'],
                'size' => $data['size'],
                'quantity' => $quantity,
                'total_price' => $cashAmount,
                'points_used' => $points, 'discount_amount' => $discount,
                'points_per_unit_snapshot' => $points ? (int) ($points / $quantity) : 0,
                'discount_per_unit_snapshot' => $discount / $quantity,
                'unit_price_snapshot' => $merchandise->price,
                'quantity_snapshot' => $quantity,
                'cash_amount_snapshot' => $cashAmount,
                'payment_status' => MerchandiseOrder::STATUS_PENDING,
            ]);

            if ($points) $this->rewards->redeem($order, $points);
            if ($merchandise->hasSizeStocks()) {
                $merchandise->adjustSizeStock((string) $data['size'], -$quantity);
            } else {
                $merchandise->decrement('stock', $quantity);
            }

            $paymentStatus = $cashAmount == 0 ? 'confirmed' : 'pending';
            $payment = $this->paymentService->createPayment([
                'participant_id' => $data['participant_id'],
                'payment_type' => 'merchandise',
                'paymentable_type' => MerchandiseOrder::class,
                'paymentable_id' => $order->id,
                'amount' => $order->total_price,
                'payment_method' => $data['payment_method'] ?? ($cashAmount == 0 ? 'points' : 'transfer'),
                'payment_proof' => $data['payment_proof'] ?? null,
                'status' => $paymentStatus,
                'paid_at' => $cashAmount == 0 ? now() : null,
            ]);

            $order->update(['payment_id' => $payment->id]);
            if ($cashAmount == 0) {
                $order->markAsPaid();
            }

            $this->notificationService->notifyRoles(
                ['merchandise', 'admin_full_access'],
                'Order merchandise baru',
                $data['customer_name'].' memesan '.$merchandise->name.' ('.$quantity.' pcs).',
                'cart',
                route('admin.merchandise.index'),
            );

            return $order;
        }, 3);
    }

    public function cancelOrder(MerchandiseOrder $order): void
    {
        if ($order->payment_status !== MerchandiseOrder::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'payment_status' => ['Order hanya bisa dibatalkan saat status pending.'],
            ]);
        }

        DB::transaction(function () use ($order) {
            // Match payment confirmation lock order to avoid races.
            if ($order->payment_id) \App\Models\Payment::lockForUpdate()->find($order->payment_id);
            $order = MerchandiseOrder::lockForUpdate()->findOrFail($order->id);
            if ($order->payment_status !== MerchandiseOrder::STATUS_PENDING) throw ValidationException::withMessages(['payment_status'=>'Pesanan sudah tidak pending.']);
            $this->rewards->returnRedemption($order);
            $order->payment?->update(['status'=>'rejected']);
            $lockedMerch = Merchandise::lockForUpdate()->find($order->merchandise_id);
            if ($lockedMerch) {
                if ($lockedMerch->hasSizeStocks()) {
                    $lockedMerch->adjustSizeStock((string) $order->size, (int) $order->quantity);
                } else {
                    $lockedMerch->increment('stock', (int) $order->quantity);
                }
            }
            $order->update(['payment_status' => MerchandiseOrder::STATUS_CANCELLED]);
        }, 3);
    }

    public function uploadPayment(MerchandiseOrder $order, ?string $paymentProof, ?string $paymentMethod = null): void
    {
        if ($order->payment_status !== MerchandiseOrder::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'payment_status' => ['Bukti bayar hanya bisa diunggah saat status pending.'],
            ]);
        }

        DB::transaction(function () use ($order, $paymentProof, $paymentMethod) {
            $payment = $order->payment;

            if (! $payment) {
                $payment = $this->paymentService->createPayment([
                    'participant_id' => $order->participant_id,
                    'payment_type' => 'merchandise',
                    'paymentable_type' => MerchandiseOrder::class,
                    'paymentable_id' => $order->id,
                    'amount' => $order->total_price,
                    'payment_method' => $paymentMethod ?? 'transfer',
                    'payment_proof' => $paymentProof,
                    'status' => 'pending',
                ]);

                $order->update(['payment_id' => $payment->id]);

                return;
            }

            $data = [];

            if ($paymentProof !== null) {
                $data['payment_proof'] = $paymentProof;
            }

            if ($paymentMethod !== null) {
                $data['payment_method'] = $paymentMethod;
            }

            if ($data !== []) {
                $payment->update($data);
            }
        }, 3);
    }

    public function confirmPayment(Merchandise $merchandise, int $orderId): void
    {
        $order = $merchandise->orders()->findOrFail($orderId);
        if ($order->payment) $this->paymentService->confirmPayment($order->payment, auth()->id());
    }
}
