<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventParticipant;
use Illuminate\Http\Request;

class MajorRegistrationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['event_id' => ['nullable', 'integer'], 'kind' => ['nullable', 'in:member,guest'], 'status' => ['nullable', 'in:pending,confirmed,rejected,refunded']]);
        $events = Event::whereHas('category', fn ($q) => $q->where('name', 'Major Events'))->orderByDesc('start_date')->get(['id', 'title']);
        $query = EventParticipant::with(['participant', 'event', 'payment'])->whereIn('event_id', $events->pluck('id'));
        if (!empty($filters['event_id'])) $query->where('event_id', $filters['event_id']);
        if (!empty($filters['status'])) $query->where('payment_status', $filters['status']);
        if (!empty($filters['kind'])) $query->whereHas('participant', fn ($q) => $filters['kind'] === 'member' ? $q->whereNotNull('user_id') : $q->whereNull('user_id'));
        $registrations = \App\Support\AdminSearch::apply($query)->latest('id')->paginate(25)->withQueryString();
        return view('participants.major-registrations', compact('registrations', 'events', 'filters'));
    }
}
