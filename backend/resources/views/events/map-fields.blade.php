@php
    $rawLatitude = (string) old('latitude', $event->latitude ?? '');
    $rawLongitude = (string) old('longitude', $event->longitude ?? '');
    $cleanLatitude = $rawLatitude !== '' && str_contains($rawLatitude, '.') ? rtrim(rtrim($rawLatitude, '0'), '.') : $rawLatitude;
    $cleanLongitude = $rawLongitude !== '' && str_contains($rawLongitude, '.') ? rtrim(rtrim($rawLongitude, '0'), '.') : $rawLongitude;
    $initialMapUrl = (string) old('route_map_url', $event->route_map_url ?? '');
@endphp

<fieldset
    class="md:col-span-2 rounded-2xl border border-slate-200/80 bg-slate-50/50 p-5 dark:border-slate-700/80 dark:bg-slate-800/40"
    x-data="{
        latitude: {{ Illuminate\Support\Js::from($cleanLatitude) }},
        longitude: {{ Illuminate\Support\Js::from($cleanLongitude) }},
        mapUrl: {{ Illuminate\Support\Js::from($initialMapUrl) }},
        coordError: '',
        parseCoords(raw) {
            const trimmed = raw.trim();
            if (trimmed === '') {
                return { empty: true, valid: false, lat: '', lng: '' };
            }
            const parts = trimmed.split(',').map(p => p.trim());
            const valid = parts.length === 2
                && parts.every(p => /^-?\d+(\.\d+)?$/.test(p))
                && Math.abs(Number(parts[0])) <= 90
                && Math.abs(Number(parts[1])) <= 180;
            return { empty: false, valid, lat: valid ? parts[0] : '', lng: valid ? parts[1] : '' };
        },
        onCoordInput(event) {
            const res = this.parseCoords(event.target.value);
            if (res.empty) {
                this.latitude = '';
                this.longitude = '';
                this.coordError = '';
                event.target.setCustomValidity('');
                if (this.mapUrl.startsWith('https://www.google.com/maps?q=')) {
                    this.mapUrl = '';
                }
                return;
            }
            if (res.valid) {
                this.latitude = res.lat;
                this.longitude = res.lng;
                this.coordError = '';
                event.target.setCustomValidity('');
                this.mapUrl = 'https://www.google.com/maps?q=' + encodeURIComponent(this.latitude + ',' + this.longitude);
            } else {
                this.latitude = '';
                this.longitude = '';
            }
        },
        onCoordBlur(event) {
            const res = this.parseCoords(event.target.value);
            const msg = res.empty || res.valid ? '' : 'Tempel dua angka dipisahkan koma, contoh: -0.4903, 117.1503';
            this.coordError = msg;
            event.target.setCustomValidity(msg);
        },
        get previewEmbedUrl() {
            if (this.latitude !== '' && this.longitude !== '') {
                return 'https://www.google.com/maps?q=' + encodeURIComponent(this.latitude + ',' + this.longitude) + '&output=embed';
            }
            if (this.mapUrl.startsWith('https://www.google.com/maps/embed') || this.mapUrl.startsWith('https://maps.google.com/maps/embed')) {
                return this.mapUrl;
            }
            return '';
        }
    }"
>
    <legend class="px-2 text-sm font-semibold text-slate-800 dark:text-slate-100">
        Titik Lokasi & Google Maps (Opsional)
    </legend>

    <div class="grid grid-cols-1 gap-5 mt-2">
        <div class="form-group">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="form-label" for="map_coordinates">Titik lokasi — tempel hasil salinan Google Maps</label>
                <a href="https://www.google.com/maps" class="link text-xs font-medium underline" target="_blank" rel="noopener noreferrer">
                    Pilih titik di Google Maps ↗
                </a>
            </div>
            <p id="map_coordinates_hint" class="form-hint mb-1.5">
                1. Buka Google Maps. 2. Klik kanan titik kumpul / lokasi run. 3. Klik angka koordinat paling atas untuk menyalin. 4. Tempel di sini tanpa memisahkan angkanya.
            </p>
            <input
                type="text"
                class="form-input @error('latitude') error @enderror @error('longitude') error @enderror"
                id="map_coordinates"
                placeholder="Contoh: -0.4903, 117.1503"
                autocorrect="off"
                autocapitalize="off"
                spellcheck="false"
                aria-describedby="map_coordinates_hint map_coordinates_error"
                :aria-invalid="coordError ? 'true' : 'false'"
                x-init="$el.value = latitude !== '' && longitude !== '' ? latitude + ', ' + longitude : ''"
                @input="onCoordInput($event)"
                @blur="onCoordBlur($event)"
            >
            <p id="map_coordinates_error" class="form-error" aria-live="polite" x-show="coordError !== ''" x-cloak x-text="coordError"></p>
            <input type="hidden" name="latitude" :value="latitude">
            <input type="hidden" name="longitude" :value="longitude">
            @error('latitude')<p class="form-error" role="alert">{{ $message }}</p>@enderror
            @error('longitude')<p class="form-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="route_map_url">Link Google Maps (opsional jika titik lokasi sudah diisi)</label>
            <p id="route_map_url_hint" class="form-hint mb-1.5">
                Terisi otomatis saat titik koordinat ditempel di atas, atau isi manual dengan link Bagikan (<code class="text-xs">https://maps.app.goo.gl/...</code>) maupun URL embed Google Maps.
            </p>
            <input
                class="form-input @error('route_map_url') error @enderror"
                type="url"
                id="route_map_url"
                name="route_map_url"
                x-model="mapUrl"
                placeholder="https://maps.app.goo.gl/..."
                autocorrect="off"
                autocapitalize="off"
                spellcheck="false"
                aria-describedby="route_map_url_hint"
            >
            @error('route_map_url')<p class="form-error" role="alert">{{ $message }}</p>@enderror
        </div>

        <div x-show="previewEmbedUrl !== ''" x-cloak class="space-y-1.5">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Pratinjau Peta Lokasi</span>
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700">
                <iframe
                    title="Pratinjau titik lokasi"
                    class="h-64 w-full border-0"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    :src="previewEmbedUrl !== '' ? previewEmbedUrl : 'about:blank'"
                ></iframe>
            </div>
        </div>
    </div>
</fieldset>

