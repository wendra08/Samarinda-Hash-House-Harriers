@php
    $linked = isset($sponsor) ? $sponsor->events->map(fn ($event) => [
        'event_id' => (string) $event->id,
        'type' => $event->category?->name === 'Major Events' ? 'major' : 'regular',
        'tier' => in_array($event->pivot->package, ['platinum','gold','silver','partner','bronze','media_partner']) ? $event->pivot->package : $sponsor->tier,
        'status' => $event->pivot->status,
    ])->all() : [];
    $assignments = old('event_assignments', $linked);
    foreach ($assignments as &$assignment) {
        $assignment['type'] = collect($eventOptions)->firstWhere('id', (int) ($assignment['event_id'] ?? 0))['type'] ?? 'major';
    }
    unset($assignment);
@endphp
<section class="mt-8 border-t pt-6" x-data="{ rows: {{ Illuminate\Support\Js::from(array_values($assignments)) }}, events: {{ Illuminate\Support\Js::from($eventOptions) }} }">
    <h3 class="text-lg font-semibold">Sponsor untuk Event</h3>
    <input type="hidden" name="show_on_main" value="0">
    <label class="block my-3"><input type="checkbox" name="show_on_main" value="1" @checked(old('show_on_main', $sponsor->show_on_main ?? false))> Tampilkan juga pada halaman sponsor website utama</label>
    <p class="text-sm text-gray-500">Untuk sponsor khusus major event, biarkan pilihan ini tidak dicentang. Logo tetap tampil pada event yang dihubungkan di bawah.</p>
    <p class="text-sm text-gray-500 my-3">Pilih jenis dan nama event, lalu tentukan tier khusus untuk event tersebut. Satu sponsor dapat mendukung beberapa event dengan tier berbeda. Status Tampil akan menayangkan sponsor pada halaman event.</p>
    <input type="hidden" name="event_assignments_present" value="1">
    <template x-for="(row, index) in rows" :key="index">
        <div class="grid md:grid-cols-5 gap-3 border rounded p-4 mb-3">
            <label class="form-label">Jenis event<select class="form-select" x-model="row.type" @change="row.event_id = ''"><option value="major">Major Event</option><option value="regular">Event Biasa</option></select></label>
            <label class="form-label">Nama event<select class="form-select" :name="`event_assignments[${index}][event_id]`" x-model="row.event_id" required><option value="">Pilih event</option><template x-for="event in events.filter(e => e.type === row.type)" :key="event.id"><option :value="String(event.id)" x-text="event.title"></option></template></select></label>
            <label class="form-label">Tier<select class="form-select" :name="`event_assignments[${index}][tier]`" x-model="row.tier"><option value="platinum">Platinum</option><option value="gold">Gold</option><option value="silver">Silver</option><option value="partner">Mitra</option><option value="bronze">Bronze</option><option value="media_partner">Media Partner</option></select></label>
            <label class="form-label">Status<select class="form-select" :name="`event_assignments[${index}][status]`" x-model="row.status"><option value="approved">Tampil</option><option value="pending">Draft</option><option value="rejected">Tidak ditampilkan</option></select></label>
            <button type="button" class="btn btn-secondary self-end" @click="rows.splice(index, 1)">Lepas dari event</button>
        </div>
    </template>
    <button type="button" class="btn btn-secondary" @click="rows.push({ event_id: '', type: 'major', tier: 'gold', status: 'approved' })">+ Hubungkan ke Event</button>
    @foreach($errors->get('event_assignments.*') as $messages)
        @foreach($messages as $message)<p class="form-error">{{ $message }}</p>@endforeach
    @endforeach
</section>
