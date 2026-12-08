@extends('layouts.app')

@section('title', 'Keuangan Major Event')
@section('subtitle', 'Pembukuan kas, sponsor, dan pengeluaran Major Event yang terpisah dari kas reguler SH3')

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [
        ['label' => 'Keuangan & Sponsor'],
        ['label' => 'Keuangan Major Event'],
    ]])
@endsection

@section('actions')
    <form method="GET" action="{{ route('admin.finances.major-events') }}" class="flex flex-wrap items-center gap-2">
        <select name="event_id" onchange="this.form.submit()" class="rounded-lg border border-white/85 bg-white/75 py-1.5 pl-3 pr-8 text-sm font-semibold text-slate-700 shadow-2xs backdrop-blur-md focus:border-emerald-600 focus:ring-emerald-600">
            <option value="">Semua Major Event</option>
            @foreach($majorEvents as $ev)
                <option value="{{ $ev->id }}" @selected($selectedEventId === $ev->id)>
                    {{ $ev->title }} ({{ optional($ev->start_date)->format('Y') ?? '-' }})
                </option>
            @endforeach
        </select>

        <select name="year" onchange="this.form.submit()" class="rounded-lg border border-white/85 bg-white/75 py-1.5 pl-3 pr-8 text-sm font-semibold text-slate-700 shadow-2xs backdrop-blur-md focus:border-emerald-600 focus:ring-emerald-600">
            <option value="all" @selected($year === 'all')>Semua Tahun</option>
            @foreach($availableYears as $y)
                <option value="{{ $y }}" @selected((string)$y === (string)$year)>Tahun {{ $y }}</option>
            @endforeach
        </select>
    </form>

    <a href="{{ route('admin.finances.major-events.export', array_filter(['event_id' => $selectedEventId, 'year' => $year])) }}"
       class="btn btn-primary btn-sm flex items-center gap-1.5 bg-emerald-700 hover:bg-emerald-800 border-emerald-700 text-white">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
        </svg>
        Export Excel Major Event
    </a>
@endsection

@section('content')
<div class="space-y-6" x-data="{ showExpenseForm: false }">

    {{-- Sub-navigasi Keuangan Major Event --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200/80 pb-3">
        <a href="{{ route('admin.finances.major-events', array_filter(['event_id' => $selectedEventId])) }}"
           class="inline-flex items-center gap-2 rounded-xl bg-amber-600 px-4 py-2 text-sm font-bold text-white shadow-sm">
            Buku Kas &amp; Pengeluaran
        </a>
        <a href="{{ route('admin.finances.major-events.payments', array_filter(['event_id' => $selectedEventId])) }}"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white/80 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-amber-50 hover:text-amber-900 transition">
            Konfirmasi Pembayaran Major Event
            @if(($pendingMajorPaymentsCount ?? 0) > 0)
                <span class="inline-flex items-center justify-center rounded-full bg-amber-500 px-2 py-0.5 text-xs font-bold text-white">
                    {{ $pendingMajorPaymentsCount }}
                </span>
            @endif
        </a>
    </div>

    {{-- Banner Info Pemisahan Kas & Rekening Event --}}
    <div class="glass-tint-amber rounded-2xl p-5">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="rounded-xl bg-amber-600 p-2.5 text-white shadow-sm ring-1 ring-white/30 shrink-0">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">
                        {{ $selectedEvent ? 'Buku Kas: ' . $selectedEvent->title : 'Buku Kas Khusus Major Events' }}
                    </h3>
                    <p class="mt-1 text-sm text-slate-700 leading-relaxed">
                        Seluruh pemasukan tiket, sponsor uang tunai, dan pengeluaran <strong>Major Event</strong> dicatat terpisah dari kas reguler SH3 (<em>Dashboard Keuangan</em> &amp; <em>Pengeluaran Reguler</em>).
                    </p>
                    @if($selectedEvent)
                        <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 font-semibold text-slate-800 ring-1 ring-amber-300/70">
                                Rekening Event:
                                @if($selectedEvent->payment_bank_name || $selectedEvent->payment_account_number)
                                    {{ $selectedEvent->payment_bank_name ?: '-' }} &middot; {{ $selectedEvent->payment_account_number ?: '-' }}
                                    @if($selectedEvent->payment_account_holder)
                                        (a.n. {{ $selectedEvent->payment_account_holder }})
                                    @endif
                                @else
                                    <span class="text-slate-500">Default Major Event (Bank BRI &middot; 206901666666565 a.n. Samarinda Hidup Hutan Hijau)</span>
                                @endif
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <button type="button" @click="showExpenseForm = !showExpenseForm" class="btn btn-primary btn-sm shrink-0 self-start lg:self-center">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span x-text="showExpenseForm ? 'Tutup Form Pengeluaran' : 'Catat Pengeluaran Major Event'">Catat Pengeluaran Major Event</span>
            </button>
        </div>
    </div>

    {{-- Form Catat Pengeluaran Major Event --}}
    <div x-show="showExpenseForm" x-cloak class="rounded-2xl border border-rose-200/80 bg-white/75 p-6 shadow-sm backdrop-blur-md">
        <h4 class="text-sm font-bold uppercase tracking-wider text-slate-800 mb-4 flex items-center gap-2">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-rose-600 text-white text-xs font-bold">+</span>
            Formulir Pengeluaran Khusus Major Event
        </h4>

        <form method="POST" action="{{ route('admin.expenses.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="scope" value="major_event">
            <input type="hidden" name="redirect_to" value="major_events">
            <input type="hidden" name="return_event_id" value="{{ $selectedEventId }}">
            <input type="hidden" name="return_year" value="{{ $year }}">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="major_event_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Major Event *</label>
                    <select id="major_event_id" name="event_id" required class="mt-1 block w-full rounded-lg border-slate-300 py-2 px-3 text-sm shadow-sm focus:border-rose-600 focus:ring-rose-600">
                        <option value="">Pilih Major Event...</option>
                        @foreach($majorEvents as $ev)
                            <option value="{{ $ev->id }}" @selected(old('event_id', $selectedEventId) == $ev->id)>{{ $ev->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="major_category" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Kategori Pengeluaran *</label>
                    <select id="major_category" name="category" required class="mt-1 block w-full rounded-lg border-slate-300 py-2 px-3 text-sm shadow-sm focus:border-rose-600 focus:ring-rose-600">
                        <option value="">Pilih Kategori...</option>
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="major_amount" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Jumlah Pengeluaran (Rp) *</label>
                    <input type="number" id="major_amount" name="amount" value="{{ old('amount') }}" min="1000" required placeholder="Contoh: 500000" class="mt-1 block w-full rounded-lg border-slate-300 py-2 px-3 text-sm shadow-sm focus:border-rose-600 focus:ring-rose-600" />
                </div>

                <div>
                    <label for="major_expense_date" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Tanggal Pengeluaran *</label>
                    <input type="date" id="major_expense_date" name="expense_date" value="{{ old('expense_date', date('Y-m-d')) }}" required class="mt-1 block w-full rounded-lg border-slate-300 py-2 px-3 text-sm shadow-sm focus:border-rose-600 focus:ring-rose-600" />
                </div>

                <div class="sm:col-span-2">
                    <label for="major_receipt_proof" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Bukti Struk / Kwitansi (JPG, PNG, PDF maks 5MB)</label>
                    <input type="file" id="major_receipt_proof" name="receipt_proof" accept="image/*,application/pdf" class="mt-1 block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100" />
                </div>

                <div class="sm:col-span-2">
                    <label for="major_description" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Keterangan / Rincian Pengeluaran *</label>
                    <textarea id="major_description" name="description" rows="2" required placeholder="Jelaskan rincian pengeluaran Major Event..." class="mt-1 block w-full rounded-lg border-slate-300 py-2 px-3 text-sm shadow-sm focus:border-rose-600 focus:ring-rose-600">{{ old('description') }}</textarea>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="showExpenseForm = false" class="btn btn-secondary btn-sm">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm bg-rose-700 hover:bg-rose-800 border-rose-700 text-white">Simpan Pengeluaran</button>
            </div>
        </form>
    </div>

    {{-- 4 Stat Cards --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="stat-card">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Saldo Bersih Major Event</p>
            <p class="mt-2 text-2xl font-extrabold tracking-tight {{ $summary['net_balance'] < 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                Rp {{ number_format($summary['net_balance'], 0, ',', '.') }}
            </p>
            <p class="mt-2 text-xs text-slate-500">Pemasukan &minus; Pengeluaran Major Event</p>
        </div>

        <div class="stat-card">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pemasukan Tiket</p>
            <p class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">
                Rp {{ number_format($summary['ticket_inflow'], 0, ',', '.') }}
            </p>
            <p class="mt-2 text-xs text-slate-500">Registrasi peserta terkonfirmasi</p>
        </div>

        <div class="stat-card">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sponsor Tunai</p>
            <p class="mt-2 text-2xl font-extrabold tracking-tight text-amber-700">
                Rp {{ number_format($summary['sponsor_inflow'], 0, ',', '.') }}
            </p>
            <p class="mt-2 text-xs text-slate-500">Kontribusi sponsor uang tunai</p>
        </div>

        <div class="stat-card">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pengeluaran Major Event</p>
            <p class="mt-2 text-2xl font-extrabold tracking-tight text-rose-700">
                Rp {{ number_format($summary['total_expense'], 0, ',', '.') }}
            </p>
            <p class="mt-2 text-xs text-slate-500">Biaya produksi &amp; operasional event</p>
        </div>
    </div>

    {{-- Pemisahan Pemasukan Major Event: Tunai vs Non-Tunai --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="card p-4 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pemasukan Tunai (Cash / OTS)</p>
                <p class="mt-1 text-xl font-extrabold text-amber-800">Rp {{ number_format($summary['inflow_cash'] ?? 0, 0, ',', '.') }}</p>
            </div>
            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Tunai</span>
        </div>
        <div class="card p-4 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pemasukan Non-Tunai (Transfer / QRIS)</p>
                <p class="mt-1 text-xl font-extrabold text-blue-800">Rp {{ number_format($summary['inflow_non_cash'] ?? 0, 0, ',', '.') }}</p>
            </div>
            <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800">Non-Tunai</span>
        </div>
    </div>

    {{-- Buku Kas (Ledger) Major Event --}}
    <div class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h4 class="card-header-title">Buku Kas (Ledger) Major Event</h4>
                <p class="mt-0.5 text-xs text-slate-500">Mutasi uang masuk &amp; keluar khusus Major Event</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-white/45 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Major Event</th>
                        <th class="px-5 py-3">Sumber</th>
                        <th class="px-5 py-3">Metode</th>
                        <th class="px-5 py-3">Referensi</th>
                        <th class="px-5 py-3">Keterangan</th>
                        <th class="px-5 py-3 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/50">
                    @forelse($ledgers as $row)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-600">{{ optional($row->recorded_at)->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $row->event?->title ?? '-' }}</td>
                            <td class="px-5 py-3">
                                <span class="badge {{ $row->type === 'IN' ? 'badge-success' : 'badge-danger' }}">{{ $row->sourceLabel() }}</span>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                @if($row->type === 'IN')
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $row->isCash() ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">
                                        {{ $row->paymentChannelLabel() }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $row->reference ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $row->description }}</td>
                            <td class="px-5 py-3 text-right font-bold whitespace-nowrap {{ $row->type === 'IN' ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $row->type === 'IN' ? '+' : '-' }} Rp {{ number_format($row->amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-400">
                                Belum ada transaksi keuangan Major Event pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($ledgers->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">{{ $ledgers->links() }}</div>
        @endif
    </div>

    {{-- Daftar Pengeluaran Major Event --}}
    <div class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h4 class="card-header-title">Rincian Pengeluaran Major Event</h4>
                <p class="mt-0.5 text-xs text-slate-500">Daftar pengeluaran beserta bukti kwitansi khusus Major Event</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-white/45 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Major Event</th>
                        <th class="px-5 py-3">Kategori</th>
                        <th class="px-5 py-3">Keterangan</th>
                        <th class="px-5 py-3 text-right">Nominal</th>
                        <th class="px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/50">
                    @forelse($expenses as $exp)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-600">{{ optional($exp->expense_date)->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $exp->event?->title ?? '-' }}</td>
                            <td class="px-5 py-3"><span class="badge badge-secondary">{{ $exp->categoryLabel() }}</span></td>
                            <td class="px-5 py-3 text-slate-700">
                                {{ $exp->description }}
                                @if($exp->receipt_proof)
                                    <a href="{{ \App\Helpers\ImageHelper::getUrl($exp->receipt_proof) }}" target="_blank" class="ml-2 text-xs font-semibold text-primary-700 underline">Lihat Bukti</a>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right font-bold text-rose-700 whitespace-nowrap">Rp {{ number_format($exp->amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-center">
                                <form method="POST" action="{{ route('admin.expenses.destroy', $exp->id) }}" class="inline" onsubmit="return confirm('Hapus pengeluaran Major Event ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="redirect_to" value="major_events">
                                    <input type="hidden" name="return_event_id" value="{{ $selectedEventId }}">
                                    <input type="hidden" name="return_year" value="{{ $year }}">
                                    <button type="submit" class="btn btn-danger btn-xs">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-400">
                                Belum ada pengeluaran Major Event yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($expenses->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">{{ $expenses->links() }}</div>
        @endif
    </div>
</div>
@endsection
