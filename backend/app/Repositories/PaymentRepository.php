<?php

namespace App\Repositories;

use App\Models\MembershipWalletTransaction;
use App\Models\Payment;
use App\Services\MemberWalletService;
use App\Support\Sort;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PaymentRepository extends BaseRepository
{
    public function __construct(Payment $payment)
    {
        parent::__construct($payment);
    }

    public function findByInvoice(string $invoiceNumber)
    {
        return $this->findFirstBy('invoice_number', $invoiceNumber);
    }

    public function findPending()
    {
        return $this->model->where('status', 'pending')->get();
    }

    public function findByParticipant(int $participantId)
    {
        return $this->model->where('participant_id', $participantId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function paginateWithParticipant(int $perPage = 15)
    {
        $query = $this->model->newQuery()->regular()->with('participant');

        \App\Support\AdminSearch::apply($query);
        Sort::apply($query, ['invoice_number', 'payment_type', 'amount', 'payment_method', 'status', 'created_at'], 'created_at', 'desc');

        return $query->paginate($perPage)->withQueryString();
    }

    public function paginateMajorEventWithParticipant(int $perPage = 15, ?int $eventId = null, ?string $status = null, ?string $search = null)
    {
        $query = $this->model->newQuery()
            ->majorEvent()
            ->with(['participant', 'paymentable.event', 'confirmedBy']);

        if ($eventId !== null && $eventId > 0) {
            $query->whereExists(function ($sub) use ($eventId) {
                $sub->selectRaw('1')
                    ->from('event_participants as ep_filter')
                    ->whereColumn('ep_filter.id', 'payments.paymentable_id')
                    ->where('ep_filter.event_id', $eventId);
            });
        }

        if ($status !== null && $status !== '' && in_array($status, ['pending', 'confirmed', 'rejected', 'refunded'], true)) {
            $query->where('status', $status);
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('invoice_number', 'like', $term)
                    ->orWhereHas('participant', fn ($p) => $p->where('name', 'like', $term)->orWhere('hash_id', 'like', $term));
            });
        }

        $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('created_at');

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Unified regular inflows combining Payment rows (event_registration, membership_subscription, merchandise)
     * and MembershipWalletTransaction DEBIT rows (Tipe: event_registration, Method: POTONGAN MEMBERSHIP).
     *
     * @param  array{type?: ?string, method?: ?string, status?: ?string, start_date?: ?string, end_date?: ?string, search?: ?string}  $filters
     * @return array{items: Collection<int, object>, recap: array<string, mixed>}
     */
    public function getUnifiedInflows(array $filters = []): array
    {
        app(MemberWalletService::class)->processWeeklySundayDeductions();

        $type = trim((string) ($filters['type'] ?? ''));
        $method = strtolower(trim((string) ($filters['method'] ?? '')));
        $status = trim((string) ($filters['status'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));
        $startDate = ! empty($filters['start_date']) ? Carbon::parse($filters['start_date'])->startOfDay() : null;
        $endDate = ! empty($filters['end_date']) ? Carbon::parse($filters['end_date'])->endOfDay() : null;

        $typeLabels = [
            'event_registration' => 'Pendaftaran Event',
            'membership_subscription' => 'Pendaftaran Membership',
            'merchandise' => 'Merchandise',
        ];

        $rows = collect();

        // 1. Regular payments (excluding Major Event registrations)
        if ($method === '' || $method !== 'potongan_membership') {
            $paymentQuery = $this->model->newQuery()->regular()->with(['participant', 'confirmedBy']);

            if ($type !== '' && in_array($type, ['event_registration', 'membership_subscription', 'merchandise'], true)) {
                $paymentQuery->where('payment_type', $type);
            }
            if ($method !== '') {
                $paymentQuery->whereRaw('LOWER(payment_method) = ?', [$method]);
            }
            if ($status !== '' && in_array($status, ['pending', 'confirmed', 'rejected', 'refunded'], true)) {
                $paymentQuery->where('status', $status);
            }
            if ($startDate && $endDate) {
                $paymentQuery->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$startDate, $endDate]);
            } elseif ($startDate) {
                $paymentQuery->whereRaw('COALESCE(paid_at, created_at) >= ?', [$startDate]);
            } elseif ($endDate) {
                $paymentQuery->whereRaw('COALESCE(paid_at, created_at) <= ?', [$endDate]);
            }
            if ($search !== '') {
                $term = '%'.$search.'%';
                $paymentQuery->where(function ($q) use ($term) {
                    $q->where('invoice_number', 'like', $term)
                        ->orWhereHas('participant', fn ($p) => $p->where('name', 'like', $term)->orWhere('hash_id', 'like', $term));
                });
            }

            foreach ($paymentQuery->get() as $payment) {
                $recordedAt = $payment->paid_at ?? $payment->created_at;
                $rows->push((object) [
                    'kind' => 'payment',
                    'id' => $payment->id,
                    'invoice_number' => $payment->invoice_number,
                    'participant_id' => $payment->participant_id,
                    'participant_name' => $payment->participant->name ?? '-',
                    'payment_type' => $payment->payment_type,
                    'payment_type_label' => $typeLabels[$payment->payment_type] ?? ucwords(str_replace('_', ' ', (string) $payment->payment_type)),
                    'amount' => (int) round((float) $payment->amount),
                    'payment_method' => strtoupper((string) $payment->payment_method),
                    'payment_method_key' => strtolower((string) $payment->payment_method),
                    'status' => $payment->status,
                    'recorded_at' => $recordedAt,
                    'created_at' => $payment->created_at,
                    'description' => 'Invoice '.$payment->invoice_number,
                ]);
            }
        }

        // 2. Membership wallet deductions -> Tipe: Pendaftaran Event (event_registration), Method: POTONGAN MEMBERSHIP
        $includeDeductions = ($type === '' || $type === 'event_registration')
            && ($method === '' || $method === 'potongan_membership')
            && ($status === '' || $status === 'confirmed');

        if ($includeDeductions) {
            $deductionQuery = MembershipWalletTransaction::query()
                ->where('type', 'DEBIT')
                ->with(['participant', 'eventParticipant.event']);

            if ($startDate && $endDate) {
                $deductionQuery->whereBetween('created_at', [$startDate, $endDate]);
            } elseif ($startDate) {
                $deductionQuery->where('created_at', '>=', $startDate);
            } elseif ($endDate) {
                $deductionQuery->where('created_at', '<=', $endDate);
            }
            if ($search !== '') {
                $term = '%'.$search.'%';
                $deductionQuery->where(function ($q) use ($term) {
                    $q->where('description', 'like', $term)
                        ->orWhereHas('participant', fn ($p) => $p->where('name', 'like', $term)->orWhere('hash_id', 'like', $term));
                });
            }

            foreach ($deductionQuery->get() as $tx) {
                $ref = 'POT-MEM-'.str_pad((string) $tx->id, 5, '0', STR_PAD_LEFT);
                $rows->push((object) [
                    'kind' => 'membership_deduction',
                    'id' => $tx->id,
                    'invoice_number' => $ref,
                    'participant_id' => $tx->participant_id,
                    'participant_name' => $tx->participant->name ?? '-',
                    'payment_type' => 'event_registration',
                    'payment_type_label' => 'Pendaftaran Event',
                    'amount' => (int) round((float) $tx->amount),
                    'payment_method' => 'POTONGAN MEMBERSHIP',
                    'payment_method_key' => 'potongan_membership',
                    'status' => 'confirmed',
                    'recorded_at' => $tx->created_at,
                    'created_at' => $tx->created_at,
                    'description' => $tx->description ?: 'Pemotongan saldo membership untuk pendaftaran event',
                ]);
            }
        }

        $sorted = $rows->sortByDesc(fn ($row) => $row->recorded_at?->timestamp ?? 0)->values();

        $confirmedRows = $sorted->where('status', 'confirmed');
        $eventManualRows = $confirmedRows->where('payment_type', 'event_registration')->where('kind', 'payment');
        $eventDeductionRows = $confirmedRows->where('payment_type', 'event_registration')->where('kind', 'membership_deduction');
        $membershipSubRows = $confirmedRows->where('payment_type', 'membership_subscription');
        $merchandiseRows = $confirmedRows->where('payment_type', 'merchandise');

        $byCategory = [
            'event_manual' => [
                'label' => 'Pendaftaran Event (Manual / Transfer / Tunai)',
                'count' => $eventManualRows->count(),
                'amount' => (int) $eventManualRows->sum('amount'),
            ],
            'event_membership_deduction' => [
                'label' => 'Pendaftaran Event (Potongan Membership)',
                'count' => $eventDeductionRows->count(),
                'amount' => (int) $eventDeductionRows->sum('amount'),
            ],
            'membership_subscription' => [
                'label' => 'Pendaftaran Membership',
                'count' => $membershipSubRows->count(),
                'amount' => (int) $membershipSubRows->sum('amount'),
            ],
            'merchandise' => [
                'label' => 'Merchandise',
                'count' => $merchandiseRows->count(),
                'amount' => (int) $merchandiseRows->sum('amount'),
            ],
        ];

        $recap = [
            'total_count' => $sorted->count(),
            'confirmed_count' => $confirmedRows->count(),
            'confirmed_amount' => (int) $confirmedRows->sum('amount'),
            'pending_count' => $sorted->where('status', 'pending')->count(),
            'pending_amount' => (int) $sorted->where('status', 'pending')->sum('amount'),
            'by_type' => $byCategory,
        ];

        return [
            'items' => $sorted,
            'recap' => $recap,
        ];
    }

    public function paginateUnifiedInflows(array $filters = [], int $perPage = 15, ?int $page = null): array
    {
        $result = $this->getUnifiedInflows($filters);
        $items = $result['items'];
        $currentPage = max(1, $page ?? (int) request()->input('page', 1));
        $slice = $items->forPage($currentPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $slice,
            $items->count(),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );

        return [
            'payments' => $paginator,
            'recap' => $result['recap'],
        ];
    }
}
