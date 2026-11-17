<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\MembershipHistory;
use App\Models\MembershipWalletTransaction;
use App\Models\Participant;
use App\Models\Sh3FinanceLedger;
use Illuminate\Support\Carbon;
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
     * Determine whether an event is a Major Event (where membership e-wallet cannot be used
     * and separate member_price vs general price applies).
     */
    public function isMajorEvent(Event $event): bool
    {
        $event->loadMissing('category');
        $categoryName = trim((string) ($event->category?->name ?? ''));

        return strcasecmp($categoryName, 'Major Events') === 0;
    }

    /**
     * Calculate event checkout details for a participant.
     * E-Wallet membership is deducted automatically every Sunday and is ONLY valid for weekly events
     * (cannot be used for Merchandise or Major Events).
     * Major Events support 2 prices: general price (`price`) and membership price (`member_price`).
     *
     * @return array{
     *   base_price: int,
     *   member_price: int,
     *   discount_percentage: int,
     *   discount_amount: int,
     *   final_price: int,
     *   available_wallet: int,
     *   wallet_deducted: int,
     *   cash_due: int,
     *   is_fully_paid_by_wallet: bool,
     *   is_major_event: bool
     * }
     */
    public function calculateEventCheckout(Event $event, Participant $participant): array
    {
        $basePrice = (int) round((float) $event->price);
        $memberPrice = $event->member_price !== null
            ? (int) round((float) $event->member_price)
            : $basePrice;
        $isMember = $participant->isMembershipActive()
            || $participant->membershipHistories()
                ->where('status', MembershipHistory::STATUS_ACTIVE)
                ->where('end_date', '>=', now()->toDateString())
                ->exists();
        $isMajor = $this->isMajorEvent($event);

        // Major Events: E-wallet cannot be used; active members pay member_price (fallback to basePrice)
        if ($isMajor) {
            $effectivePrice = $isMember ? $memberPrice : $basePrice;

            return [
                'base_price' => $basePrice,
                'member_price' => $memberPrice,
                'discount_percentage' => 0,
                'discount_amount' => max(0, $basePrice - $effectivePrice),
                'final_price' => $effectivePrice,
                'available_wallet' => 0,
                'wallet_deducted' => 0,
                'cash_due' => $effectivePrice,
                'is_fully_paid_by_wallet' => ($effectivePrice === 0),
                'is_major_event' => true,
            ];
        }

        // Non-member on weekly event: pays normal ticket price
        if (! $isMember) {
            return [
                'base_price' => $basePrice,
                'member_price' => $basePrice,
                'discount_percentage' => 0,
                'discount_amount' => 0,
                'final_price' => $basePrice,
                'available_wallet' => 0,
                'wallet_deducted' => 0,
                'cash_due' => $basePrice,
                'is_fully_paid_by_wallet' => ($basePrice === 0),
                'is_major_event' => false,
            ];
        }

        // Weekly event for active membership holder: covered by weekly Sunday e-wallet deduction
        $planKey = $participant->membership_type;
        $discountPercentage = match ($planKey) {
            'tahunan' => 10,
            'setengah_tahun' => 5,
            default => 0,
        };
        $discountAmount = (int) round($basePrice * $discountPercentage / 100);

        return [
            'base_price' => $basePrice,
            'member_price' => $basePrice,
            'discount_percentage' => $discountPercentage,
            'discount_amount' => $discountAmount,
            'final_price' => 0,
            'available_wallet' => (int) $participant->wallet_balance,
            'wallet_deducted' => 0,
            'cash_due' => 0,
            'is_fully_paid_by_wallet' => true,
            'is_major_event' => false,
        ];
    }

    /**
     * Process automatic weekly Sunday deductions for all active memberships.
     * Idempotent per (membership_history_id, Sunday date).
     */
    public function processWeeklySundayDeductions(?Carbon $asOf = null): int
    {
        $asOf = ($asOf ? $asOf->copy() : now())->endOfDay();

        // First, restore any active membership history whose end_date was previously cut at Dec 31
        $this->restoreTruncatedMembershipDurations();

        $histories = MembershipHistory::query()
            ->whereIn('status', [MembershipHistory::STATUS_ACTIVE, MembershipHistory::STATUS_EXPIRED])
            ->where('wallet_balance', '>', 0)
            ->orderBy('id')
            ->get();

        $processedCount = 0;

        foreach ($histories as $history) {
            if (! $history->start_date) {
                continue;
            }

            $startDate = Carbon::parse($history->start_date)->startOfDay();
            $endDate = $history->end_date
                ? Carbon::parse($history->end_date)->endOfDay()
                : $asOf->copy();

            $upperBound = $endDate->lt($asOf) ? $endDate : $asOf;
            if ($upperBound->lt($startDate)) {
                continue;
            }

            // Find the first Sunday on or after $startDate
            $cursor = $startDate->copy();
            if (! $cursor->isSunday()) {
                $cursor->next(Carbon::SUNDAY);
            }

            while ($cursor->lte($upperBound)) {
                $sundayDateStr = $cursor->format('Ymd');
                $reference = "WK-MBR-{$history->id}-{$sundayDateStr}";

                $alreadyDeducted = Sh3FinanceLedger::where('reference', $reference)->exists();

                if (! $alreadyDeducted) {
                    $didDeduct = DB::transaction(function () use ($history, $cursor, $reference) {
                        $h = MembershipHistory::lockForUpdate()->find($history->id);
                        if (! $h || (int) $h->wallet_balance <= 0) {
                            return false;
                        }

                        $p = Participant::lockForUpdate()->find($h->participant_id);
                        if (! $p) {
                            return false;
                        }

                        if (Sh3FinanceLedger::where('reference', $reference)->exists()) {
                            return false;
                        }

                        $weeklyRate = (int) ($h->effective_event_price ?: ($h->membership_type === 'tahunan' ? 22500 : 23750));
                        $deduction = min((int) $h->wallet_balance, $weeklyRate);

                        if ($deduction <= 0) {
                            return false;
                        }

                        $h->decrement('wallet_balance', $deduction);
                        $participantDeduction = min((int) $p->wallet_balance, $deduction);
                        if ($participantDeduction > 0) {
                            $p->decrement('wallet_balance', $participantDeduction);
                        }

                        $recordedAt = $cursor->copy()->setTime(8, 0, 0);
                        $formattedDate = $cursor->format('d M Y');

                        MembershipWalletTransaction::create([
                            'participant_id' => $p->id,
                            'membership_history_id' => $h->id,
                            'event_participant_id' => null,
                            'type' => 'DEBIT',
                            'amount' => $deduction,
                            'balance_after' => (int) $p->fresh()->wallet_balance,
                            'description' => "Potongan mingguan membership ({$h->planLabel()}) - Minggu, {$formattedDate}",
                        ]);

                        Sh3FinanceLedger::create([
                            'type' => 'IN',
                            'source_type' => 'membership_deduction',
                            'source_id' => $h->id,
                            'amount' => $deduction,
                            'reference' => $reference,
                            'description' => "Pemasukkan mingguan membership {$p->name} ({$h->planLabel()}) - {$formattedDate}",
                            'recorded_at' => $recordedAt,
                        ]);

                        return true;
                    }, 3);

                    if ($didDeduct) {
                        $processedCount++;
                    }
                }

                // Stop early if history balance reached 0
                if ((int) $history->fresh()->wallet_balance <= 0) {
                    break;
                }

                $cursor->addWeek();
            }
        }

        return $processedCount;
    }

    /**
     * Restore any MembershipHistory and Participant end_date that was truncated to Dec 31
     * instead of its full 12-month / 6-month normal_end_date.
     */
    public function restoreTruncatedMembershipDurations(): void
    {
        $truncated = MembershipHistory::query()
            ->where('status', MembershipHistory::STATUS_ACTIVE)
            ->whereNotNull('normal_end_date')
            ->whereColumn('end_date', '<', 'normal_end_date')
            ->get();

        foreach ($truncated as $history) {
            $history->update([
                'end_date' => $history->normal_end_date,
            ]);

            if ($history->participant) {
                $history->participant->update([
                    'membership_end_date' => $history->normal_end_date,
                ]);
            }
        }
    }
}
