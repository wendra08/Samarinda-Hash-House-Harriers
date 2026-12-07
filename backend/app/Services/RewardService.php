<?php

namespace App\Services;

use App\Models\MerchandiseOrder;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\PointTransaction;
use App\Models\RewardSetting;
use App\Models\Sponsor;
use App\Models\SponsorContribution;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RewardService
{
    public function settings(): RewardSetting
    {
        $settings = RewardSetting::find(1);
        if (! $settings) {
            $settings = RewardSetting::create([
                'id' => 1,
                'rupiah_per_point' => 25000,
                'tiers' => [
                    ['name' => 'Bronze', 'minimum' => 0],
                    ['name' => 'Silver', 'minimum' => 101],
                    ['name' => 'Gold', 'minimum' => 201],
                    ['name' => 'Platinum', 'minimum' => 301],
                    ['name' => 'Diamond', 'minimum' => 501],
                ],
            ]);
        }

        $tiers = collect($settings->tiers ?? []);
        if ($tiers->count() < 5) {
            $defaultTiers = [
                ['name' => 'Bronze', 'minimum' => 0],
                ['name' => 'Silver', 'minimum' => 101],
                ['name' => 'Gold', 'minimum' => 201],
                ['name' => 'Platinum', 'minimum' => 301],
                ['name' => 'Diamond', 'minimum' => 501],
            ];
            $merged = collect($defaultTiers)->map(function ($default) use ($tiers) {
                $existing = $tiers->firstWhere('name', $default['name']);
                return $existing ?: $default;
            })->sortBy('minimum')->values()->all();

            $settings->update(['tiers' => $merged]);
            $settings->refresh();
        }

        return $settings;
    }

    public function isMember(Participant $p): bool
    {
        return $p->user()->where('role', 'participant')->exists();
    }

    // Caller holds the owner row lock. Money remainders are stored in cents, not floats.
    private function convert(string $owner, int $id, string $category, int $minor, int $rate): array
    {
        DB::table('reward_buckets')->insertOrIgnore(['owner_type' => $owner, 'owner_id' => $id, 'category' => $category, 'remainder_minor' => 0]);
        $q = DB::table('reward_buckets')->where(['owner_type' => $owner, 'owner_id' => $id, 'category' => $category]);
        $old = (int) $q->lockForUpdate()->value('remainder_minor');
        $points = max(0, intdiv($old + $minor, $rate * 100));
        $next = $old + $minor - $points * $rate * 100;
        $q->update(['remainder_minor' => $next]);

        return [$points, $next - $old];
    }

    private function undoRemainder(string $owner, int $id, string $category, int $delta): void
    {
        DB::table('reward_buckets')->where(['owner_type' => $owner, 'owner_id' => $id, 'category' => $category])->decrement('remainder_minor', $delta);
    }

    private function balance(Participant $p, int $change): void
    {
        $net = (int) $p->point_balance - (int) $p->reward_debt + $change;
        $p->update(['point_balance' => max(0, $net), 'reward_debt' => max(0, -$net)]);
    }

    private function credit(Participant $p, array $data): void
    {
        PointTransaction::create($data + ['participant_id' => $p->id, 'type' => 'EARN']);
        $this->balance($p, $data['amount']);
        $earned = (int) PointTransaction::where('participant_id', $p->id)->whereIn('reward_category', ['member', 'sponsor'])->sum('amount');
        if ($earned > $p->tier_points) {
            $p->update(['tier_points' => $earned]);
        }
    }

    public function awardPayment(Payment $payment): void
    {
        // Pembelian membership tidak mendapatkan poin.
        // Poin HANYA didapat ketika mengikuti event (event_registration) dan menjadi sponsor.
        if ($payment->status !== 'confirmed' || $payment->payment_type !== 'event_registration') {
            return;
        }
        $p = Participant::lockForUpdate()->find($payment->participant_id);
        if (! $p || ! $this->isMember($p)) {
            return;
        }
        if (PointTransaction::where('source_type', 'payment_reward')->where('source_id', $payment->id)->exists()) {
            return;
        }
        $rate = $this->settings()->rupiah_per_point;
        [$points,$delta] = $this->convert('participant', $p->id, 'member', (int) round((float) $payment->amount * 100), $rate);
        $this->credit($p, ['amount' => $points, 'source_type' => 'payment_reward', 'source_id' => $payment->id,
            'reward_category' => 'member', 'eligible_amount' => $payment->amount, 'point_rate' => $rate, 'remainder_delta' => $delta,
            'adjusted_by' => $payment->confirmed_by, 'note' => 'Pembayaran event '.$payment->invoice_number]);
    }

    /**
     * Award points for event participation via active membership.
     * Uses the full base event price (at least 1 full point rate) so membership holders
     * always receive points when registering for an event.
     */
    public function awardEventParticipation(\App\Models\EventParticipant $ep, int $amount): void
    {
        $p = Participant::lockForUpdate()->find($ep->participant_id);
        if (! $p || ! $this->isMember($p)) {
            return;
        }

        $rate = $this->settings()->rupiah_per_point;
        $eventBasePrice = (int) round((float) ($ep->event?->price ?? 0));
        $eligibleAmount = max($amount, $eventBasePrice, $rate);

        $existingTx = PointTransaction::where('source_type', 'event_participation')
            ->where('source_id', $ep->id)
            ->first();

        if ($existingTx) {
            if ((int) $existingTx->amount > 0) {
                return;
            }
            // Repair previously recorded 0-point transaction caused by discounted wallet amount < rate
            $this->undoRemainder('participant', $p->id, 'member', (int) $existingTx->remainder_delta);
            $existingTx->delete();
        }

        [$points, $delta] = $this->convert('participant', $p->id, 'member', (int) round((float) $eligibleAmount * 100), $rate);
        $this->credit($p, [
            'amount' => $points,
            'source_type' => 'event_participation',
            'source_id' => $ep->id,
            'reward_category' => 'member',
            'eligible_amount' => $eligibleAmount,
            'point_rate' => $rate,
            'remainder_delta' => $delta,
            'adjusted_by' => null,
            'note' => 'Keikutsertaan Event ' . ($ep->event?->title ?? '#' . $ep->event_id),
        ]);
    }

    /**
     * Award points for a weekly membership e-wallet deduction when no Weekly Run event
     * record existed for that Sunday (`source_type = 'weekly_membership_deduction'`).
     */
    public function awardWeeklyWalletDeduction(\App\Models\MembershipWalletTransaction $tx): void
    {
        if ($tx->type !== 'DEBIT' || $tx->event_participant_id !== null) {
            return;
        }

        $p = Participant::lockForUpdate()->find($tx->participant_id);
        if (! $p || ! $this->isMember($p)) {
            return;
        }

        $existingTx = PointTransaction::where('source_type', 'weekly_membership_deduction')
            ->where('source_id', $tx->id)
            ->first();

        if ($existingTx && (int) $existingTx->amount > 0) {
            return;
        }

        if ($existingTx) {
            $this->undoRemainder('participant', $p->id, 'member', (int) $existingTx->remainder_delta);
            $existingTx->delete();
        }

        $rate = $this->settings()->rupiah_per_point;
        $eligibleAmount = max((int) $tx->amount, 25000, $rate);

        [$points, $delta] = $this->convert('participant', $p->id, 'member', (int) round((float) $eligibleAmount * 100), $rate);
        $this->credit($p, [
            'amount' => $points,
            'source_type' => 'weekly_membership_deduction',
            'source_id' => $tx->id,
            'reward_category' => 'member',
            'eligible_amount' => $eligibleAmount,
            'point_rate' => $rate,
            'remainder_delta' => $delta,
            'adjusted_by' => null,
            'note' => 'Keikutsertaan Mingguan Membership (' . ($tx->description ?: 'Potongan E-Wallet Mingguan') . ')',
        ]);
    }

    /**
     * Ensure all confirmed membership event registrations and automatic Sunday e-wallet deductions
     * have their points properly awarded.
     */
    public function syncMembershipEventPoints(): void
    {
        // Make sure any due Sunday auto-deductions & auto-registrations are processed first
        app(MemberWalletService::class)->processWeeklySundayDeductions();

        $registrations = \App\Models\EventParticipant::with('event')
            ->where('payment_status', 'confirmed')
            ->where(function ($q) {
                $q->where('registration_type', 'membership')
                  ->orWhere('is_membership_free', true)
                  ->orWhere('wallet_deducted', '>', 0);
            })
            ->get();

        foreach ($registrations as $ep) {
            $hasValidTx = PointTransaction::where('source_type', 'event_participation')
                ->where('source_id', $ep->id)
                ->where('amount', '>', 0)
                ->exists();

            if (! $hasValidTx) {
                DB::transaction(function () use ($ep) {
                    $basePrice = max((int) round((float) ($ep->event?->price ?? 0)), 25000);
                    $this->awardEventParticipation($ep, $basePrice);
                });
            }
        }

        // Also award points for any Sunday e-wallet deduction that didn't have a specific Weekly Run event record
        $unlinkedDeductions = \App\Models\MembershipWalletTransaction::where('type', 'DEBIT')
            ->whereNull('event_participant_id')
            ->where('description', 'like', 'Potongan mingguan membership%')
            ->get();

        foreach ($unlinkedDeductions as $wtx) {
            $hasValidTx = PointTransaction::where('source_type', 'weekly_membership_deduction')
                ->where('source_id', $wtx->id)
                ->where('amount', '>', 0)
                ->exists();

            if (! $hasValidTx) {
                DB::transaction(function () use ($wtx) {
                    $this->awardWeeklyWalletDeduction($wtx);
                });
            }
        }
    }

    public function reversePayment(Payment $payment, int $actor): void
    {
        $p = Participant::lockForUpdate()->find($payment->participant_id);
        if (! $p) {
            return;
        }
        $earn = PointTransaction::where('source_type', 'payment_reward')->where('source_id', $payment->id)->first();
        if (! $earn || PointTransaction::where('source_type', 'payment_reward_void')->where('source_id', $payment->id)->exists()) {
            return;
        }
        PointTransaction::create(['participant_id' => $p->id, 'type' => 'ADJUSTMENT', 'amount' => -$earn->amount,
            'source_type' => 'payment_reward_void', 'source_id' => $payment->id, 'reward_category' => 'member',
            'adjusted_by' => $actor, 'note' => 'Koreksi pembayaran '.$payment->invoice_number]);
        $this->undoRemainder('participant', $p->id, 'member', $earn->remainder_delta);
        $this->balance($p, -$earn->amount);
        $earned = (int) PointTransaction::where('participant_id', $p->id)->whereIn('reward_category', ['member', 'sponsor'])->sum('amount');
        $p->update(['tier_points' => max(0, $earned)]);
    }

    public function reverseEventParticipation(\App\Models\EventParticipant $ep): void
    {
        $tx = PointTransaction::where('source_type', 'event_participation')
            ->where('source_id', $ep->id)
            ->first();

        if (! $tx || (int) $tx->amount <= 0) {
            return;
        }

        $p = Participant::lockForUpdate()->find($ep->participant_id);
        if (! $p) {
            return;
        }

        $this->undoRemainder('participant', $p->id, 'member', (int) $tx->remainder_delta);
        PointTransaction::create([
            'participant_id' => $p->id,
            'type' => 'ADJUSTMENT',
            'amount' => -$tx->amount,
            'reward_category' => 'member',
            'source_type' => 'event_participation_void',
            'source_id' => $ep->id,
            'note' => 'Pembatalan keikutsertaan event #' . $ep->event_id,
        ]);
        $this->balance($p, -$tx->amount);
        $earned = (int) PointTransaction::where('participant_id', $p->id)->whereIn('reward_category', ['member', 'sponsor'])->sum('amount');
        $p->update(['tier_points' => max(0, $earned)]);
    }

    public function contribution(array $data, int $actor): SponsorContribution
    {
        return DB::transaction(function () use ($data, $actor) {
            $sponsor = Sponsor::lockForUpdate()->findOrFail($data['sponsor_id']);
            $p = ! empty($data['participant_id']) ? Participant::lockForUpdate()->findOrFail($data['participant_id']) : null;
            if ($p && ! $this->isMember($p)) {
                throw ValidationException::withMessages(['participant_id' => 'Pilih profil dengan akun peserta SH3.']);
            }

            if (empty($data['reference'])) {
                $datePrefix = 'CTR-' . date('Ymd') . '-';
                $nextSeq = SponsorContribution::where('reference', 'like', $datePrefix . '%')->count() + 1;
                $candidate = $datePrefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
                while (SponsorContribution::where('reference', $candidate)->exists()) {
                    $nextSeq++;
                    $candidate = $datePrefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
                }
                $data['reference'] = $candidate;
            } else {
                $existing = SponsorContribution::where('reference', $data['reference'])->first();
                if ($existing) {
                    throw ValidationException::withMessages(['reference' => 'Referensi sudah dicatat. Gunakan referensi transaksi yang unik.']);
                }
            }

            $rate = $this->settings()->rupiah_per_point;
            [$points,$delta] = $this->convert('sponsor', $sponsor->id, 'sponsor', (int) round($data['value'] * 100), $rate);
            [$memberPoints,$memberDelta] = $p ? $this->convert('participant', $p->id, 'sponsor', (int) round($data['value'] * 100), $rate) : [0, 0];
            $c = SponsorContribution::create($data + ['point_rate' => $rate, 'points' => $points, 'remainder_delta' => $delta, 'member_points' => $memberPoints, 'member_remainder_delta' => $memberDelta, 'created_by' => $actor]);
            if ($p) {
                $this->credit($p, ['amount' => $memberPoints, 'source_type' => 'sponsor_contribution', 'source_id' => $c->id,
                    'reward_category' => 'sponsor', 'eligible_amount' => $c->value, 'point_rate' => $rate, 'remainder_delta' => $memberDelta,
                    'adjusted_by' => $actor, 'note' => 'Sponsor '.$sponsor->name.' / '.$c->reference]);
            }

            if (($data['kind'] ?? 'money') === 'money') {
                $contribEvent = $c->event_id ? \App\Models\Event::with('category')->find($c->event_id) : null;
                $isMajorEvent = $contribEvent?->isMajorEvent() ?? false;

                app(\App\Services\FinanceService::class)->recordInflow(
                    'sponsor_contribution',
                    (int) round((float) $c->value),
                    $c->reference,
                    ($isMajorEvent ? "Kontribusi sponsor Major Event ({$contribEvent->title})" : 'Kontribusi sponsor uang tunai') . ": {$sponsor->name} ({$c->reference})",
                    $c->id,
                    $actor,
                    $isMajorEvent ? \App\Models\Sh3FinanceLedger::SCOPE_MAJOR_EVENT : \App\Models\Sh3FinanceLedger::SCOPE_REGULAR,
                    $contribEvent?->id,
                    'transfer'
                );
            }

            return $c;
        }, 3);
    }

    public function voidContribution(int $id, int $actor, string $reason): void
    {
        DB::transaction(function () use ($id, $actor, $reason) {
            $c = SponsorContribution::lockForUpdate()->findOrFail($id);
            if ($c->voided_at) {
                return;
            }
            Sponsor::lockForUpdate()->findOrFail($c->sponsor_id);
            $p = $c->participant_id ? Participant::lockForUpdate()->findOrFail($c->participant_id) : null;
            $this->undoRemainder('sponsor', $c->sponsor_id, 'sponsor', $c->remainder_delta);
            if ($p) {
                $this->undoRemainder('participant', $p->id, 'sponsor', $c->member_remainder_delta);
                PointTransaction::create(['participant_id' => $p->id, 'type' => 'ADJUSTMENT', 'amount' => -$c->member_points,
                    'reward_category' => 'sponsor', 'source_type' => 'sponsor_contribution_void', 'source_id' => $c->id,
                    'adjusted_by' => $actor, 'note' => $reason]);
                $this->balance($p, -$c->member_points);
                $earned = (int) PointTransaction::where('participant_id', $p->id)->whereIn('reward_category', ['member', 'sponsor'])->sum('amount');
                $p->update(['tier_points' => max(0, $earned)]);
            }
            \App\Models\Sh3FinanceLedger::where('source_type', 'sponsor_contribution')
                ->where('source_id', $c->id)
                ->delete();
            $c->update(['voided_at' => now(), 'voided_by' => $actor, 'void_reason' => $reason]);
            if (\App\Models\SponsorApplication::where('sponsor_contribution_id',$c->id)->exists()) {
                $remaining=SponsorContribution::where('sponsor_id',$c->sponsor_id)->where('event_id',$c->event_id)->whereNull('voided_at')->sum('value');
                Sponsor::findOrFail($c->sponsor_id)->events()->updateExistingPivot($c->event_id, ['value'=>$remaining,'status'=>$remaining>0?'approved':'rejected']);
            }

        }, 3);
    }

    public function redeem(MerchandiseOrder $order, int $points): void
    {
        $p = Participant::lockForUpdate()->findOrFail($order->participant_id);
        if (PointTransaction::where('source_type', 'merchandise_redeem')->where('source_id', $order->id)->exists()) {
            return;
        }
        if (! $this->isMember($p) || $p->point_balance < $points || $p->reward_debt > 0) {
            throw ValidationException::withMessages(['use_points' => 'Saldo poin tidak mencukupi atau akun tidak memenuhi syarat.']);
        }
        PointTransaction::create(['participant_id' => $p->id, 'type' => 'REDEEM', 'amount' => -$points,
            'source_type' => 'merchandise_redeem', 'source_id' => $order->id, 'merchandise_order_id' => $order->id, 'note' => 'Penukaran merchandise']);
        $this->balance($p, -$points);
    }

    public function returnRedemption(MerchandiseOrder $order): void
    {
        $p = Participant::lockForUpdate()->findOrFail($order->participant_id);
        $spent = PointTransaction::where('source_type', 'merchandise_redeem')->where('source_id', $order->id)->first();
        if (! $spent || PointTransaction::where('source_type', 'merchandise_return')->where('source_id', $order->id)->exists()) {
            return;
        }
        PointTransaction::create(['participant_id' => $p->id, 'type' => 'REVERSAL', 'amount' => -$spent->amount,
            'source_type' => 'merchandise_return', 'source_id' => $order->id, 'merchandise_order_id' => $order->id, 'note' => 'Pengembalian poin pesanan']);
        $this->balance($p, -$spent->amount);
    }

    public function summary(Participant $p): array
    {
        $this->syncMembershipEventPoints();
        $p->refresh();

        $totals = PointTransaction::where('participant_id', $p->id)->whereIn('reward_category', ['member', 'sponsor'])
            ->selectRaw('reward_category, SUM(amount) as total')->groupBy('reward_category')->pluck('total', 'reward_category');
        $tiers = collect($this->settings()->tiers)->sortBy('minimum');
        $tier = $tiers->filter(fn ($t) => $p->tier_points >= $t['minimum'])->last();
        $remainders = DB::table('reward_buckets')->where(['owner_type' => 'participant', 'owner_id' => $p->id])->pluck('remainder_minor', 'category');

        return ['balance' => (int) $p->point_balance, 'debt' => (int) $p->reward_debt,
            'member_points' => (int) ($totals['member'] ?? 0), 'sponsor_points' => (int) ($totals['sponsor'] ?? 0),
            'tier' => $tier['name'] ?? 'Bronze', 'tier_points' => (int) $p->tier_points, 'tiers' => $tiers->values(),
            'member_remainder' => (int) ($remainders['member'] ?? 0) / 100, 'sponsor_remainder' => (int) ($remainders['sponsor'] ?? 0) / 100,
            'rupiah_per_point' => $this->settings()->rupiah_per_point];
    }

    public function memberRanking()
    {
        $this->syncMembershipEventPoints();

        return Participant::query()->whereHas('user', fn ($q) => $q->where('role', 'participant'))
            ->join('point_transactions as pt', 'pt.participant_id', '=', 'participants.id')->where('pt.reward_category', 'member')
            ->select('participants.id', 'participants.name', 'participants.hash_id', 'participants.tier_points')->selectRaw('SUM(pt.amount) as points, RANK() OVER (ORDER BY SUM(pt.amount) DESC) as `rank`')
            ->groupBy('participants.id', 'participants.name', 'participants.hash_id', 'participants.tier_points')->havingRaw('SUM(pt.amount) > 0')
            ->orderByDesc('points')->orderBy('participants.id');
    }

    public function sponsorRanking()
    {
        return Sponsor::query()->join('sponsor_contributions as sc','sc.sponsor_id','=','sponsors.id')->whereNull('sc.voided_at')
            ->select('sponsors.id','sponsors.name','sponsors.logo','sponsors.tier')->selectRaw('SUM(sc.points) as points, RANK() OVER (ORDER BY SUM(sc.points) DESC) as `rank`')
            ->groupBy('sponsors.id','sponsors.name','sponsors.logo','sponsors.tier')->havingRaw('SUM(sc.points) > 0')->orderByDesc('points')->orderBy('sponsors.id');
    }
}
