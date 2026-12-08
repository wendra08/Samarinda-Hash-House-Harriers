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
     * Resolve the canonical Sunday date (end of the Monday–Sunday ISO week) for a given date.
     */
    public function resolveSundayForDate(Carbon $date, ?Carbon $minStartDate = null): Carbon
    {
        $sunday = $date->copy()->startOfDay();
        if (! $sunday->isSunday()) {
            $sunday->next(Carbon::SUNDAY);
        }

        if ($minStartDate) {
            $minStart = $minStartDate->copy()->startOfDay();
            if ($sunday->lt($minStart)) {
                $sunday = $minStart->copy();
                if (! $sunday->isSunday()) {
                    $sunday->next(Carbon::SUNDAY);
                }
            }
        }

        return $sunday;
    }

    /**
     * Find a Weekly Run event that falls within the Monday–Sunday week ending on $sundayCursor.
     */
    public function findWeeklyEventForSunday(Carbon $sundayCursor): ?Event
    {
        $weekMonday = $sundayCursor->copy()->subDays(6)->startOfDay();
        $weekSundayEnd = $sundayCursor->copy()->endOfDay();

        return Event::query()
            ->with('category')
            ->where('status', '!=', Event::STATUS_CANCELLED)
            ->whereBetween('start_date', [$weekMonday, $weekSundayEnd])
            ->whereHas('category', function ($q) {
                $q->whereRaw('LOWER(TRIM(name)) != ?', ['major events']);
            })
            ->orderBy('start_date')
            ->first();
    }

    /**
     * Ensure a participant is registered (EventParticipant + QR + reward points) for a weekly event.
     */
    public function ensureWeeklyEventParticipant(Event $event, Participant $participant, int $walletDeducted = 0): EventParticipant
    {
        $existing = EventParticipant::where('event_id', $event->id)
            ->where('participant_id', $participant->id)
            ->first();

        if ($existing) {
            if ($walletDeducted > 0 && (int) $existing->wallet_deducted === 0) {
                $existing->update(['wallet_deducted' => $walletDeducted]);
            }

            return $existing;
        }

        $planKey = $participant->membership_type;
        $discountPercentage = match ($planKey) {
            'tahunan' => 10,
            'setengah_tahun' => 5,
            default => 0,
        };
        $basePrice = (int) round((float) $event->price);
        $discountAmount = (int) round($basePrice * $discountPercentage / 100);

        $registration = EventParticipant::create([
            'event_id' => $event->id,
            'participant_id' => $participant->id,
            'registration_type' => 'membership',
            'amount' => 0,
            'wallet_deducted' => $walletDeducted,
            'discount_amount' => $discountAmount,
            'payment_status' => 'confirmed',
            'is_membership_free' => true,
            'payment_id' => null,
        ]);

        try {
            $baseEventPrice = max($basePrice, 25000);
            app(RewardService::class)->awardEventParticipation($registration, $baseEventPrice);
        } catch (\Throwable) {
            // Keep auto-enrollment resilient if rewards are already awarded
        }

        try {
            app(QRCodeService::class)->generate($registration);
        } catch (\Throwable) {
            // Keep auto-enrollment resilient if QR generation fails in CLI
        }

        $participant->increment('total_events_participated');

        return $registration;
    }

    /**
     * Immediately deduct the weekly membership e-wallet share when an active member
     * manually registers for a Weekly Run event, using the same Sunday reference
     * (`WK-MBR-{history_id}-{sunday_Ymd}`) so the Sunday auto-deduction won't double-charge
     * or re-register the member.
     */
    public function deductForWeeklyEventRegistration(
        Event $event,
        Participant $participant,
        ?EventParticipant $eventParticipant = null
    ): int {
        if ($this->isMajorEvent($event)) {
            return 0;
        }

        $history = $participant->membershipHistories()
            ->where('status', MembershipHistory::STATUS_ACTIVE)
            ->where('wallet_balance', '>', 0)
            ->orderBy('id')
            ->first();

        if (! $history) {
            return 0;
        }

        $anchorDate = $event->start_date ? Carbon::parse($event->start_date)->startOfDay() : now()->startOfDay();
        $minStart = $history->start_date ? Carbon::parse($history->start_date)->startOfDay() : null;
        $sundayCursor = $this->resolveSundayForDate($anchorDate, $minStart);

        $sundayDateStr = $sundayCursor->format('Ymd');
        $reference = "WK-MBR-{$history->id}-{$sundayDateStr}";

        // If this week's deduction already occurred, link event_participant_id if missing and return 0
        if (Sh3FinanceLedger::where('reference', $reference)->exists()) {
            if ($eventParticipant) {
                $existingTx = MembershipWalletTransaction::where('membership_history_id', $history->id)
                    ->where('type', 'DEBIT')
                    ->whereNull('event_participant_id')
                    ->latest('id')
                    ->first();

                if ($existingTx) {
                    $existingTx->update([
                        'event_participant_id' => $eventParticipant->id,
                        'description' => "Potongan mingguan membership ({$history->planLabel()}) - {$event->title} (Minggu, {$sundayCursor->format('d M Y')})",
                    ]);
                    $eventParticipant->update(['wallet_deducted' => (int) $existingTx->amount]);
                }
            }

            return 0;
        }

        return DB::transaction(function () use ($history, $participant, $event, $eventParticipant, $sundayCursor, $reference) {
            $h = MembershipHistory::lockForUpdate()->find($history->id);
            if (! $h || (int) $h->wallet_balance <= 0) {
                return 0;
            }

            $p = Participant::lockForUpdate()->find($participant->id);
            if (! $p) {
                return 0;
            }

            if (Sh3FinanceLedger::where('reference', $reference)->exists()) {
                return 0;
            }

            $weeklyRate = (int) ($h->effective_event_price ?: ($h->membership_type === 'tahunan' ? 22500 : 23750));
            $deduction = min((int) $h->wallet_balance, $weeklyRate);

            if ($deduction <= 0) {
                return 0;
            }

            $h->decrement('wallet_balance', $deduction);
            $participantDeduction = min((int) $p->wallet_balance, $deduction);
            if ($participantDeduction > 0) {
                $p->decrement('wallet_balance', $participantDeduction);
            }

            $formattedDate = $sundayCursor->format('d M Y');

            MembershipWalletTransaction::create([
                'participant_id' => $p->id,
                'membership_history_id' => $h->id,
                'event_participant_id' => $eventParticipant?->id,
                'type' => 'DEBIT',
                'amount' => $deduction,
                'balance_after' => (int) $p->fresh()->wallet_balance,
                'description' => "Potongan mingguan membership ({$h->planLabel()}) - {$event->title} (Daftar Mandiri, Minggu {$formattedDate})",
            ]);

            Sh3FinanceLedger::create([
                'type' => 'IN',
                'source_type' => 'membership_deduction',
                'source_id' => $h->id,
                'amount' => $deduction,
                'reference' => $reference,
                'description' => "Pemasukkan mingguan membership {$p->name} ({$h->planLabel()}) - {$event->title}",
                'recorded_at' => now(),
            ]);

            if ($eventParticipant) {
                $eventParticipant->update(['wallet_deducted' => $deduction]);
            }

            return $deduction;
        }, 3);
    }

    /**
     * Process automatic weekly Sunday deductions and auto-registrations for all active memberships.
     * Idempotent per (membership_history_id, Sunday date):
     * - If the member already manually registered for that week's event (so reference `WK-MBR-{history_id}-{sunday_Ymd}`
     *   or a confirmed membership registration for that week's event already exists with deduction), it skips deduction
     *   and does NOT re-register.
     * - Otherwise, if there is a Weekly Run event in that week, it automatically registers the member (`EventParticipant`)
     *   and links the wallet deduction to that event.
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
                $weeklyEvent = $this->findWeeklyEventForSunday($cursor);

                // Check if member already registered for this week's event and had their wallet deducted
                $existingEventReg = null;
                if ($weeklyEvent) {
                    $existingEventReg = EventParticipant::where('event_id', $weeklyEvent->id)
                        ->where('participant_id', $history->participant_id)
                        ->first();
                }

                $alreadyDeducted = Sh3FinanceLedger::where('reference', $reference)->exists()
                    || ($existingEventReg && (int) $existingEventReg->wallet_deducted > 0);

                if ($alreadyDeducted) {
                    // Even if already deducted earlier before an event existed, ensure auto-enrollment link if a weekly event exists for this week
                    if ($weeklyEvent) {
                        $ep = $this->ensureWeeklyEventParticipant($weeklyEvent, Participant::find($history->participant_id));
                        $unlinkedTx = MembershipWalletTransaction::where('membership_history_id', $history->id)
                            ->where('type', 'DEBIT')
                            ->whereNull('event_participant_id')
                            ->where('description', 'like', '%' . $cursor->format('d M Y') . '%')
                            ->first();
                        if ($unlinkedTx) {
                            $unlinkedTx->update([
                                'event_participant_id' => $ep->id,
                                'description' => "Potongan mingguan membership ({$history->planLabel()}) - {$weeklyEvent->title} (Otomatis Mingguan, {$cursor->format('d M Y')})",
                            ]);
                            if ((int) $ep->wallet_deducted === 0) {
                                $ep->update(['wallet_deducted' => (int) $unlinkedTx->amount]);
                            }
                        }
                    }
                } else {
                    $didDeduct = DB::transaction(function () use ($history, $cursor, $reference, $weeklyEvent) {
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

                        // Auto-register member into this week's Weekly Run event if one exists and they haven't registered manually
                        $eventParticipant = null;
                        if ($weeklyEvent) {
                            $eventParticipant = $this->ensureWeeklyEventParticipant($weeklyEvent, $p, $deduction);
                        }

                        $h->decrement('wallet_balance', $deduction);
                        $participantDeduction = min((int) $p->wallet_balance, $deduction);
                        if ($participantDeduction > 0) {
                            $p->decrement('wallet_balance', $participantDeduction);
                        }

                        $recordedAt = $cursor->copy()->setTime(8, 0, 0);
                        $formattedDate = $cursor->format('d M Y');
                        $eventTitleSuffix = $weeklyEvent ? " - {$weeklyEvent->title}" : '';

                        $walletTx = MembershipWalletTransaction::create([
                            'participant_id' => $p->id,
                            'membership_history_id' => $h->id,
                            'event_participant_id' => $eventParticipant?->id,
                            'type' => 'DEBIT',
                            'amount' => $deduction,
                            'balance_after' => (int) $p->fresh()->wallet_balance,
                            'description' => $weeklyEvent
                                ? "Potongan mingguan membership ({$h->planLabel()}) - {$weeklyEvent->title} (Otomatis Mingguan, {$formattedDate})"
                                : "Potongan mingguan membership ({$h->planLabel()}) - Minggu, {$formattedDate}",
                        ]);

                        // If no weekly event existed, still award the weekly membership participation point directly
                        if (! $eventParticipant) {
                            try {
                                app(RewardService::class)->awardWeeklyWalletDeduction($walletTx);
                            } catch (\Throwable) {
                                // Keep weekly deduction resilient
                            }
                        }

                        Sh3FinanceLedger::create([
                            'type' => 'IN',
                            'source_type' => 'membership_deduction',
                            'source_id' => $h->id,
                            'amount' => $deduction,
                            'reference' => $reference,
                            'description' => "Pemasukkan mingguan membership {$p->name} ({$h->planLabel()}){$eventTitleSuffix} - {$formattedDate}",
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
     * Ensure an active Membership participant is enrolled in a Weekly Run event
     * when scanning their Profile QR (Point 12), even if the Sunday cron has not yet run.
     */
    public function ensureActiveMembershipWeeklyEnrollment(Event $event, Participant $participant): ?EventParticipant
    {
        if ($this->isMajorEvent($event) || ! $participant->isMembershipActive()) {
            return null;
        }

        // Catch up any due Sunday deductions first (idempotent)
        $this->processWeeklySundayDeductions();

        $existing = EventParticipant::where('event_id', $event->id)
            ->where('participant_id', $participant->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        // Active membership on a Weekly Run: auto-enroll using their membership benefit
        return $this->ensureWeeklyEventParticipant($event, $participant, 0);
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
