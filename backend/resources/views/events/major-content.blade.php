@php
    $majorIds = $categories->where('name', 'Major Events')->pluck('id')->map(fn ($id) => (string) $id)->values()->all();
    $runCategories = old('run_categories', isset($event) ? ($event->run_categories ?? []) : []);
    $bankPresets = ['Bank Mandiri', 'Bank BCA', 'Bank BRI', 'Bank BNI', 'Bank BSI', 'Bankaltimtara', 'Bank CIMB Niaga', 'Bank Danamon', 'Bank Permata'];
    $savedBank = old('payment_bank_name', ($event ?? null)?->payment_bank_name ?? '');
    $isCustomBank = $savedBank !== '' && $savedBank !== 'other' && ! in_array($savedBank, $bankPresets, true);
    $selectedBankOption = $isCustomBank ? 'other' : $savedBank;
    $customBankValue = old('payment_bank_custom', $isCustomBank ? $savedBank : '');
@endphp
<section class="mt-8 border-t pt-6" x-data="{ rows: {{ Illuminate\Support\Js::from(array_values($runCategories)) }}, majorIds: {{ Illuminate\Support\Js::from($majorIds) }}, categoryId: '', selectedBank: {{ Illuminate\Support\Js::from($selectedBankOption) }} }"
    x-init="categoryId = document.getElementById('category_id').value"
    @change.window="if ($event.target.id === 'category_id') categoryId = $event.target.value"
    x-show="majorIds.includes(categoryId)">
    <h2 class="text-xl font-semibold">Konten Halaman Major Event</h2>
    <p class="text-sm text-gray-500 my-3">Dikelola Organizer / Admin Full Access. Sponsor dihubungkan ke event melalui menu Sponsor oleh Admin Sponsor.</p>

    {{-- Rekening Pembayaran Khusus Major Event --}}
    <div class="mb-6 rounded-xl border border-amber-200/80 bg-amber-50/40 p-5">
        <h3 class="text-base font-semibold text-slate-900">Rekening Pembayaran Major Event</h3>
        <p class="text-xs text-slate-600 mt-1 mb-4">Pilih bank dan masukkan nomor rekening tujuan transfer peserta untuk Major Event ini. Informasi ini akan tampil langsung pada halaman Major Event &amp; formulir pendaftaran.</p>
        <div class="grid md:grid-cols-2 gap-4">
            <div class="form-group">
                <label class="form-label" for="payment_bank_name">Pilih Bank / Rekening</label>
                <select id="payment_bank_name" name="payment_bank_name" x-model="selectedBank" class="form-select @error('payment_bank_name') error @enderror">
                    <option value="">-- Gunakan Rekening Default SH3 (Bank Mandiri) --</option>
                    @foreach($bankPresets as $bank)
                        <option value="{{ $bank }}" @selected($selectedBankOption === $bank)>{{ $bank }}</option>
                    @endforeach
                    <option value="other" @selected($selectedBankOption === 'other')>Bank Lainnya (Ketik Sendiri)...</option>
                </select>
                @error('payment_bank_name')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="form-group" x-show="selectedBank === 'other'" x-cloak>
                <label class="form-label" for="payment_bank_custom">Nama Bank Lainnya</label>
                <input type="text" id="payment_bank_custom" name="payment_bank_custom" value="{{ $customBankValue }}" maxlength="100" placeholder="cth: Bank Mega / SeaBank" class="form-input @error('payment_bank_custom') error @enderror">
                @error('payment_bank_custom')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="payment_account_number">Nomor Rekening</label>
                <input type="text" id="payment_account_number" name="payment_account_number" value="{{ old('payment_account_number', ($event ?? null)?->payment_account_number ?? '') }}" maxlength="60" placeholder="cth: 14800 8784 6666" class="form-input @error('payment_account_number') error @enderror">
                @error('payment_account_number')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="payment_account_holder">Atas Nama Rekening (opsional)</label>
                <input type="text" id="payment_account_holder" name="payment_account_holder" value="{{ old('payment_account_holder', ($event ?? null)?->payment_account_holder ?? '') }}" maxlength="150" placeholder="Default: Perkumpulan Samarinda Hidup Hutan Hijau" class="form-input @error('payment_account_holder') error @enderror">
                @error('payment_account_holder')<p class="form-error">{{ $message }}</p>@enderror
            </div>
        </div>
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
