@php
    $majorIds = $categories->where('name', 'Major Events')->pluck('id')->map(fn ($id) => (string) $id)->values()->all();
    $runCategories = old('run_categories', isset($event) ? ($event->run_categories ?? []) : []);
    $savedBank = old('payment_bank_name', ($event ?? null)?->payment_bank_name ?? 'Bank BRI');
    $selectedAccountKey = str_contains(strtolower((string) $savedBank), 'mandiri') ? 'mandiri' : 'bri';
@endphp
<section class="mt-8 border-t pt-6" x-data="{
        rows: {{ Illuminate\Support\Js::from(array_values($runCategories)) }},
        majorIds: {{ Illuminate\Support\Js::from($majorIds) }},
        categoryId: '',
        accountKey: {{ Illuminate\Support\Js::from($selectedAccountKey) }},
        accounts: {
            bri: { bank: 'Bank BRI', number: '206901666666565', holder: 'Samarinda Hidup Hutan Hijau' },
            mandiri: { bank: 'Bank Mandiri', number: '14800 8784 6666', holder: 'Perkumpulan Samarinda Hidup Hutan Hijau' }
        }
    }"
    x-init="categoryId = document.getElementById('category_id').value"
    @change.window="if ($event.target.id === 'category_id') categoryId = $event.target.value"
    x-show="majorIds.includes(categoryId)">
    <h2 class="text-xl font-semibold">Konten Halaman Major Event</h2>
    <p class="text-sm text-gray-500 my-3">Dikelola Organizer / Admin Full Access. Sponsor dihubungkan ke event melalui menu Sponsor oleh Admin Sponsor.</p>

    {{-- Rekening Pembayaran Khusus Major Event (2 Rekening Resmi SH3) --}}
    <div class="mb-6 rounded-xl border border-amber-200/80 bg-amber-50/40 p-5">
        <h3 class="text-base font-semibold text-slate-900">Rekening Pembayaran Major Event</h3>
        <p class="text-xs text-slate-600 mt-1 mb-4">Pilih salah satu dari 2 rekening resmi SH3 untuk tujuan transfer peserta Major Event ini (default: <strong>Bank BRI</strong> khusus Major Event).</p>

        <div class="grid md:grid-cols-2 gap-3">
            <label class="cursor-pointer rounded-xl border p-4 transition flex items-start gap-3"
                   :class="accountKey === 'bri' ? 'border-amber-600 bg-amber-50 ring-1 ring-amber-600' : 'border-slate-200 bg-white hover:border-amber-300'">
                <input type="radio" name="payment_account_preset" value="bri" x-model="accountKey" class="mt-1 text-amber-600 focus:ring-amber-600">
                <div>
                    <div class="font-bold text-slate-900">Bank BRI <span class="ml-1 inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Khusus Major Event</span></div>
                    <div class="text-sm font-mono font-semibold text-slate-800 mt-0.5">206901666666565</div>
                    <div class="text-xs text-slate-600 mt-0.5">a.n. Samarinda Hidup Hutan Hijau</div>
                </div>
            </label>

            <label class="cursor-pointer rounded-xl border p-4 transition flex items-start gap-3"
                   :class="accountKey === 'mandiri' ? 'border-amber-600 bg-amber-50 ring-1 ring-amber-600' : 'border-slate-200 bg-white hover:border-amber-300'">
                <input type="radio" name="payment_account_preset" value="mandiri" x-model="accountKey" class="mt-1 text-amber-600 focus:ring-amber-600">
                <div>
                    <div class="font-bold text-slate-900">Bank Mandiri <span class="ml-1 inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">Rekening Reguler SH3</span></div>
                    <div class="text-sm font-mono font-semibold text-slate-800 mt-0.5">14800 8784 6666</div>
                    <div class="text-xs text-slate-600 mt-0.5">a.n. Perkumpulan Samarinda Hidup Hutan Hijau</div>
                </div>
            </label>
        </div>

        <input type="hidden" name="payment_bank_name" :value="accounts[accountKey].bank">
        <input type="hidden" name="payment_account_number" :value="accounts[accountKey].number">
        <input type="hidden" name="payment_account_holder" :value="accounts[accountKey].holder">
    </div>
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
    <h3 class="text-lg font-semibold mt-6">Rute & Informasi Jalur</h3>
    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Titik koordinat lokasi &amp; Link Google Maps diatur pada bagian <strong>Titik Lokasi &amp; Google Maps</strong> di atas.</p>
    <div class="grid md:grid-cols-2 gap-5 mt-3">
        <label class="form-label md:col-span-2">Judul rute<input class="form-input" name="route_title" value="{{ old('route_title', $event->route_title ?? '') }}" maxlength="255" placeholder="Menyusuri Hutan Batu Cermin"></label>
        <label class="form-label md:col-span-2">Deskripsi rute<textarea class="form-textarea" name="route_description" rows="4" maxlength="10000">{{ old('route_description', $event->route_description ?? '') }}</textarea></label>
        <label class="form-label">Elevasi gain (meter)<input class="form-input" type="number" min="0" name="route_elevation" value="{{ old('route_elevation', $event->route_elevation ?? '') }}"></label>
        <label class="form-label">Jumlah water station<input class="form-input" type="number" min="0" name="route_water_stations" value="{{ old('route_water_stations', $event->route_water_stations ?? '') }}"></label>
        <label class="form-label">Jenis permukaan<input class="form-input" name="route_surface" value="{{ old('route_surface', $event->route_surface ?? '') }}" maxlength="255" placeholder="Tanah, lumpur, sungai, dan aspal"></label>
        <label class="form-label">Informasi GPX<input class="form-input" name="route_gpx_note" value="{{ old('route_gpx_note', $event->route_gpx_note ?? '') }}" maxlength="255" placeholder="Tersedia H-3 melalui panitia"></label>
    </div>
</section>
