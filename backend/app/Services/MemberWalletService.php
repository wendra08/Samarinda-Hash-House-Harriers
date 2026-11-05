<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\MembershipHistory;
use App\Models\MembershipWalletTransaction;
use App\Models\Participant;
use App\Models\Sh3FinanceLedger;
use Illuminate\Support\Facades\DB;

class MemberWalletService
{
    /**
     * Credit member wallet when a membership subscription is activated.
     */
    public function creditFromMembership(MembershipHistory $history): ?MembershipWalletTransaction
    {
        return DB::transaction(function () use ($history) {
            $existing = MembershipWalletTransaction::where('membership_history_id', $history->id)
                ->where('type', 'CREDIT')
                ->first();

            if ($existing) {
                return $existing;
            }

            $amount = (int) round((float) $history->price);
            if ($amount <= 0) {
                return null;
            }

            $participant = Participant::lockForUpdate()->findOrFail($history->participant_id);

            $history->update(['wallet_balance' => $amount]);
            $participant->increment('wallet_balance', $amount);

            return MembershipWalletTransaction::create([
                'participant_id' => $participant->id,
                'membership_history_id' => $history->id,
                'type' => 'CREDIT',
                'amount' => $amount,
                'balance_after' => (int) $participant->fresh()->wallet_balance,
                'description' => "Deposit E-Wallet Membership ({$history->planLabel()})",
            ]);
        }, 3);
    }

    /**
     * Calculate event checkout details for a participant (discount & wallet split).
     *
     * @return array{
     *   base_price: int,
     *   discount_percentage: int,
     *   discount_amount: int,
     *   final_price: int,
     *   available_wallet: int,
     *   wallet_deducted: int,
     *   cash_due: int,
     *   is_fully_paid_by_wallet: bool
     * }
     */
    public function calculateEventCheckout(Event $event, Participant $participant): array
    {
        $basePrice = (int) round((float) $event->price);
        $isMember = $participant->isMembershipActive();
        $planKey = $participant->membership_type;

        $discountPercentage = 0;
        if ($isMember) {
            if ($planKey === 'tahunan') {
                $discountPercentage = 10;
            } elseif ($planKey === 'setengah_tahun') {
                $discountPercentage = 5;
            }
        }

        $discountAmount = (int) round($basePrice * $discountPercentage / 100);
        $finalPrice = max(0, $basePrice - $discountAmount);

        $availableWallet = $isMember ? (int) $participant->wallet_balance : 0;
        $walletDeducted = min($availableWallet, $finalPrice);
        $cashDue = max(0, $finalPrice - $walletDeducted);

        return [
            'base_price' => $basePrice,
            'discount_percentage' => $discountPercentage,
            'discount_amount' => $discountAmount,
            'final_price' => $finalPrice,
            'available_wallet' => $availableWallet,
            'wallet_deducted' => $walletDeducted,
            'cash_due' => $cashDue,
            'is_fully_paid_by_wallet' => ($finalPrice === 0 || $cashDue === 0),
        ];
    }

    /**
     * Process wallet deduction for event participation.
     */
    public function deductForEvent(Event $event, Participant $participant, EventParticipant $registration, int $deductionAmount): ?MembershipWalletTransaction
    {
        if ($deductionAmount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($event, $participant, $registration, $deductionAmount) {
            $p = Participant::lockForUpdate()->findOrFail($participant->id);

            // Cap deduction to current wallet balance
            $actualDeduction = min((int) $p->wallet_balance, $deductionAmount);
            if ($actualDeduction <= 0) {
                return null;
            }

            $activeHistory = $p->membershipHistories()
                ->where('status', MembershipHistory::STATUS_ACTIVE)
                ->where('end_date', '>=', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($activeHistory && $activeHistory->wallet_balance > 0) {
                $historyDeduction = min((int) $activeHistory->wallet_balance, $actualDeduction);
                $activeHistory->decrement('wallet_balance', $historyDeduction);
            }

            $p->decrement('wallet_balance', $actualDeduction);

            $walletTx = MembershipWalletTransaction::create([
                'participant_id' => $p->id,
                'membership_history_id' => $activeHistory?->id,
                'event_participant_id' => $registration->id,
                'type' => 'DEBIT',
                'amount' => $actualDeduction,
                'balance_after' => (int) $p->fresh()->wallet_balance,
                'description' => "Potongan saldo event: {$event->title}",
            ]);

            // Realize into SH3 Cash Ledger
            Sh3FinanceLedger::create([
                'type' => 'IN',
                'source_type' => 'membership_deduction',
                'source_id' => $registration->id,
                'amount' => $actualDeduction,
                'reference' => "EVT-REG-{$registration->id}",
                'description' => "Potongan saldo membership {$p->name} untuk event {$event->title}",
                'recorded_at' => now(),
            ]);

            return $walletTx;
        }, 3);
    }

    /**
     * Forfeit remaining wallet balance when membership duration expires.
     * (HANYA ketika masa membership sudah habis tapi masih ada saldonya).
     */
    public function expireHistory(MembershipHistory $history): ?MembershipWalletTransaction
    {
        return DB::transaction(function () use ($history) {
            $h = MembershipHistory::lockForUpdate()->findOrFail($history->id);
            $forfeitAmount = (int) $h->wallet_balance;

            if ($forfeitAmount <= 0) {
                return null;
            }

            $p = Participant::lockForUpdate()->findOrFail($h->participant_id);
            $actualForfeit = min((int) $p->wallet_balance, $forfeitAmount);

            $h->update(['wallet_balance' => 0]);
            if ($actualForfeit > 0) {
                $p->decrement('wallet_balance', $actualForfeit);
            }

            $tx = MembershipWalletTransaction::create([
                'participant_id' => $p->id,
                'membership_history_id' => $h->id,
                'type' => 'FORFEIT',
                'amount' => $actualForfeit,
                'balance_after' => (int) $p->fresh()->wallet_balance,
                'description' => "Saldo membership hangus karena masa aktif berakhir ({$h->planLabel()})",
            ]);

            // Realize into SH3 Cash Ledger
            Sh3FinanceLedger::create([
                'type' => 'IN',
                'source_type' => 'membership_forfeit',
                'source_id' => $h->id,
                'amount' => $actualForfeit,
                'reference' => "MBR-EXP-{$h->id}",
                'description' => "Sisa saldo membership hangus dari {$p->name} ({$h->planLabel()})",
                'recorded_at' => now(),
            ]);

            return $tx;
        }, 3);
    }
}

