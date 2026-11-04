<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Sponsor;
use App\Models\SponsorContribution;
use App\Services\RewardService;
use App\Support\AdminSearch;
use Illuminate\Http\Request;

class SponsorContributionController extends Controller
{
    public function index()
    {
        return view('sponsor-contributions.index', [
            'contributions' => AdminSearch::apply(SponsorContribution::with(['sponsor', 'participant', 'event']))
                ->latest()
                ->paginate(20, ['*'], 'contributions_page')
                ->withQueryString(),
            'participants' => Participant::whereHas('user', fn ($q) => $q->where('role', 'participant'))
                ->orderBy('name')
                ->get(['id', 'name', 'hash_id']),
            'sponsors' => Sponsor::orderBy('name')->get(['id', 'name']),
            'events' => Event::orderByDesc('start_date')->get(['id', 'title']),
        ]);
    }

    public function store(Request $request, RewardService $rewards)
    {
        $data = $request->validate([
            'sponsor_id' => 'required|integer|exists:sponsors,id',
            'participant_id' => 'nullable|integer|exists:participants,id',
            'event_id' => 'nullable|integer|exists:events,id',
            'kind' => 'required|in:money,goods',
            'value' => 'required|integer|min:1|max:10000000000',
            'description' => 'required|string|max:1000',
            'reference' => 'nullable|string|max:100|unique:sponsor_contributions,reference',
        ]);

        $contribution = $rewards->contribution($data, auth()->id());

        return back()->with('success', 'Kontribusi sponsor berhasil dicatat dengan No. Bukti ' . $contribution->reference . ' dan poin telah dikreditkan.');
    }

    public function void(Request $request, int $id, RewardService $rewards)
    {
        $data = $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $rewards->voidContribution($id, auth()->id(), $data['reason']);

        return back()->with('success', 'Kontribusi dibatalkan dengan riwayat koreksi poin.');
    }
}

