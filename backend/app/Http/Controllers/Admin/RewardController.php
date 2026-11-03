<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Sponsor;
use App\Models\SponsorContribution;
use App\Services\RewardService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RewardController extends Controller
{
    private function searchRanking($ranking, bool $member)
    {
        // Filter an outer query so the original ranking numbers do not change.
        $query = \Illuminate\Support\Facades\DB::query()->fromSub($ranking, 'ranking')->orderBy('rank')->orderBy('id');
        $term = request('search', '');
        if (is_string($term) && trim($term) !== '') {
            $pattern = '%'.addcslashes(mb_substr(trim($term), 0, 100), '\\%_').'%';
            $query->where(function ($q) use ($pattern, $member) {
                $q->where('name', 'like', $pattern);
                if ($member) $q->orWhere('hash_id', 'like', $pattern);
            });
        }
        return $query;
    }

    public function index(RewardService $rewards)
    {
        return view('rewards.index', ['settings' => $rewards->settings(),
            'members' => $this->searchRanking($rewards->memberRanking(), true)->paginate(20, ['*'], 'members_page')->withQueryString(),
            'sponsorRanks' => $this->searchRanking($rewards->sponsorRanking(), false)->paginate(20, ['*'], 'sponsors_page')->withQueryString(),
            'contributions' => \App\Support\AdminSearch::apply(SponsorContribution::with(['sponsor', 'participant', 'event']))->latest()->paginate(20, ['*'], 'contributions_page')->withQueryString(),
            'participants' => Participant::whereHas('user', fn ($q) => $q->where('role', 'participant'))->orderBy('name')->get(['id', 'name', 'hash_id']),
            'sponsors' => Sponsor::orderBy('name')->get(['id', 'name']), 'events' => Event::orderByDesc('start_date')->get(['id', 'title'])]);
    }

    public function settings(Request $request, RewardService $rewards)
    {
        $data = $request->validate(['rupiah_per_point' => 'required|integer|min:1|max:100000000',
            'tiers' => 'required|array|min:1|max:10', 'tiers.*.name' => 'required|string|max:40|distinct',
            'tiers.*.minimum' => 'required|integer|min:0|max:100000000|distinct']);
        $tiers = collect($data['tiers'])->sortBy('minimum')->values()->all();
        if ((int) $tiers[0]['minimum'] !== 0) {
            throw ValidationException::withMessages(['tiers' => 'Tier pertama harus mulai dari 0.']);
        }
        $before = $rewards->settings()->only(['rupiah_per_point', 'tiers']);
        DB::transaction(function () use ($rewards, $data, $tiers, $before) {
            $rewards->settings()->update(['rupiah_per_point' => $data['rupiah_per_point'], 'tiers' => $tiers]);
            app(UserService::class)->logActivity(auth()->user(), 'update_reward_settings', ['before' => $before, 'after' => $data]);
        });

        return back()->with('success', 'Pengaturan disimpan. Nilai poin transaksi lama tidak berubah.');
    }

    public function store(Request $request, RewardService $rewards)
    {
        $data = $request->validate(['sponsor_id' => 'required|integer|exists:sponsors,id',
            'participant_id' => 'nullable|integer|exists:participants,id', 'event_id' => 'nullable|integer|exists:events,id',
            'kind' => 'required|in:money,goods', 'value' => 'required|integer|min:1|max:10000000000',
            'description' => 'required|string|max:1000', 'reference' => 'required|string|max:100|unique:sponsor_contributions,reference']);
        $rewards->contribution($data, auth()->id());

        return back()->with('success', 'Kontribusi terverifikasi dicatat dan poin dikreditkan.');
    }

    public function void(Request $request, int $id, RewardService $rewards)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        $rewards->voidContribution($id, auth()->id(), $data['reason']);

        return back()->with('success','Kontribusi dibatalkan dengan riwayat koreksi poin.');
    }
}
