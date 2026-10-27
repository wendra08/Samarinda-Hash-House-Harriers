@php
    $majorIds = $categories->where('name', 'Major Events')->pluck('id')->map(fn ($id) => (string) $id)->values()->all();
    $runCategories = old('run_categories', isset($event) ? ($event->run_categories ?? []) : []);
@endphp
<section class="mt-8 border-t pt-6" x-data="{ rows: {{ Illuminate\Support\Js::from(array_values($runCategories)) }}, majorIds: {{ Illuminate\Support\Js::from($majorIds) }}, categoryId: '', latitude: {{ Illuminate\Support\Js::from((string) old('latitude', $event->latitude ?? '')) }}, longitude: {{ Illuminate\Support\Js::from((string) old('longitude', $event->longitude ?? '')) }} }"
    x-init="categoryId = document.getElementById('category_id').value"
    @change.window="if ($event.target.id === 'category_id') categoryId = $event.target.value"
    x-show="majorIds.includes(categoryId)">
    <h2 class="text-xl font-semibold">Konten Halaman Major Event</h2>
    <p class="text-sm text-gray-500 my-3">Dikelola Organizer / Admin Full Access. Sponsor dihubungkan ke event melalui menu Sponsor oleh Admin Sponsor.</p>
    <div class="grid md:grid-cols-2 gap-5">
        <div class="form-group">
            <label class="form-label" for="event_logo">Logo acara (kanan halaman utama)</label>
            <input class="form-input" type="file" id="event_logo" name="event_logo" accept="image/png,image/jpeg,image/webp">
            <p class="text-sm text-gray-500">PNG transparan disarankan. Maksimal 5 MB. Terpisah dari banner event.</p>
            @if(!empty(($event ?? null)?->event_logo))
                <img src="{{ Storage::disk('public')->url($event->event_logo) }}" alt="Logo acara" class="h-32 object-contain my-2">
                <label><input type="checkbox" name="remove_event_logo" value="1"> Hapus logo acara</label>
            @endif
            @error('event_logo')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="rundown_pdf">Rundown acara (PDF)</label>
            <input class="form-input" type="file" id="rundown_pdf" name="rundown_pdf" accept="application/pdf">
            <p class="text-sm text-gray-500">Maksimal 10 MB. Peserta dapat membaca dan mengunduh PDF di halaman acara. Upload baru untuk mengganti rundown.</p>
            @if(!empty(($event ?? null)?->rundown_pdf))
                <a class="underline" href="{{ Storage::disk('public')->url($event->rundown_pdf) }}" target="_blank" rel="noopener">Lihat PDF saat ini</a>
                <label class="block"><input type="checkbox" name="remove_rundown_pdf" value="1"> Hapus PDF</label>
            @endif
            @error('rundown_pdf')<p class="form-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <h3 class="text-lg font-semibold mt-6">Kategori Lari</h3>
    <p class="text-sm text-gray-500 my-3">Contoh: Short, Medium, SuperLong. Ini pilihan peserta pada satu acara, berbeda dari kategori event “Major Events”. Harga mengikuti harga tiket event.</p>
    <input type="hidden" name="run_categories_present" value="1">
    <template x-for="(row, index) in rows" :key="row.id">
        <div class="border rounded p-4 my-3 grid md:grid-cols-2 gap-3">
            <input type="hidden" :name="`run_categories[${index}][id]`" :value="row.id">
            <label class="form-label">Nama kategori<input class="form-input" :name="`run_categories[${index}][name]`" x-model="row.name" maxlength="255" :required="majorIds.includes(categoryId)"></label>
            <label class="form-label">Subjudul<input class="form-input" :name="`run_categories[${index}][subtitle]`" x-model="row.subtitle" maxlength="255" placeholder="Ramah pemula & keluarga"></label>
            <label class="form-label md:col-span-2">Poin penjelasan (satu per baris)<textarea class="form-textarea" :name="`run_categories[${index}][description]`" x-model="row.description" rows="3" maxlength="3000"></textarea></label>
            <button type="button" class="btn btn-secondary" @click="rows.splice(index, 1)">Hapus kategori ini</button>
        </div>
    </template>
    <button type="button" class="btn btn-secondary" @click="rows.push({id: 'run-' + Date.now() + '-' + Math.random().toString(36).slice(2,7), name: '', subtitle: '', description: ''})">+ Tambah Kategori Lari</button>
    @foreach($errors->get('run_categories.*') as $messages)
        @foreach($messages as $message)<p class="form-error">{{ $message }}</p>@endforeach
    @endforeach

    <div class="form-group mt-6">
        <label class="form-label" for="participant_notes">Catatan Peserta & Panitia</label>
        <textarea class="form-textarea" id="participant_notes" name="participant_notes" rows="5" maxlength="10000" placeholder="Perlengkapan wajib, waktu hadir, pengambilan race kit, dan arahan panitia">{{ old('participant_notes', $event->participant_notes ?? '') }}</textarea>
    </div>
    <h3 class="text-lg font-semibold mt-6">Rute & Titik Lokasi</h3>
    <div class="grid md:grid-cols-2 gap-5 mt-3">
        <label class="form-label md:col-span-2">Judul rute<input class="form-input" name="route_title" value="{{ old('route_title', $event->route_title ?? '') }}" maxlength="255" placeholder="Menyusuri Hutan Batu Cermin"></label>
        <label class="form-label md:col-span-2">Deskripsi rute<textarea class="form-textarea" name="route_description" rows="4" maxlength="10000">{{ old('route_description', $event->route_description ?? '') }}</textarea></label>
        <div class="form-group md:col-span-2">
            <label class="form-label" for="route_map_url">Link Google Maps (opsional jika titik lokasi sudah diisi)</label>
            <input class="form-input" type="url" id="route_map_url" name="route_map_url" value="{{ old('route_map_url', $event->route_map_url ?? '') }}" placeholder="https://maps.app.goo.gl/...">
            <p class="text-sm text-gray-500">Boleh diisi link Bagikan atau URL embed Google Maps. Cara paling mudah: salin titik lokasi ke kolom di bawah; link dan pratinjau dibuat otomatis. Link pendek saja belum menentukan titik pratinjau.</p>
            @error('route_map_url')<p class="form-error">{{ $message }}</p>@enderror
            <a href="https://www.google.com/maps" class="underline" target="_blank" rel="noopener">Pilih titik di Google Maps ↗</a>
        </div>
        <div class="form-group md:col-span-2">
            <label class="form-label" for="map_coordinates">Titik lokasi — tempel hasil salinan Google Maps</label>
            <input class="form-input" id="map_coordinates" placeholder="Contoh: -0.4903, 117.1503"
                x-init="$el.value = latitude !== '' && longitude !== '' ? latitude + ', ' + longitude : ''"
                @input="const parts = $event.target.value.trim().split(',').map(p => p.trim()); const empty = $event.target.value.trim() === ''; const valid = parts.length === 2 && parts.every(p => /^-?\d+(\.\d+)?$/.test(p)) && Math.abs(Number(parts[0])) <= 90 && Math.abs(Number(parts[1])) <= 180; $event.target.setCustomValidity(empty || valid ? '' : 'Tempel dua angka dipisahkan koma, contoh: -0.4903, 117.1503'); latitude = valid ? parts[0] : ''; longitude = valid ? parts[1] : ''; if (valid) document.getElementById('route_map_url').value = 'https://www.google.com/maps?q=' + encodeURIComponent(latitude + ',' + longitude)">
            <p class="text-sm text-gray-500 mt-2">1. Buka Google Maps. 2. Klik kanan titik acara. 3. Klik angka koordinat paling atas untuk menyalin. 4. Tempel di sini. Tidak perlu memisahkan dua angkanya.</p>
            <input type="hidden" name="latitude" :value="latitude">
            <input type="hidden" name="longitude" :value="longitude">
            @error('latitude')<p class="form-error">{{ $message }}</p>@enderror
            @error('longitude')<p class="form-error">{{ $message }}</p>@enderror
        </div>
        <div class="md:col-span-2" x-show="latitude !== '' && longitude !== ''"><iframe title="Pratinjau titik lokasi" class="w-full h-64 border" loading="lazy" :src="latitude !== '' && longitude !== '' ? 'https://www.google.com/maps?q=' + encodeURIComponent(latitude + ',' + longitude) + '&output=embed' : 'about:blank'"></iframe></div>
        <label class="form-label">Elevasi gain (meter)<input class="form-input" type="number" min="0" name="route_elevation" value="{{ old('route_elevation', $event->route_elevation ?? '') }}"></label>
        <label class="form-label">Jumlah water station<input class="form-input" type="number" min="0" name="route_water_stations" value="{{ old('route_water_stations', $event->route_water_stations ?? '') }}"></label>
        <label class="form-label">Jenis permukaan<input class="form-input" name="route_surface" value="{{ old('route_surface', $event->route_surface ?? '') }}" maxlength="255" placeholder="Tanah, lumpur, sungai, dan aspal"></label>
        <label class="form-label">Informasi GPX<input class="form-input" name="route_gpx_note" value="{{ old('route_gpx_note', $event->route_gpx_note ?? '') }}" maxlength="255" placeholder="Tersedia H-3 melalui panitia"></label>
    </div>
</section>
