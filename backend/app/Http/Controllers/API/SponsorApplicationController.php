<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Models\SponsorApplication;
use App\Services\MajorEventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SponsorApplicationController extends Controller
{
    private function member(Request $r): Participant
    {
        abort_unless($r->user()->role === 'participant' && $r->user()->is_active, 403, 'Gunakan akun peserta SH3 yang aktif.');

        return $r->user()->participants()->firstOrFail();
    }

    private function payload(SponsorApplication $a): array
    {
        return ['id' => $a->id, 'sponsor_name' => $a->sponsor_name, 'kind' => $a->kind, 'proposed_value' => $a->proposed_value,
            'status' => $a->contribution?->voided_at ? 'voided' : $a->status, 'verified_value' => $a->verified_value, 'tier' => $a->tier,
            'sponsor_review_note' => $a->sponsor_review_note,
            'review_note' => $a->contribution?->voided_at ? $a->contribution->void_reason : $a->review_note,
            'points' => $a->contribution?->voided_at ? 0 : ($a->contribution?->member_points ?? 0), 'created_at' => $a->created_at];
    }

    public function index(int $id, Request $r)
    {
        $p = $this->member($r);
        $rows = SponsorApplication::with('contribution')->where('participant_id', $p->id)->where('event_id', $id)->latest()->paginate(10);

        return response()->json($rows->through(fn ($a) => $this->payload($a)));
    }

    public function store(int $id, Request $r, MajorEventService $events)
    {
        $p = $this->member($r);
        $event = $events->findPublic($id);
        $data = $r->validate(['request_key' => 'required|uuid', 'sponsor_name' => 'required|string|max:255',
            'contact_phone' => 'required|string|max:20', 'kind' => 'required|in:money,goods',
            'proposed_value' => 'nullable|required_if:kind,money|integer|min:1|max:1000000000',
            'description' => 'required|string|max:2000', 'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120']);
        $paths = [];
        try {
            $a = DB::transaction(function () use ($p, $event, $r, $data, &$paths) {
                Participant::lockForUpdate()->findOrFail($p->id);
                $existing = SponsorApplication::where('participant_id', $p->id)->where('request_key', $data['request_key'])->first();
                if ($existing) {
                    abort_unless($existing->event_id === $event->id, 409);

                    return $existing;
                }
                if (! in_array($event->status, ['publish', 'ongoing'], true) || $event->end_date->isPast()) {
                    throw ValidationException::withMessages(['event' => 'Pengajuan sponsor ditutup karena acara sudah selesai.']);
                }
                if (SponsorApplication::where('participant_id', $p->id)->where('event_id', $event->id)->whereIn('status', ['pending','pending_finance'])->exists()) {
                    throw ValidationException::withMessages(['application' => 'Masih ada pengajuan yang menunggu verifikasi untuk acara ini.']);
                }
                $fields = collect($data)->except(['logo', 'proof'])->all();
                foreach (['logo' => 'public', 'proof' => 'local'] as $field => $disk) {
                    if ($r->hasFile($field)) {
                        $path = $r->file($field)->store('sponsor-applications', $disk);
                        if (! $path) {
                            throw new \RuntimeException('Upload gagal. Silakan coba kembali.');
                        }
                        $paths[] = [$disk, $path];
                        $fields[$field] = $path;
                    }
                }

                return SponsorApplication::create($fields + ['event_id' => $event->id, 'participant_id' => $p->id, 'status' => 'pending']);
            });
        } catch (\Throwable $e) {
            foreach ($paths as [$disk,$path]) {
                Storage::disk($disk)->delete($path);
            } throw $e;
        }

        return response()->json(['data' => $this->payload($a), 'message' => 'Pengajuan diterima untuk tinjauan Admin Sponsor, kemudian verifikasi Bendahara. Poin diberikan setelah kedua tahap selesai.'], 201);
    }
}
