@php
    $existingItem = $item ?? null;
    $initialSizeStocks = old('size_stock_rows');
    if (! is_array($initialSizeStocks)) {
        if ($existingItem && $existingItem->hasSizeStocks()) {
            $initialSizeStocks = collect($existingItem->size_stocks)
                ->map(fn ($qty, $size) => ['size' => (string) $size, 'stock' => (int) $qty])
                ->values()
                ->all();
        } elseif ($existingItem && is_array($existingItem->size_options) && count($existingItem->size_options) > 0) {
            $initialSizeStocks = collect($existingItem->size_options)
                ->map(fn ($size) => ['size' => (string) $size, 'stock' => 0])
                ->values()
                ->all();
        } else {
            $initialSizeStocks = [
                ['size' => 'S', 'stock' => 0],
                ['size' => 'M', 'stock' => 0],
                ['size' => 'L', 'stock' => 0],
                ['size' => 'XL', 'stock' => 0],
            ];
        }
    }
    $defaultMode = old('stock_mode', ($existingItem && $existingItem->hasSizeStocks()) ? 'per_size' : ($existingItem ? 'single' : 'per_size'));
@endphp

<div class="md:col-span-2 rounded-xl border border-slate-200/80 bg-white/60 p-5"
     x-data="{
        mode: {{ \Illuminate\Support\Js::from($defaultMode) }},
        rows: {{ \Illuminate\Support\Js::from(array_values($initialSizeStocks)) }},
        presets: ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'],
        addSize(label = '') {
            const upper = String(label).trim().toUpperCase();
            if (upper && this.rows.some(r => String(r.size).trim().toUpperCase() === upper)) return;
            this.rows.push({ size: upper, stock: 0 });
        },
        get totalSizeStock() {
            return this.rows.reduce((sum, r) => sum + Math.max(0, Number(r.stock) || 0), 0);
        }
     }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div>
            <h4 class="text-sm font-bold text-slate-900">Pengaturan Stok &amp; Ukuran</h4>
            <p class="text-xs text-slate-500">Pilih <strong>Stok per Ukuran</strong> untuk baju/jersey agar stok tiap size terkelola otomatis, atau <strong>Stok Tunggal</strong> untuk barang non-ukuran.</p>
        </div>
        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100/70 p-1 text-xs font-semibold">
            <button type="button" @click="mode = 'per_size'" :class="mode === 'per_size' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'" class="rounded-md px-3 py-1.5 transition">Stok per Ukuran</button>
            <button type="button" @click="mode = 'single'" :class="mode === 'single' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'" class="rounded-md px-3 py-1.5 transition">Stok Tunggal</button>
        </div>
        <input type="hidden" name="stock_mode" :value="mode">
    </div>

    {{-- Mode Stok per Ukuran --}}
    <div x-show="mode === 'per_size'" class="space-y-3">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-xs font-medium text-slate-500 mr-1">Tambah cepat size:</span>
            <template x-for="preset in presets" :key="preset">
                <button type="button" @click="addSize(preset)" class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:border-emerald-500 hover:text-emerald-700">
                    + <span x-text="preset"></span>
                </button>
            </template>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <template x-for="(row, index) in rows" :key="index">
                <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white p-2.5">
                    <div class="w-24">
                        <label class="block text-[10px] font-semibold uppercase text-slate-400">Size</label>
                        <input type="text" :name="`size_stock_rows[${index}][size]`" x-model="row.size" placeholder="M" maxlength="30" class="form-input py-1 text-sm font-semibold uppercase" :required="mode === 'per_size'">
                    </div>
                    <div class="flex-1">
                        <label class="block text-[10px] font-semibold uppercase text-slate-400">Stok</label>
                        <input type="number" min="0" :name="`size_stock_rows[${index}][stock]`" x-model.number="row.stock" class="form-input py-1 text-sm font-semibold" :required="mode === 'per_size'">
                    </div>
                    <button type="button" @click="rows.splice(index, 1)" class="mt-4 rounded-md p-1.5 text-rose-500 hover:bg-rose-50" title="Hapus ukuran">&times;</button>
                </div>
            </template>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200/70">
            <button type="button" @click="addSize('')" class="btn btn-secondary btn-sm">+ Tambah Ukuran Lain</button>
            <div class="text-sm font-semibold text-slate-700">
                Total Stok Keseluruhan: <span class="text-emerald-700 font-extrabold" x-text="totalSizeStock + ' pcs'"></span>
            </div>
        </div>
    </div>

    {{-- Mode Stok Tunggal --}}
    <div x-show="mode === 'single'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="form-group">
            <label class="form-label">Stok Total</label>
            <input type="number" name="stock" min="0" value="{{ old('stock', $existingItem?->stock ?? 0) }}" :disabled="mode !== 'single'" class="form-input @error('stock') error @enderror">
            @error('stock') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="form-group">
            <label class="form-label">Opsi Ukuran (Opsional, JSON)</label>
            <input type="text" name="size_options" value="{{ old('size_options', $existingItem && $existingItem->size_options ? json_encode($existingItem->size_options) : '') }}" :disabled="mode !== 'single'" placeholder='Kosongkan untuk One Size' class="form-input @error('size_options') error @enderror">
            @error('size_options') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>
</div>
