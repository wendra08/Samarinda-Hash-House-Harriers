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
    public function approve(int $id, array $data, int $actor): SponsorApplication
    {
        return DB::transaction(function () use ($id, $data, $actor) {
            $a = SponsorApplication::lockForUpdate()->findOrFail($id);
            if ($a->status === 'approved') {
                return $a;
            }
            if ($a->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah ditolak. Member dapat membuat pengajuan baru.']);
            }
            $event = Event::findOrFail($a->event_id);
            if (! in_array($event->status, ['publish', 'ongoing', 'completed'], true)) {
                throw ValidationException::withMessages(['status' => 'Event belum dipublikasikan atau sudah dibatalkan.']);
            }
            $p = Participant::findOrFail($a->participant_id);
            if (! app(RewardService::class)->isMember($p)) {
                throw ValidationException::withMessages(['participant' => 'Akun member pengaju sudah tidak tersedia.']);
            }
            if (! empty($data['sponsor_id'])) {
                $sponsor = Sponsor::lockForUpdate()->findOrFail($data['sponsor_id']);
                if (! $sponsor->is_active) {
                    throw ValidationException::withMessages(['sponsor_id' => 'Pilih sponsor aktif.']);
                }
            } else {
                $sponsor = Sponsor::create(['name' => $a->sponsor_name, 'logo' => $a->logo, 'contact_person' => $p->name,
                    'contact_phone' => $a->contact_phone, 'tier' => $data['tier'] === 'partner' ? 'media_partner' : $data['tier'],
                    'year' => $event->start_date->year, 'is_active' => true, 'show_on_main' => false, 'created_by' => $actor]);
            }
            $contribution = app(RewardService::class)->contribution(['sponsor_id' => $sponsor->id, 'participant_id' => $p->id,
                'event_id' => $event->id, 'kind' => $a->kind, 'value' => $data['verified_value'], 'description' => $a->description,
                'reference' => 'SPONSOR-APPLICATION-'.$a->id], $actor);
            $link = $sponsor->events()->where('events.id', $event->id)->first();
            $sponsor->events()->syncWithoutDetaching([$event->id => ['package' => $data['tier'], 'status' => 'approved',
                'value' => (float) ($link?->pivot->value ?? 0) + (int) $data['verified_value']]]);
            $a->update(['status' => 'approved', 'verified_value' => $data['verified_value'], 'tier' => $data['tier'],
                'sponsor_id' => $sponsor->id, 'sponsor_contribution_id' => $contribution->id, 'reviewed_by' => $actor,
                'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null]);
            Cache::forget('api:events:list');
            Cache::forget('api:sponsors:list');

            return $a;
        }, 3);
    }

    public function reject(int $id, string $note, int $actor): void
    {
        DB::transaction(function () use ($id, $note, $actor) {
            $a = SponsorApplication::lockForUpdate()->findOrFail($id);
            if ($a->status === 'rejected') {
                return;
            }
            if ($a->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Pengajuan yang disetujui tidak bisa ditolak ulang. Koreksi kontribusi melalui Poin & Ranking.']);
            }
            $a->update(['status' => 'rejected', 'review_note' => $note, 'reviewed_by' => $actor, 'reviewed_at' => now()]);
        });
    }
}
