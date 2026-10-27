<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Sponsor;

class SponsorEventService
{
    public function eventOptions(): array
    {
        return Event::with('category')->orderByDesc('start_date')->get()->map(fn ($event) => [
            'id' => $event->id, 'title' => $event->title,
            'type' => $event->category?->name === 'Major Events' ? 'major' : 'regular',
        ])->all();
    }

    public function sync(Sponsor $sponsor, array $assignments): void
    {
        $links = [];
        foreach ($assignments as $assignment) {
            $links[$assignment['event_id']] = ['package' => $assignment['tier'], 'status' => $assignment['status']];
        }
        $sponsor->events()->sync($links);
    }
}
