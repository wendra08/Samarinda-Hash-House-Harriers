<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Participant;
use App\Models\Sponsor;
use App\Models\SponsorApplication;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SponsorApplicationService
{
    private function authorizeActor(int $actor, array $roles): void
    {
        $user = \App\Models\User::findOrFail($actor);
        abort_unless($user->is_active && in_array($user->role, $roles, true), 403);
    }

    public function review(int $id, array $data, int $actor): SponsorApplication
    {
        $this->authorizeActor($actor, ['sponsor', 'admin_full_access']);
        return DB::transaction(function () use ($id, $data, $actor) {
            $a = SponsorApplication::lockForUpdate()->findOrFail($id);
            if ($a->status === 'pending_finance') return $a;
            if ($a->status !== 'pending') throw ValidationException::withMessages(['status'=>'Hanya pengajuan baru yang dapat diteruskan ke Bendahara.']);
            if (!empty($data['sponsor_id']) && !Sponsor::whereKey($data['sponsor_id'])->where('is_active',true)->exists()) throw ValidationException::withMessages(['sponsor_id'=>'Pilih sponsor aktif.']);
            $a->update(['status'=>'pending_finance','tier'=>$data['tier'],'sponsor_id'=>$data['sponsor_id']??null,
                'sponsor_reviewed_by'=>$actor,'sponsor_reviewed_at'=>now(),'sponsor_review_note'=>$data['review_note']??null]);
            return $a;
        }, 3);
    }

    public function approve(int $id, array $data, int $actor): SponsorApplication
    {
        $this->authorizeActor($actor, ['bendahara', 'admin_full_access']);
        return DB::transaction(function () use ($id, $data, $actor) {
            $a = SponsorApplication::lockForUpdate()->findOrFail($id);
            if ($a->status === 'approved') {
                return $a;
            }
            if ($a->status !== 'pending_finance' || !$a->sponsor_reviewed_at || !$a->tier) {
                throw ValidationException::withMessages(['status' => 'Pengajuan harus ditinjau Admin Sponsor terlebih dahulu.']);
            }
            $event = Event::findOrFail($a->event_id);
            if (! in_array($event->status, ['publish', 'ongoing', 'completed'], true)) {
                throw ValidationException::withMessages(['status' => 'Event belum dipublikasikan atau sudah dibatalkan.']);
            }
            $p = Participant::findOrFail($a->participant_id);
            if (! app(RewardService::class)->isMember($p)) {
                throw ValidationException::withMessages(['participant' => 'Akun member pengaju sudah tidak tersedia.']);
            }
            if (! empty($a->sponsor_id)) {
                $sponsor = Sponsor::lockForUpdate()->findOrFail($a->sponsor_id);
                if (! $sponsor->is_active) {
                    throw ValidationException::withMessages(['sponsor_id' => 'Pilih sponsor aktif.']);
                }
            } else {
                $sponsor = Sponsor::create(['name' => $a->sponsor_name, 'logo' => $a->logo, 'contact_person' => $p->name,
                    'contact_phone' => $a->contact_phone, 'tier' => $a->tier === 'partner' ? 'media_partner' : $a->tier,
                    'year' => $event->start_date->year, 'is_active' => true, 'show_on_main' => false, 'created_by' => $actor]);
            }
            $contribution = app(RewardService::class)->contribution(['sponsor_id' => $sponsor->id, 'participant_id' => $p->id,
                'event_id' => $event->id, 'kind' => $a->kind, 'value' => $data['verified_value'], 'description' => $a->description,
                'reference' => 'SPONSOR-APPLICATION-'.$a->id], $actor);
            $link = $sponsor->events()->where('events.id', $event->id)->first();
            $sponsor->events()->syncWithoutDetaching([$event->id => ['package' => $a->tier, 'status' => 'approved',
                'value' => (float) ($link?->pivot->value ?? 0) + (int) $data['verified_value']]]);
            $a->update(['status' => 'approved', 'verified_value' => $data['verified_value'], 'tier' => $a->tier,
                'sponsor_id' => $sponsor->id, 'sponsor_contribution_id' => $contribution->id, 'reviewed_by' => $actor,
                'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null]);
            Cache::forget('api:events:list');
            Cache::forget('api:sponsors:list');

            return $a;
        }, 3);
    }

    public function reject(int $id, string $note, int $actor): void
    {
        $this->authorizeActor($actor, ['sponsor','bendahara','admin_full_access']);
        DB::transaction(function () use ($id, $note, $actor) {
            $a = SponsorApplication::lockForUpdate()->findOrFail($id);
            if ($a->status === 'rejected') {
                return;
            }
            if (!in_array($a->status, ['pending','pending_finance'],true)) {
                throw ValidationException::withMessages(['status' => 'Pengajuan yang disetujui tidak bisa ditolak ulang. Koreksi kontribusi melalui Poin & Ranking.']);
            }
            $this->authorizeActor($actor, $a->status === 'pending' ? ['sponsor','admin_full_access'] : ['bendahara','admin_full_access']);
            $a->update(['status' => 'rejected', 'review_note' => $note, 'reviewed_by' => $actor, 'reviewed_at' => now()]);
        });
    }
}
