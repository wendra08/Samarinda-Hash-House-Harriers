@php
    $byType = $recap['by_type'] ?? [];
    $isThisWeek = ($filters['start_date'] === $thisWeekStart && $filters['end_date'] === $thisWeekEnd);
    $isLastWeek = ($filters['start_date'] === $lastWeekStart && $filters['end_date'] === $lastWeekEnd);
    $hasDateFilter = ($filters['start_date'] !== '' || $filters['end_date'] !== '');
    $hasAnyFilter = count(array_filter($filters, fn ($v) => $v !== '')) > 0;
@endphp

<div class="space-y-6">

    {{-- Filter Tipe, Metode, & Rekap Mingguan (Livewire Real-Time) --}}
    <div class="card">
        <div class="card-body space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/70 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Filter Pemasukan &amp; Rekap Mingguan (Senin – Minggu)</h3>
                    <p class="text-xs text-slate-500">Filter otomatis diperbarui secara real-time. Pilih rentang Senin s/d Minggu untuk melihat rekap mingguan &amp; export Excel.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="selectThisWeek"
                            class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $isThisWeek ? 'bg-emerald-700 text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-700 hover:bg-emerald-50' }}">
                        Minggu Ini (Sen–Min)
                    </button>
                    <button type="button" wire:click="selectLastWeek"
                            class="cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $isLastWeek ? 'bg-emerald-700 text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-700 hover:bg-emerald-50' }}">
                        Minggu Lalu
                    </button>
                    @if($hasDateFilter)
                        <button type="button" wire:click="clearDates"
                                class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                            Semua Waktu
                        </button>
                    @endif
                    <a href="{{ $exportUrl }}"
                       class="btn btn-primary btn-sm flex items-center gap-1.5 bg-emerald-700 hover:bg-emerald-800 border-emerald-700 text-white">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        Export Excel
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                <div class="md:col-span-2">
                    <label for="lw_filter_type" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Tipe Pemasukan</label>
                    <select id="lw_filter_type" wire:model.live="type" class="w-full rounded-lg border border-slate-300 bg-white py-2 px-3 text-sm font-medium text-slate-700 focus:border-emerald-600 focus:ring-emerald-600">
                        <option value="">Semua Tipe</option>
                        <option value="event_registration">Pendaftaran Event</option>
                        <option value="membership_subscription">Pendaftaran Membership</option>
                        <option value="merchandise">Merchandise</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="lw_filter_method" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Metode</label>
                    <select id="lw_filter_method" wire:model.live="method" class="w-full rounded-lg border border-slate-300 bg-white py-2 px-3 text-sm font-medium text-slate-700 focus:border-emerald-600 focus:ring-emerald-600">
                        <option value="">Semua Metode</option>
                        <option value="potongan_membership">Potongan Membership</option>
                        <option value="transfer">Transfer</option>
                        <option value="cash">Cash / Tunai</option>
                        <option value="qris">QRIS</option>
                        <option value="points">Points</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="lw_filter_status" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Status</label>
                    <select id="lw_filter_status" wire:model.live="status" class="w-full rounded-lg border border-slate-300 bg-white py-2 px-3 text-sm font-medium text-slate-700 focus:border-emerald-600 focus:ring-emerald-600">
                        <option value="">Semua Status</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="rejected">Rejected</option>
                        <option value="refunded">Refunded</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="lw_start_date" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Start Date (Senin)</label>
                    <input id="lw_start_date" type="date" wire:model.live="start_date"
                           class="w-full rounded-lg border border-slate-300 bg-white py-2 px-3 text-sm text-slate-700 focus:border-emerald-600 focus:ring-emerald-600">
                </div>

                <div class="md:col-span-2">
                    <label for="lw_end_date" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">End Date (Minggu)</label>
                    <input id="lw_end_date" type="date" wire:model.live="end_date"
                           class="w-full rounded-lg border border-slate-300 bg-white py-2 px-3 text-sm text-slate-700 focus:border-emerald-600 focus:ring-emerald-600">
                </div>

                <div class="md:col-span-2">
                    <label for="lw_search" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Cari</label>
                    <input id="lw_search" type="text" wire:model.live.debounce.300ms="search" placeholder="Invoice / nama..."
                           class="w-full rounded-lg border border-slate-300 bg-white py-2 px-3 text-sm text-slate-700 focus:border-emerald-600 focus:ring-emerald-600">
                </div>
            </div>

            <div wire:loading.delay class="rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                Memperbarui data pemasukan...
            </div>

            @if($hasDateFilter)
                <div class="rounded-xl bg-emerald-50/90 border border-emerald-200 px-4 py-2.5 text-xs font-semibold text-emerald-900 flex flex-wrap items-center justify-between gap-2">
                    <span>
                        Periode Rekap Aktif:
                        {{ $filters['start_date'] ? \Illuminate\Support\Carbon::parse($filters['start_date'])->translatedFormat('l, d M Y') : 'Awal' }}
                        &ndash;
                        {{ $filters['end_date'] ? \Illuminate\Support\Carbon::parse($filters['end_date'])->translatedFormat('l, d M Y') : 'Sekarang' }}
                    </span>
                    <a href="{{ $exportUrl }}" class="underline font-bold hover:text-emerald-700">
                        Download Excel Periode Ini &rarr;
                    </a>
                </div>
            @endif
        </div>
    </div>

    {{-- Kartu Rekap Pemasukan Mingguan (Event Manual + Potongan Membership + Pendaftaran Membership + Merchandise) --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5" wire:loading.class="opacity-60">
        <div class="rounded-2xl border border-emerald-200/80 bg-white/80 p-4 shadow-xs backdrop-blur-md">
            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Total Pemasukan</p>
            <p class="mt-1.5 text-xl font-extrabold text-emerald-800">Rp {{ number_format($recap['confirmed_amount'] ?? 0, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">{{ number_format($recap['confirmed_count'] ?? 0, 0, ',', '.') }} lunas &middot; {{ number_format($recap['pending_count'] ?? 0, 0, ',', '.') }} pending</p>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white/80 p-4 shadow-xs backdrop-blur-md">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Event (Manual/Transfer)</p>
            <p class="mt-1.5 text-xl font-extrabold text-slate-900">Rp {{ number_format($byType['event_manual']['amount'] ?? 0, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">{{ number_format($byType['event_manual']['count'] ?? 0, 0, ',', '.') }} transaksi event</p>
        </div>

        <div class="rounded-2xl border border-purple-200/80 bg-white/80 p-4 shadow-xs backdrop-blur-md">
            <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Event (Pot. Membership)</p>
            <p class="mt-1.5 text-xl font-extrabold text-purple-800">Rp {{ number_format($byType['event_membership_deduction']['amount'] ?? 0, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">{{ number_format($byType['event_membership_deduction']['count'] ?? 0, 0, ',', '.') }} potongan saldo</p>
        </div>

        <div class="rounded-2xl border border-teal-200/80 bg-white/80 p-4 shadow-xs backdrop-blur-md">
            <p class="text-[11px] font-bold uppercase tracking-wider text-teal-700">Pendaftaran Membership</p>
            <p class="mt-1.5 text-xl font-extrabold text-slate-900">Rp {{ number_format($byType['membership_subscription']['amount'] ?? 0, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">{{ number_format($byType['membership_subscription']['count'] ?? 0, 0, ',', '.') }} pendaftaran paket</p>
        </div>

        <div class="rounded-2xl border border-amber-200/80 bg-white/80 p-4 shadow-xs backdrop-blur-md">
            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Merchandise</p>
            <p class="mt-1.5 text-xl font-extrabold text-slate-900">Rp {{ number_format($byType['merchandise']['amount'] ?? 0, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-slate-500">{{ number_format($byType['merchandise']['count'] ?? 0, 0, ',', '.') }} pesanan merch</p>
        </div>
    </div>

    {{-- Tabel Daftar Pemasukan --}}
    <div class="card" wire:loading.class="opacity-60">
        <div class="card-header">
            <h3 class="card-header-title">Daftar Pemasukan</h3>
            @if($hasAnyFilter)
                <button type="button" wire:click="resetFilters" class="btn btn-secondary btn-xs cursor-pointer">Reset Semua Filter</button>
            @endif
        </div>
        <div class="table-wrap w-full max-w-full overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-700/80">
            <table class="min-w-full">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Invoice / Ref</th>
                        <th>Participant</th>
                        <th>Tipe</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                    @php
                        $statusClasses = ['confirmed' => 'badge-success', 'pending' => 'badge-warning', 'rejected' => 'badge-danger', 'refunded' => 'badge-info'];
                        $isDeduction = ($payment->kind === 'membership_deduction');
                    @endphp
                    <tr wire:key="inflow-{{ $payment->kind }}-{{ $payment->id }}">
                        <td>{{ $payments->firstItem() + $loop->index }}</td>
                        <td class="font-medium text-gray-900 dark:text-slate-100">
                            {{ $payment->invoice_number }}
                            @if($isDeduction && !empty($payment->description))
                                <div class="text-[11px] font-normal text-slate-500 max-w-xs truncate" title="{{ $payment->description }}">{{ $payment->description }}</div>
                            @endif
                        </td>
                        <td>{{ $payment->participant_name }}</td>
                        <td>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold bg-slate-100 text-slate-700">
                                {{ $payment->payment_type_label }}
                            </span>
                        </td>
                        <td class="font-semibold text-slate-900">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                        <td>
                            <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold {{ $isDeduction ? 'bg-purple-50 text-purple-800 border border-purple-200' : 'text-gray-900 dark:text-slate-100' }}">
                                {{ $payment->payment_method }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $statusClasses[$payment->status] ?? 'badge-secondary' }}">{{ ucfirst($payment->status) }}</span>
                        </td>
                        <td>{{ optional($payment->recorded_at)->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>
                            <div class="flex items-center gap-1.5">
                                @if($isDeduction)
                                    <a href="{{ route('admin.finances.members') }}" class="btn btn-secondary btn-xs">
                                        Monitor Saldo
                                    </a>
                                @else
                                    <a href="{{ route('admin.payments.show', $payment->id) }}" class="btn btn-info btn-xs">
                                        Detail
                                    </a>
                                    @if($payment->status === 'pending')
                                        <form action="{{ route('admin.payments.confirm', $payment->id) }}" method="POST" class="inline">
                                            @csrf @method('PUT')
                                            <button type="submit" class="btn btn-success btn-xs" onclick="return confirm('Konfirmasi pembayaran ini?')">
                                                Confirm
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.payments.reject', $payment->id) }}" method="POST" class="inline">
                                            @csrf @method('PUT')
                                            <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('Tolak pembayaran ini?')">
                                                Reject
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <p class="empty-state-title">Belum ada data pemasukan</p>
                                <p class="empty-state-text">Ubah filter tipe, metode, atau rentang tanggal untuk melihat data pemasukan lainnya.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payments->hasPages())
            <div class="pagination">
                <div class="pagination-info">
                    Showing {{ $payments->firstItem() }} to {{ $payments->lastItem() }} of {{ $payments->total() }} entries
                </div>
                <div class="pagination-links">{{ $payments->links() }}</div>
            </div>
        @endif
    </div>
</div>
