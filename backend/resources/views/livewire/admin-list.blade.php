<div x-data="{
    listUrl: @js($url),
    follow(event) {
        if (!this.$wire) return;
        const link = event.target.closest('a[href]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target) return;
        const target = new URL(link.href, location.href);
        const base = new URL(this.listUrl, location.href);
        if (target.origin !== base.origin || target.pathname !== base.pathname || target.hash) return;
        event.preventDefault();
        this.$wire.navigate(Object.fromEntries(target.searchParams));
    },
    filter(event) {
        if (!this.$wire) return;
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'get') return;
        event.preventDefault();
        const query = Object.fromEntries(new FormData(form));
        query.search = this.$wire.search;
        this.$wire.navigate(query);
    }
}" x-on:click="follow($event)" x-on:submit="filter($event)">
    @if(!in_array($module, ['membership-plans', 'rewards', 'sponsor-contributions'], true))
    <div class="card mb-5 p-4" role="search" aria-label="Pencarian daftar">
        <label for="admin-list-search-{{ $module }}" class="mb-2 block text-sm font-semibold">Cari di daftar ini</label>
        <div class="flex flex-wrap items-center gap-3">
            <input id="admin-list-search-{{ $module }}" type="search" maxlength="100"
                wire:model.live.debounce.350ms="search" class="form-input min-w-0 flex-1"
                placeholder="Ketik nama, Hash ID, atau informasi terkait..." autocomplete="off"
                aria-controls="admin-list-results-{{ $module }}">
            <button type="button" wire:click="clearSearch" class="btn btn-secondary btn-sm">Reset pencarian</button>
        </div>
        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Hasil diperbarui otomatis sesuai pencarian dan filter yang dipilih.</p>
        <p wire:loading.delay role="status" class="mt-2 text-sm text-blue-600 dark:text-blue-400">Memuat hasil...</p>
    </div>
    @endif
    <div id="admin-list-results-{{ $module }}" wire:loading.class="opacity-50" aria-live="polite">
        {!! $html !!}
    </div>
</div>
