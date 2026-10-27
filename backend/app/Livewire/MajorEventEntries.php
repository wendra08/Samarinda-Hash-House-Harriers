<?php

namespace App\Livewire;

use App\Services\MajorEventService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class MajorEventEntries extends Component
{
    use WithPagination;

    #[Locked]
    public int $eventId;
    public string $search = '';
    public string $category = '';

    public function mount(int $eventId): void
    {
        app(MajorEventService::class)->findPublic($eventId);
        $this->eventId = $eventId;
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedCategory(): void { $this->resetPage(); }

    private function registrations()
    {
        return DB::table('event_participants as ep')->where('ep.event_id', $this->eventId)
            ->whereIn('ep.payment_status', ['pending', 'confirmed']);
    }

    public function render()
    {
        $event = app(MajorEventService::class)->findPublic($this->eventId);
        $base = $this->registrations();
        $total = (clone $base)->count();
        $paid = (clone $base)->where('ep.payment_status', 'confirmed')->where('ep.amount', '>', 0)->count();
        $counts = (clone $base)->select('ep.run_category_id', 'ep.run_category_name')->selectRaw('COUNT(*) as total')
            ->groupBy('ep.run_category_id', 'ep.run_category_name')->get();
        $categories = collect($event->run_categories ?? [])->map(fn ($category) => [
            'id' => $category['id'], 'name' => $category['name'],
            'total' => $counts->where('run_category_id', $category['id'])->sum('total'),
        ]);
        foreach ($counts as $count) {
            $key = $count->run_category_id ?? '__uncategorized';
            if (!$categories->contains('id', $key)) $categories->push(['id' => $key, 'name' => $count->run_category_name ?? 'Belum dipilih', 'total' => $counts->where('run_category_id', $count->run_category_id)->sum('total')]);
        }
        $query = $this->registrations()->join('participants as p', 'p.id', '=', 'ep.participant_id')
            ->select('ep.id', 'p.name', 'ep.run_category_name', 'ep.participant_city', 'ep.payment_status', 'ep.amount')
            ->selectRaw("COALESCE(ep.community, CASE WHEN p.user_id IS NOT NULL THEN 'SH3' ELSE NULL END) as community")
            ->selectRaw("COALESCE(ep.hash_number, CASE WHEN p.user_id IS NULL THEN 'Umum' ELSE p.hash_id END) as hash_number")
            ->selectRaw('COALESCE(ep.jersey_size, p.jersey_size) as jersey_size')
            ->selectSub(DB::table('event_participants as numbered')->selectRaw('COUNT(*)')->where('numbered.event_id', $this->eventId)->whereIn('numbered.payment_status', ['pending', 'confirmed'])->whereColumn('numbered.id', '<=', 'ep.id'), 'entry_number');
        if ($this->category === '__uncategorized') $query->whereNull('ep.run_category_id');
        elseif ($this->category !== '') $query->where('ep.run_category_id', mb_substr($this->category, 0, 80));
        $search = trim(mb_substr($this->search, 0, 100));
        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('p.name', 'like', $like)->orWhere('ep.hash_number', 'like', $like)
                ->orWhere('ep.community', 'like', $like)->orWhere('ep.participant_city', 'like', $like)
                ->orWhere(fn ($q) => $q->whereNotNull('p.user_id')->whereNull('ep.hash_number')->where('p.hash_id', 'like', $like)));
        }
        $entries = $query->orderBy('ep.id')->paginate(25);
        return view('livewire.major-event-entries', compact('event', 'total', 'paid', 'categories', 'entries'));
    }
}
