@extends('layouts.app')

@section('title', 'Pengeluaran SH3')
@section('subtitle', 'Pencatatan biaya operasional, logistik trail, dan pengeluaran komunitas SH3')

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [
        ['label' => 'Keuangan & Sponsor'],
        ['label' => 'Pengeluaran'],
    ]])
@endsection

@section('actions')
    <a href="{{ route('admin.finances.export', ['year' => $year]) }}" class="btn btn-secondary btn-sm flex items-center gap-1.5 border-emerald-600 text-emerald-700 hover:bg-emerald-50">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
        </svg>
        Download Excel Tutup Buku
    </a>
    <a href="{{ route('admin.finances.index') }}" class="btn btn-secondary btn-sm flex items-center gap-1.5">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
        </svg>
        Dashboard Keuangan
    </a>
@endsection

@section('content')
<div class="space-y-6" x-data="{ showForm: false }">

    {{-- Header Banner & Trigger Form --}}
    <div class="card p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h4 class="text-base font-bold text-slate-900">Total Pengeluaran {{ $year === 'all' ? '(Semua Tahun)' : 'Tahun ' . $year }}</h4>
            <p class="text-2xl font-extrabold text-rose-700 mt-1">
                Rp {{ number_format($totalExpensesYear, 0, ',', '.') }}
            </p>
            <p class="text-xs text-slate-500 mt-1">Setiap pengeluaran otomatis memotong saldo siap pakai SH3 di buku kas.</p>
        </div>

        <button @click="showForm = !showForm" class="btn btn-primary flex items-center gap-2 self-start sm:self-auto">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span x-text="showForm ? 'Tutup Formulir' : 'Catat Pengeluaran Baru'">Catat Pengeluaran Baru</span>
        </button>
    </div>

    {{-- Form Pencatatan Pengeluaran --}}
    <div x-show="showForm" x-collapse class="rounded-xl border border-rose-200/80 bg-rose-50/20 p-6 shadow-sm">
        <h4 class="text-sm font-bold uppercase tracking-wider text-slate-800 mb-4 flex items-center gap-2">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-rose-600 text-white text-xs font-bold">+</span>
            Formulir Pengeluaran Kas SH3
        </h4>

        <form method="POST" action="{{ route('admin.expenses.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="category" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Kategori Pengeluaran *</label>
                    <select id="category" name="category" required class="mt-1 block w-full rounded-lg border-slate-300 py-2 px-3 text-sm shadow-sm focus:border-rose-600 focus:ring-rose-600">
                        <option value="">Pilih Kategori...</option>
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="amount" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Jumlah Pengeluaran (Rp) *</label>
                    <input type="number" id="amount" name="amount" value="{{ old('amount') }}" placeholder="Contoh: 150000" min="1000" required class="mt-1 block w-full rounded-lg border-slate-300 py-2 px-3 text-sm shadow-sm focus:border-rose-600 focus:ring-rose-600" />
                    @error('amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="expense_date" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Tanggal Pengeluaran *</label>
                    <input type="date" id="expense_date" name="expense_date" value="{{ old('expense_date', date('Y-m-d')) }}" required class="mt-1 block w-full rounded-lg border-slate-300 py-2 px-3 text-sm shadow-sm focus:border-rose-600 focus:ring-rose-600" />
                    @error('expense_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="event_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Terkait Event (Opsional)</label>
                    <select id="event_id" name="event_id" class="mt-1 block w-full rounded-lg border-slate-300 py-2 px-3 text-sm shadow-sm focus:border-rose-600 focus:ring-rose-600">
                        <option value="">Tidak terkait event tertentu</option>
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}" @selected(old('event_id') == $ev->id)>{{ $ev->title }}</option>
                        @endforeach
                    </select>
                    @error('event_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="receipt_proof" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Bukti Struk / Kwitansi / Nota (JPG, PNG, PDF maks 5MB)</label>
                    <input type="file" id="receipt_proof" name="receipt_proof" accept="image/*,application/pdf" class="mt-1 block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100" />
                    @error('receipt_proof') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Keterangan / Rincian Pengeluaran *</label>
                    <textarea id="description" name="description" rows="3" required placeholder="Jelaskan kebutuhan pengeluaran secara rinci..." class="mt-1 block w-full rounded-lg border-slate-300 py-2 px-3 text-sm shadow-sm focus:border-rose-600 focus:ring-rose-600">{{ old('description') }}</textarea>
                    @error('description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="showForm = false" class="btn btn-secondary btn-sm">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm bg-rose-700 hover:bg-rose-800 border-rose-700 text-white">Simpan Pengeluaran</button>
            </div>
        </form>
    </div>

    {{-- Filter & Daftar Pengeluaran --}}
    <div class="card overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 px-6 py-4 gap-3">
            <div>
                <h4 class="text-base font-bold text-slate-900">Riwayat Pengeluaran</h4>
                <p class="text-xs text-slate-500">Daftar beban biaya dan kwitansi yang tercatat</p>
            </div>

            @php
                $baseExpenseYear = is_numeric($year) ? (int) $year : (int) date('Y');
            @endphp
            <form method="GET" action="{{ route('admin.expenses.index') }}" x-data="{ customMode: false, customYear: {{ $baseExpenseYear }} }" class="flex flex-wrap items-center gap-2">
                {{-- Filter Tahun (Tanpa Batas Tahun) --}}
                <div class="inline-flex items-center gap-1">
                    <a href="{{ route('admin.expenses.index', array_filter(['year' => $baseExpenseYear - 1, 'category' => $category])) }}"
                       title="Tahun {{ $baseExpenseYear - 1 }}"
                       class="inline-flex h-8 w-7 items-center justify-center rounded-lg border border-white/85 bg-white/65 text-slate-600 shadow-2xs transition hover:bg-white hover:text-slate-900">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                    </a>

                    <template x-if="!customMode">
                        <select name="year"
                                @change="if ($event.target.value === '__custom__') { customMode = true; $nextTick(() => $refs.expYearInput?.focus()); } else { $el.form.submit(); }"
                                class="rounded-lg border-slate-300 py-1.5 px-3 text-xs font-semibold text-slate-700 shadow-sm focus:border-rose-600 focus:ring-rose-600">
                            <option value="all" @selected($year === 'all')>Semua Tahun</option>
                            @foreach($availableYears as $y)
                                <option value="{{ $y }}" @selected((string)$year === (string)$y)>Tahun {{ $y }}</option>
                            @endforeach
                            <option value="__custom__">Ketik Tahun Lainnya...</option>
                        </select>
                    </template>

                    <template x-if="customMode">
                        <span class="inline-flex items-center gap-1">
                            <input x-ref="expYearInput"
                                   type="number"
                                   name="year"
                                   min="1970"
                                   max="9999"
                                   x-model="customYear"
                                   required
                                   class="w-20 rounded-lg border border-rose-500 bg-white px-2 py-1 text-xs font-semibold text-slate-800 focus:outline-none" />
                            <button type="submit" class="btn btn-primary btn-xs py-1.5 px-2">Pilih</button>
                            <button type="button" @click="customMode = false" class="btn btn-secondary btn-xs py-1.5 px-1.5">&times;</button>
                        </span>
                    </template>

                    <a href="{{ route('admin.expenses.index', array_filter(['year' => $baseExpenseYear + 1, 'category' => $category])) }}"
                       title="Tahun {{ $baseExpenseYear + 1 }}"
                       class="inline-flex h-8 w-7 items-center justify-center rounded-lg border border-white/85 bg-white/65 text-slate-600 shadow-2xs transition hover:bg-white hover:text-slate-900">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                    </a>
                </div>

                {{-- Filter Kategori --}}
                <select name="category" onchange="this.form.submit()" class="rounded-lg border-slate-300 py-1.5 px-3 text-xs text-slate-700 shadow-sm focus:border-rose-600 focus:ring-rose-600">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                    @endforeach
                </select>

                @if($year !== 'all' || $category !== '')
                    <a href="{{ route('admin.expenses.index', ['year' => 'all']) }}" class="btn btn-secondary btn-sm text-xs py-1.5">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50/75 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5">Tanggal</th>
                        <th class="px-6 py-3.5">Kategori</th>
                        <th class="px-6 py-3.5">Event Terkait</th>
                        <th class="px-6 py-3.5">Keterangan</th>
                        <th class="px-6 py-3.5 text-right">Jumlah</th>
                        <th class="px-6 py-3.5 text-center">Bukti Nota</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($expenses as $exp)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="whitespace-nowrap px-6 py-3.5 text-xs text-slate-500">
                                {{ $exp->expense_date?->format('d M Y') }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-xs">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-800">
                                    {{ $exp->categoryLabel() }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-xs text-slate-600 max-w-[180px] truncate">
                                {{ $exp->event?->title ?? '-' }}
                            </td>
                            <td class="px-6 py-3.5 text-xs text-slate-700 max-w-xs">
                                {{ $exp->description }}
                                <div class="text-[10px] text-slate-400 mt-0.5">Dicatat oleh: {{ $exp->recorder?->name ?? 'Admin' }}</div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-bold text-rose-700">
                                - Rp {{ number_format($exp->amount, 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-center text-xs">
                                @if($exp->receipt_proof)
                                    <a href="{{ \App\Helpers\ImageHelper::getUrl($exp->receipt_proof) }}" target="_blank" class="inline-flex items-center gap-1 font-semibold text-rose-700 hover:underline">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.687 7.687a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                        </svg>
                                        Lihat
                                    </a>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right text-xs">
                                <form method="POST" action="{{ route('admin.expenses.destroy', $exp->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan pengeluaran ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-900 font-semibold">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-sm text-slate-400">
                                Belum ada pengeluaran yang dicatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($expenses->hasPages())
            <div class="border-t border-slate-100 px-6 py-4">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

