@extends('layouts.app')

@section('title', 'Dashboard Keuangan SH3')
@section('subtitle', 'Monitoring saldo e-wallet member, kas terealisasi SH3, dan pembukuan tahun berjalan')

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [
        ['label' => 'Keuangan & Sponsor'],
        ['label' => 'Dashboard Keuangan'],
    ]])
@endsection

@section('actions')
    @php
        $baseStepYear = is_numeric($year) ? (int) $year : (int) date('Y');
    @endphp
    <div x-data="{ customMode: false, customYear: {{ $baseStepYear }} }" class="flex flex-wrap items-center gap-1.5">
        <label for="year" class="text-xs font-semibold uppercase tracking-wider text-slate-500 mr-0.5">Tahun:</label>

        {{-- Tombol mundur 1 tahun --}}
        <a href="{{ route('admin.finances.index', ['year' => $baseStepYear - 1]) }}"
           title="Tahun {{ $baseStepYear - 1 }}"
           class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-white/85 bg-white/65 text-slate-600 shadow-2xs backdrop-blur-md transition hover:bg-white hover:text-slate-900">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
        </a>

        <template x-if="!customMode">
            <form method="GET" action="{{ route('admin.finances.index') }}" class="inline-flex items-center">
                <select id="year"
                        name="year"
                        @change="if ($event.target.value === '__custom__') { customMode = true; $nextTick(() => $refs.yearInput?.focus()); } else { $el.form.submit(); }"
                        class="rounded-lg border border-white/85 bg-white/75 py-1.5 pl-3 pr-8 text-sm font-semibold text-slate-700 shadow-2xs backdrop-blur-md focus:border-emerald-600 focus:ring-emerald-600">
                    <option value="all" @selected($year === 'all')>Semua Tahun</option>
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" @selected((string)$y === (string)$year)>Tahun {{ $y }}</option>
                    @endforeach
                    <option value="__custom__">Ketik Tahun Lainnya...</option>
                </select>
            </form>
        </template>

        <template x-if="customMode">
            <form method="GET" action="{{ route('admin.finances.index') }}" class="inline-flex items-center gap-1">
                <input x-ref="yearInput"
                       type="number"
                       name="year"
                       min="1970"
                       max="9999"
                       x-model="customYear"
                       placeholder="cth: 2035"
                       required
                       class="w-24 rounded-lg border border-emerald-500 bg-white/90 px-2.5 py-1.5 text-sm font-semibold text-slate-800 shadow-2xs focus:outline-none focus:ring-2 focus:ring-emerald-600/30" />
                <button type="submit" class="btn btn-primary btn-sm py-1.5 px-2.5">Pilih</button>
                <button type="button" @click="customMode = false" class="btn btn-secondary btn-sm py-1.5 px-2" title="Batal">&times;</button>
            </form>
        </template>

        {{-- Tombol maju 1 tahun (tanpa batas tahun ke depan) --}}
        <a href="{{ route('admin.finances.index', ['year' => $baseStepYear + 1]) }}"
           title="Tahun {{ $baseStepYear + 1 }}"
           class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-white/85 bg-white/65 text-slate-600 shadow-2xs backdrop-blur-md transition hover:bg-white hover:text-slate-900">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
        </a>
    </div>
    <a href="{{ route('admin.expenses.index') }}" class="btn btn-primary btn-sm flex items-center gap-1.5">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
        </svg>
        Catat Pengeluaran
    </a>
@endsection

@section('content')
<div class="space-y-6">

    {{-- Banner Tutup Buku Tahunan (31 Desember) --}}
    <div class="card p-5">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="rounded-xl bg-slate-900/90 p-2.5 text-white shadow-sm ring-1 ring-white/20 shrink-0">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-base font-bold text-slate-900">Tutup Buku Tahunan (Per 31 Desember)</h3>
                        <span class="inline-flex items-center rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-600/25">
                            {{ $year === 'all' ? 'Semua Tahun' : 'Periode 1 Jan - 31 Des ' . $year }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-slate-600 leading-relaxed">
                        Unduh paket laporan tutup buku keuangan lengkap dalam format Excel (<code>.xlsx</code>) berisi 6 sheet: <strong>Ringkasan Tutup Buku &amp; Arus Kas Bulanan</strong>, <strong>Buku Kas (Ledger)</strong>, <strong>Rincian Pengeluaran</strong>, <strong>Rekap E-Wallet Member</strong>, <strong>Mutasi E-Wallet</strong>, serta <strong>Pembayaran &amp; Kontribusi Sponsor</strong>.
                    </p>
                </div>
            </div>

            <div class="shrink-0">
                <a href="{{ route('admin.finances.export', ['year' => $year]) }}" class="btn btn-primary flex items-center justify-center gap-2 bg-emerald-700 hover:bg-emerald-800 border-emerald-700 text-white whitespace-nowrap">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Download Laporan Tutup Buku {{ $year === 'all' ? 'Semua Tahun' : 'Tahun ' . $year }} (.xlsx)
                </a>
            </div>
        </div>
    </div>

    {{-- Highlight Banner Penjelasan Siklus Keuangan & E-Wallet Membership --}}
    <div class="glass-tint-emerald rounded-2xl p-5">
        <div class="flex items-start gap-4">
            <div class="rounded-xl bg-emerald-600 p-2.5 text-white shadow-sm ring-1 ring-white/30">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </div>
            <div class="flex-1">
                <h3 class="text-base font-bold text-slate-900">Siklus Keuangan & E-Wallet Membership</h3>
                <p class="mt-1 text-sm text-slate-700 leading-relaxed">
                    Uang pembelian membership masuk sebagai <strong>dana titipan membership</strong> (E-Wallet) sesuai durasi penuh paket (12 bulan atau 6 bulan). Saldo e-wallet dipotong otomatis <strong>setiap minggu pada hari Minggu</strong> menjadi <strong>Pemasukkan Mingguan Membership</strong> di kas SH3.
                </p>
                <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-slate-600">
                    <span class="inline-flex items-center gap-1.5 text-emerald-800 font-semibold">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Membership 12 Bulan: Diskon 10% (Rp 22.500 / minggu)
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-teal-800 font-semibold">
                        <span class="h-2 w-2 rounded-full bg-teal-500"></span>
                        Membership 6 Bulan: Diskon 5% (Rp 23.750 / minggu)
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-amber-800 font-semibold">
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                        Khusus event mingguan (tidak berlaku untuk merchandise &amp; Major Event)
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Stat Cards --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        {{-- Card 1: Saldo SH3 Siap Digunakan --}}
        @php
            $availableBalance = (int) $summary['sh3_available_balance'];
            $isDeficit = $availableBalance < 0;
        @endphp
        <div class="stat-card stagger-card" style="--stagger-delay: 60ms">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Saldo SH3 (Siap Pakai)</p>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight {{ $isDeficit ? 'text-rose-700' : 'text-emerald-700' }}"
                       data-countup="{{ abs($availableBalance) }}"
                       data-prefix="{{ $isDeficit ? '-Rp ' : 'Rp ' }}">
                        {{ $isDeficit ? '-Rp ' : 'Rp ' }}{{ number_format(abs($availableBalance), 0, ',', '.') }}
                    </p>
                </div>
                <div class="stat-icon {{ $isDeficit ? 'bg-rose-500/15 text-rose-800' : 'bg-emerald-500/15 text-emerald-800' }} ring-1 ring-white/80">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6H2.25m0 0v8.25m0-8.25h19.5m0 0v8.25M21.75 6a.75.75 0 0 1-.75-.75V4.5m0 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 4.5m18.75 0V6m-19.5 0H3m18.75 0h.75M12 9v6m-2.25-2.25 2.25 2.25 2.25-2.25" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 border-t border-slate-200/60 pt-3 text-xs text-slate-500 flex justify-between items-center">
                <span>Pemasukan - Pengeluaran</span>
                <span class="font-semibold {{ $isDeficit ? 'text-rose-700' : 'text-emerald-700' }}">{{ $isDeficit ? 'Defisit Kas' : 'Kas Bersih' }}</span>
            </div>
        </div>

        {{-- Card 2: Total Saldo Seluruh Member --}}
        <div class="stat-card stagger-card" style="--stagger-delay: 120ms">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Saldo E-Wallet Member</p>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight text-amber-700" data-countup="{{ (int) $summary['total_member_wallet_balance'] }}" data-prefix="Rp ">
                        Rp {{ number_format($summary['total_member_wallet_balance'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="stat-icon bg-amber-500/15 text-amber-800 ring-1 ring-white/80">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 border-t border-slate-200/60 pt-3 text-xs text-slate-500 flex justify-between items-center">
                <span>Dana mengendap member</span>
                <a href="{{ route('admin.finances.members') }}" class="font-semibold text-amber-700 hover:underline">Monitor Member &rarr;</a>
            </div>
        </div>

        {{-- Card 3: Total Pemasukan SH3 (Featured Glassy Card) --}}
        <div class="stat-card stat-card-featured stagger-card" style="--stagger-delay: 180ms">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-white/80">Total Pemasukan ({{ $year === 'all' ? 'Semua Tahun' : $year }})</p>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight text-white" data-countup="{{ (int) $summary['total_sh3_inflow'] }}" data-prefix="Rp ">
                        Rp {{ number_format($summary['total_sh3_inflow'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="stat-icon bg-white/20 text-white ring-1 ring-white/30 backdrop-blur-md">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 border-t border-white/20 pt-3 text-xs text-white/80 flex justify-between items-center">
                <span>Dari 4 sumber pemasukan</span>
                <span class="font-bold text-white">Terealisasi</span>
            </div>
        </div>

        {{-- Card 4: Total Pengeluaran SH3 --}}
        <div class="stat-card stagger-card" style="--stagger-delay: 240ms">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pengeluaran ({{ $year === 'all' ? 'Semua Tahun' : $year }})</p>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight text-rose-700" data-countup="{{ (int) $summary['total_sh3_expense'] }}" data-prefix="Rp ">
                        Rp {{ number_format($summary['total_sh3_expense'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="stat-icon bg-rose-500/15 text-rose-800 ring-1 ring-white/80">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19.5v-15m0 0l-6.75 6.75M12 4.5l6.75 6.75" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 border-t border-slate-200/60 pt-3 text-xs text-slate-500 flex justify-between items-center">
                <span>Biaya operasional & event</span>
                <a href="{{ route('admin.expenses.index') }}" class="font-semibold text-rose-700 hover:underline">Kelola &rarr;</a>
            </div>
        </div>
    </div>

    {{-- Pemisahan Pemasukan: Tunai vs Non-Tunai --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="card p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="stat-icon bg-amber-500/15 text-amber-800 ring-1 ring-white/80">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6H2.25m0 0v8.25m0-8.25h19.5m0 0v8.25M21.75 6a.75.75 0 0 1-.75-.75V4.5m0 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 4.5m18.75 0V6m-19.5 0H3m18.75 0h.75M12 12.75a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Z" />
                    </svg>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pemasukan Tunai (Cash / OTS)</p>
                    <p class="mt-0.5 text-xl font-extrabold text-amber-800">Rp {{ number_format($summary['inflow_cash'] ?? 0, 0, ',', '.') }}</p>
                </div>
            </div>
            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Tunai</span>
        </div>

        <div class="card p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="stat-icon bg-blue-500/15 text-blue-800 ring-1 ring-white/80">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                    </svg>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pemasukan Non-Tunai (Transfer / QRIS / E-Wallet)</p>
                    <p class="mt-0.5 text-xl font-extrabold text-blue-800">Rp {{ number_format($summary['inflow_non_cash'] ?? 0, 0, ',', '.') }}</p>
                </div>
            </div>
            <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800">Non-Tunai</span>
        </div>
    </div>

    {{-- Breakdown Sumber Dana Masuk & Pengeluaran --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Sumber Uang Masuk ke SH3 --}}
        <div class="card p-5">
            <div class="flex items-center justify-between border-b border-slate-200/60 pb-4">
                <h4 class="text-sm font-bold uppercase tracking-wider text-slate-800">Rincian Sumber Pemasukan SH3</h4>
                <span class="text-xs font-medium text-slate-500">{{ $year === 'all' ? 'Semua Tahun' : 'Tahun ' . $year }}</span>
            </div>
            <div class="mt-4 divide-y divide-slate-100">
                <div class="flex items-center justify-between py-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-800">Pemasukkan Mingguan Membership</p>
                            <p class="text-xs text-slate-500">Potongan otomatis saldo e-wallet membership setiap hari Minggu</p>
                        </div>
                    </div>
                    <span class="text-sm font-bold text-slate-900">
                        Rp {{ number_format($summary['inflows']['membership_deduction'], 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex items-center justify-between py-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-800">Pemasukkan Mingguan Member</p>
                            <p class="text-xs text-slate-500">Pembayaran pendaftaran event mingguan dari member</p>
                        </div>
                    </div>
                    <span class="text-sm font-bold text-slate-900">
                        Rp {{ number_format($summary['inflows']['event_payment'], 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex items-center justify-between py-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-800">Sumbangan Sponsor (Uang Tunai)</p>
                            <p class="text-xs text-slate-500">Kontribusi dana sponsor yang telah diverifikasi</p>
                        </div>
                    </div>
                    <span class="text-sm font-bold text-slate-900">
                        Rp {{ number_format($summary['inflows']['sponsor_contribution'], 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex items-center justify-between py-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-100 text-purple-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-slate-800">Penjualan Merchandise</p>
                            <p class="text-xs text-slate-500">Hasil penjualan merchandise resmi SH3</p>
                        </div>
                    </div>
                    <span class="text-sm font-bold text-slate-900">
                        Rp {{ number_format($summary['inflows']['merchandise_sale'], 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Rincian Pengeluaran Berdasarkan Kategori --}}
        <div class="card p-5">
            <div class="flex items-center justify-between border-b border-slate-200/60 pb-4">
                <h4 class="text-sm font-bold uppercase tracking-wider text-slate-800">Pengeluaran per Kategori</h4>
                <a href="{{ route('admin.expenses.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat Semua Pengeluaran &rarr;</a>
            </div>
            <div class="mt-4 space-y-3">
                @php
                    $categoriesList = [
                        'operasional' => ['label' => 'Operasional & Kesekretariatan', 'color' => 'bg-slate-500'],
                        'konsumsi' => ['label' => 'Konsumsi & On-On', 'color' => 'bg-amber-500'],
                        'jalur_marking' => ['label' => 'Pemasangan Kertas & Rute Trail', 'color' => 'bg-emerald-500'],
                        'logistik' => ['label' => 'Logistik & Perlengkapan', 'color' => 'bg-cyan-500'],
                        'medis_p3k' => ['label' => 'P3K & Tim Medis', 'color' => 'bg-rose-500'],
                        'merchandise' => ['label' => 'Produksi Merchandise', 'color' => 'bg-purple-500'],
                        'hadiah_doorprize' => ['label' => 'Hadiah & Doorprize Event', 'color' => 'bg-blue-500'],
                        'sewa' => ['label' => 'Sewa Tempat / Kendaraan', 'color' => 'bg-indigo-500'],
                        'lainnya' => ['label' => 'Lain-lain', 'color' => 'bg-gray-400'],
                    ];
                @endphp

                @forelse($categoriesList as $key => $cat)
                    @php
                        $amount = (int) ($summary['expenses_by_category'][$key] ?? 0);
                        $pct = $summary['total_sh3_expense'] > 0 ? round(($amount / $summary['total_sh3_expense']) * 100, 1) : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-700">{{ $cat['label'] }}</span>
                            <span class="font-semibold text-slate-900">Rp {{ number_format($amount, 0, ',', '.') }} ({{ $pct }}%)</span>
                        </div>
                        <div class="mt-1 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full {{ $cat['color'] }}" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 py-4 text-center">Belum ada pengeluaran yang dicatat {{ $year === 'all' ? 'secara keseluruhan' : 'di tahun ' . $year }}.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Buku Kas & Riwayat Aliran Keuangan SH3 --}}
    <div class="card overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-200/60 px-6 py-4 gap-2">
            <div>
                <h4 class="text-base font-bold text-slate-900">Buku Kas SH3 (Ledger Keuangan)</h4>
                <p class="text-xs text-slate-500">Pencatatan real-time uang masuk dan uang keluar yang telah diverifikasi</p>
            </div>
            <span class="inline-flex items-center rounded-md bg-white/60 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-white/80">
                Total {{ $ledgers->total() }} Transaksi
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/60 text-left text-sm">
                <thead class="bg-white/45 text-xs font-semibold uppercase tracking-wider text-slate-500 backdrop-blur-sm">
                    <tr>
                        <th class="px-6 py-3.5">Tanggal</th>
                        <th class="px-6 py-3.5">Referensi</th>
                        <th class="px-6 py-3.5">Arus</th>
                        <th class="px-6 py-3.5">Metode</th>
                        <th class="px-6 py-3.5">Sumber / Kategori</th>
                        <th class="px-6 py-3.5">Keterangan</th>
                        <th class="px-6 py-3.5 text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/50 bg-transparent">
                    @forelse($ledgers as $ledger)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="whitespace-nowrap px-6 py-3.5 text-xs text-slate-500">
                                {{ $ledger->recorded_at?->format('d M Y, H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs font-medium text-slate-700">
                                {{ $ledger->reference ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5">
                                @if($ledger->type === 'IN')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75" />
                                        </svg>
                                        MASUK
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19.5v-15m0 0l-6.75 6.75M12 4.5l6.75 6.75" />
                                        </svg>
                                        KELUAR
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5">
                                @if($ledger->type === 'IN')
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $ledger->isCash() ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">
                                        {{ $ledger->paymentChannelLabel() }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-xs font-medium text-slate-700">
                                {{ $ledger->sourceLabel() }}
                            </td>
                            <td class="px-6 py-3.5 text-xs text-slate-600 max-w-xs truncate">
                                {{ $ledger->description }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-semibold {{ $ledger->type === 'IN' ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $ledger->type === 'IN' ? '+' : '-' }} Rp {{ number_format($ledger->amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-sm text-slate-400">
                                Belum ada catatan buku kas {{ $year === 'all' ? 'keseluruhan' : 'untuk tahun ' . $year }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($ledgers->hasPages())
            <div class="border-t border-slate-100 px-6 py-4">
                {{ $ledgers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

