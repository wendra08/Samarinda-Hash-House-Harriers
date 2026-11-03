<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Sponsor;
use App\Models\SponsorApplication;
use App\Services\SponsorApplicationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SponsorApplicationController extends Controller
{
    public function index(Request $r)
    {
        $filters = $r->validate(['status' => 'nullable|in:pending,pending_finance,approved,rejected', 'event_id' => 'nullable|integer|exists:events,id']);
        $status = $filters['status'] ?? (auth()->user()->role === 'bendahara' ? 'pending_finance' : 'pending');
        $query = SponsorApplication::with(['participant', 'event', 'contribution'])->where('status', $status);
        if (! empty($filters['event_id'])) {
            $query->where('event_id', $filters['event_id']);
        }

        return view('sponsor-applications.index', ['applications' => \App\Support\AdminSearch::apply($query)->latest()->paginate(15)->withQueryString(),
            'status' => $status, 'events' => Event::whereHas('category', fn ($q) => $q->where('name', 'Major Events'))->orderByDesc('start_date')->get(['id', 'title'])]);
    }

    public function show(int $id)
    {
        return view('sponsor-applications.show', ['application' => SponsorApplication::with(['participant', 'event', 'contribution', 'sponsor'])->findOrFail($id),
            'sponsors' => Sponsor::where('is_active', true)->orderBy('name')->get(['id', 'name'])]);
    }

    public function proof(int $id)
    {
        $a = SponsorApplication::findOrFail($id);
        abort_unless($a->proof && Storage::disk('local')->exists($a->proof), 404);

        return Storage::disk('local')->response($a->proof, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function review(int $id, Request $r, SponsorApplicationService $service)
    {
        abort_unless(in_array(auth()->user()->role,['sponsor','admin_full_access'],true),403);
        $data=$r->validate(['tier'=>'required|in:platinum,gold,silver,partner',
            'sponsor_id'=>'nullable|integer|exists:sponsors,id','review_note'=>'nullable|string|max:2000']);
        $service->review($id,$data,auth()->id());
        return back()->with('success','Tahap Admin Sponsor selesai. Pengajuan diteruskan ke Bendahara; sponsor belum tampil dan poin belum diberikan.');
    }

    public function approve(int $id, Request $r, SponsorApplicationService $service)
    {
        abort_unless(in_array(auth()->user()->role,['bendahara','admin_full_access'],true),403);
        $data = $r->validate(['verified_value' => 'required|integer|min:1|max:1000000000',
            'received' => 'required|accepted', 'review_note' => 'nullable|string|max:2000']);
        $service->approve($id, $data, auth()->id());

        return back()->with('success', 'Kontribusi disetujui. Sponsor ditampilkan pada event dan poin masuk ke member.');
    }

    public function reject(int $id, Request $r, SponsorApplicationService $service)
    {
        $data = $r->validate(['review_note' => 'required|string|max:2000']);
        $service->reject($id, $data['review_note'], auth()->id());

        return back()->with('success','Pengajuan ditolak. Alasan dapat dilihat oleh member.');
    }
}
