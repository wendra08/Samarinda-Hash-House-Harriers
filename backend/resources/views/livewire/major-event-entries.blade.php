<div>
    <header class="entry-intro">
        <div class="entry-wrap">
            <p class="entry-eyebrow">Entry List</p>
            <h1>Peserta terdaftar sejauh ini.</h1>
            <p class="entry-description">Status pembayaran diperbarui oleh panitia setelah bukti transfer diverifikasi. Pendaftaran yang masih diperiksa berstatus Menunggu verifikasi. Hubungi panitia jika memerlukan bantuan.</p>
            <div class="entry-stats">
                <div><strong>{{ $total }}</strong><span>Total Peserta</span></div>
                @foreach($categories as $categoryItem)<div><strong>{{ $categoryItem['total'] }}</strong><span>{{ $categoryItem['name'] }}</span></div>@endforeach
                <div><strong>{{ $paid }}</strong><span>Lunas</span></div>
            </div>
        </div>
    </header>
    <section class="entry-wrap entry-results">
        <div class="entry-toolbar">
            <div class="entry-filters" role="group" aria-label="Filter kategori lari">
                <button type="button" wire:click="$set('category', '')" class="entry-pill {{ $category === '' ? 'selected' : '' }}" aria-pressed="{{ $category === '' ? 'true' : 'false' }}">Semua Kategori</button>
                @foreach($categories as $categoryItem)
                    <button type="button" wire:key="category-{{ $categoryItem['id'] }}" wire:click="$set('category', @js($categoryItem['id']))" class="entry-pill {{ $category === $categoryItem['id'] ? 'selected' : '' }}" aria-pressed="{{ $category === $categoryItem['id'] ? 'true' : 'false' }}">{{ $categoryItem['name'] }}</button>
                @endforeach
            </div>
            <label class="entry-search"><span aria-hidden="true">&#128269;</span><input type="search" wire:model.live.debounce.350ms="search" maxlength="100" placeholder="Cari nama, nomor hash, komunitas, kota" aria-label="Cari peserta"></label>
        </div>
        <p class="entry-loading" wire:loading role="status">Memperbarui daftar peserta...</p>
        <div class="entry-table-scroll" wire:loading.class="entry-updating">
            <table><thead><tr><th>No Urut</th><th>No. Hash</th><th>Nama</th><th>Kategori</th><th>Size Jersey</th><th>Komunitas Hash</th><th>Kota</th><th>Status</th></tr></thead><tbody>
            @forelse($entries as $entry)
                <tr wire:key="entry-{{ $entry->id }}"><td>{{ $entry->entry_number }}</td><td>{{ $entry->hash_number }}</td><td>{{ $entry->name }}</td><td>{{ $entry->run_category_name ?? '—' }}</td><td>{{ $entry->jersey_size ?? '—' }}</td><td>{{ $entry->community ?? '—' }}</td><td>{{ $entry->participant_city ?? '—' }}</td><td><span class="entry-status {{ $entry->payment_status === 'confirmed' ? 'paid' : 'pending' }}">{{ $entry->payment_status === 'confirmed' ? ($entry->amount > 0 ? 'Lunas' : 'Gratis') : 'Menunggu verifikasi' }}</span></td></tr>
            @empty <tr><td colspan="8" class="entry-empty">{{ $search !== '' || $category !== '' ? 'Tidak ada peserta yang cocok dengan pencarian ini.' : 'Belum ada peserta terdaftar.' }}</td></tr> @endforelse
            </tbody></table>
        </div>
        <nav class="entry-pagination" aria-label="Halaman peserta">
            <span>{{ $entries->total() }} peserta{{ $search !== '' || $category !== '' ? ' sesuai filter' : '' }}</span>
            @if($entries->hasPages())
                <button wire:click="previousPage" wire:loading.attr="disabled" @disabled($entries->onFirstPage())>Sebelumnya</button>
                <span>Halaman {{ $entries->currentPage() }} dari {{ $entries->lastPage() }}</span>
                <button wire:click="nextPage" wire:loading.attr="disabled" @disabled(!$entries->hasMorePages())>Berikutnya</button>
            @endif
        </nav>
    </section>
</div>
