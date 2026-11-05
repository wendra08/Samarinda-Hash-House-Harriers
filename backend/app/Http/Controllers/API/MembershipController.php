<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubscribeMembershipRequest;
use App\Http\Resources\MembershipHistoryResource;
use App\Http\Resources\ParticipantResource;
use App\Repositories\MembershipHistoryRepository;
use App\Services\FileService;
use App\Services\MembershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MembershipController extends Controller
{
    public function __construct(
        private MembershipService $membershipService,
        private MembershipHistoryRepository $membershipHistoryRepository,
        private FileService $fileService,
    ) {}

    public function show(): JsonResponse
    {
        $participant = $this->currentParticipant();

        if (! $participant) {
            return response()->json(['message' => 'Profil peserta tidak ditemukan.'], 404);
        }

        return response()->json([
            'data' => new ParticipantResource($participant->load('membershipHistories')),
        ]);
    }

    public function plans(): JsonResponse
    {
        $data = Cache::remember('api:membership:plans', 3600, fn () => $this->membershipService->plans());

        return response()->json(['data' => $data]);
    }

    public function history(): JsonResponse
    {
        $participant = $this->currentParticipant();

        if (! $participant) {
            return response()->json(['data' => []]);
        }

        $histories = $this->membershipHistoryRepository->findByParticipant($participant->id);

        return response()->json([
            'data' => MembershipHistoryResource::collection($histories),
        ]);
    }

    public function subscribe(SubscribeMembershipRequest $request): JsonResponse
    {
        $participant = $this->currentParticipant();

        if (! $participant) {
            return response()->json(['message' => 'Profil peserta tidak ditemukan.'], 404);
        }

        $paymentProof = null;

        if ($request->hasFile('payment_proof')) {
            $paymentProof = $this->fileService->upload($request->file('payment_proof'), 'payments');
        }

        $history = $this->membershipService->requestSubscription(
            $participant,
            $request->string('membership_type')->toString(),
            $request->string('payment_method')->toString(),
            $paymentProof,
            $request->integer('duration_months') ?: null,
        );

        return response()->json([
            'data' => new MembershipHistoryResource($history),
            'message' => 'Permintaan membership berhasil dibuat. Silakan lakukan pembayaran.',
        ], 201);
    }

    public function cancel(Request $request): JsonResponse
    {
        $participant = $this->currentParticipant();

        if (! $participant) {
            return response()->json(['message' => 'Profil peserta tidak ditemukan.'], 404);
        }

        $this->membershipService->cancelMembership($participant);

        return response()->json(['message' => 'Membership dibatalkan.']);
    }

    public function wallet(): JsonResponse
    {
        $participant = $this->currentParticipant();

        if (! $participant) {
            return response()->json(['message' => 'Profil peserta tidak ditemukan.'], 404);
        }

        $participant->load([
            'membershipHistories' => fn ($q) => $q->latest('id'),
            'eventParticipants' => fn ($q) => $q->with('event')->latest('id'),
        ]);

        $walletTransactions = \App\Models\MembershipWalletTransaction::where('participant_id', $participant->id)
            ->latest('id')
            ->limit(50)
            ->get();

        $eventHistories = $participant->eventParticipants->map(function ($ep) {
            return [
                'id' => $ep->id,
                'event_id' => $ep->event_id,
                'event_title' => $ep->event?->title ?? 'Event',
                'event_date' => $ep->event?->start_date,
                'base_price' => (int) round((float) ($ep->event?->price ?? 0)),
                'discount_amount' => (int) ($ep->discount_amount ?? 0),
                'wallet_deducted' => (int) ($ep->wallet_deducted ?? 0),
                'cash_paid' => (int) ($ep->amount ?? 0),
                'payment_status' => $ep->payment_status,
                'registered_at' => $ep->created_at?->toIso8601String(),
            ];
        });

        $totalDeposited = (int) $walletTransactions->where('type', 'CREDIT')->sum('amount');
        $totalUsed = (int) $walletTransactions->where('type', 'DEBIT')->sum('amount');

        return response()->json([
            'data' => [
                'wallet_balance' => (int) $participant->wallet_balance,
                'is_active_member' => $participant->isMembershipActive(),
                'membership_type' => $participant->membership_type,
                'membership_end_date' => $participant->membership_end_date?->toDateString(),
                'membership_expires_at' => $participant->membership_end_date?->toDateString(),
                'summary' => [
                    'total_deposited' => $totalDeposited,
                    'total_used' => $totalUsed,
                    'remaining_wallet' => (int) $participant->wallet_balance,
                ],
                'event_history' => $eventHistories,
                'transactions' => $walletTransactions,
            ],
        ]);
    }

    private function currentParticipant()
    {
        return auth()->user()?->participants()->first();
    }
}
