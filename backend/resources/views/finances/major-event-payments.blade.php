@extends('layouts.app')

@section('title', 'Konfirmasi Pembayaran Major Event')
@section('subtitle', 'Verifikasi pembayaran tiket peserta Major Event secara terpisah dari pemasukan reguler SH3')

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [
        ['label' => 'Keuangan & Sponsor'],
        ['label' => 'Keuangan Major Event', 'url' => route('admin.finances.major-events')],
        ['label' => 'Konfirmasi Pembayaran'],
    ]])
@endsection

@section('content')
<div class="space-y-6">

    {{-- Sub-navigasi Keuangan Major Event --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200/80 pb-3">
        <a href="{{ route('admin.finances.major-events', array_filter(['event_id' => $selectedEventId])) }}"
           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white/80 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-amber-50 hover:text-amber-900 transition">
            Buku Kas &amp; Pengeluaran
        </a>
        <a href="{{ route('admin.finances.major-events.payments', array_filter(['event_id' => $selectedEventId])) }}"
           class="inline-flex items-center gap-2 rounded-xl bg-amber-600 px-4 py-2 text-sm font-bold text-white shadow-sm">
            Konfirmasi Pembayaran Major Event
            @if(($pendingMajorPaymentsCount ?? 0) > 0)
                <span class="inline-flex items-center justify-center rounded-full bg-white/25 px-2 py-0.5 text-xs font-bold text-white">
                    {{ $pendingMajorPaymentsCount }}
                </span>
            @endif
        </a>
    </div>

    {{-- Ringkasan Pembayaran Major Event --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-amber-200/80 bg-white/80 p-5 shadow-xs backdrop-blur-md">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Menunggu Konfirmasi</p>
            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ number_format($pendingCount, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Pembayaran tiket Major Event perlu verifikasi</p>
        </div>

        <div class="rounded-2xl border border-emerald-200/80 bg-white/80 p-5 shadow-xs backdrop-blur-md">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Terkonfirmasi</p>
            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ number_format($confirmedCount, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Pembayaran lunas &amp; QR tiket aktif</p>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white/80 p-5 shadow-xs backdrop-blur-md">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Total Terkonfirmasi</p>
            <p class="mt-2 text-2xl font-extrabold text-emerald-700">Rp {{ number_format($confirmedAmount, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Masuk ke buku kas khusus Major Event</p>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.finances.major-events.payments') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                <div class="md:col-span-4">
                    <label for="filter_event_id" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Major Event</label>
                    <select id="filter_event_id" name="event_id" class="w-full rounded-lg border border-slate-300 bg-white py-2 px-3 text-sm font-medium text-slate-700 focus:border-amber-600 focus:ring-amber-600">
                        <option value="">Semua Major Event</option>
                        @foreach($majorEvents as $ev)
                            <option value="{{ $ev->id }}" @selected($selectedEventId === $ev->id)>
                                {{ $ev->title }} ({{ optional($ev->start_date)->format('Y') ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label for="filter_status" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Status</label>
                    <select id="filter_status" name="status" class="w-full rounded-lg border border-slate-300 bg-white py-2 px-3 text-sm font-medium text-slate-700 focus:border-amber-600 focus:ring-amber-600">
                        <option value="" @selected($statusFilter === '')>Semua Status</option>
                        <option value="pending" @selected($statusFilter === 'pending')>Pending</option>
                        <option value="confirmed" @selected($statusFilter === 'confirmed')>Confirmed</option>
                        <option value="rejected" @selected($statusFilter === 'rejected')>Rejected</option>
                        <option value="refunded" @selected($statusFilter === 'refunded')>Refunded</option>
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label for="filter_search" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Cari Invoice / Peserta</label>
                    <input id="filter_search" type="text" name="search" value="{{ $search }}" placeholder="No. Invoice atau nama..."
                           class="w-full rounded-lg border border-slate-300 bg-white py-2 px-3 text-sm text-slate-700 focus:border-amber-600 focus:ring-amber-600">
                </div>

                <div class="md:col-span-2 flex items-center gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-full justify-center">Filter</button>
                    @if($selectedEventId || $statusFilter !== '' || $search !== '')
                        <a href="{{ route('admin.finances.major-events.payments') }}" class="btn btn-secondary btn-sm">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel Pembayaran Major Event --}}
    <div class="card">
        <div class="card-header">
            <h3 class="card-header-title">Daftar Pembayaran Major Event</h3>
        </div>
        <div class="table-wrap w-full max-w-full overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-700/80">
            <table class="min-w-full">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Invoice</th>
                        <th>Peserta</th>
                        <th>Major Event</th>
                        <th>Kategori</th>
                        <th>Nominal</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                    @php
                        $ep = $payment->paymentable;
                        $eventTitle = $ep?->event?->title ?? '-';
                        $runCategory = $ep?->run_category_name ?? '-';
                        $statusClasses = [
                            'confirmed' => 'badge-success',
                            'pending' => 'badge-warning',
                            'rejected' => 'badge-danger',
                            'refunded' => 'badge-info',
                        ];
                    @endphp
                    <tr>
                        <td>{{ $payments->firstItem() + $loop->index }}</td>
                        <td class="font-medium text-gray-900 dark:text-slate-100">{{ $payment->invoice_number }}</td>
                        <td>
                            <div class="font-medium text-slate-900">{{ $payment->participant->name ?? '-' }}</div>
                            @if($ep?->hash_number)
                                <div class="text-xs text-slate-500">{{ $ep->hash_number }}</div>
                            @endif
                        </td>
                        <td class="font-medium text-slate-800">{{ $eventTitle }}</td>
                        <td>{{ $runCategory }}</td>
                        <td class="font-semibold text-slate-900">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                        <td><span class="font-medium text-gray-900 dark:text-slate-100">{{ strtoupper($payment->payment_method) }}</span></td>
                        <td>
                            <span class="badge {{ $statusClasses[$payment->status] ?? 'badge-secondary' }}">
                                {{ ucfirst($payment->status) }}
                            </span>
                        </td>
                        <td>{{ $payment->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('admin.payments.show', $payment->id) }}" class="btn btn-info btn-xs">
                                    Detail
                                </a>
                                @if($payment->status === 'pending')
                                    <form action="{{ route('admin.payments.confirm', $payment->id) }}" method="POST" class="inline">
                                        @csrf @method('PUT')
                                        <button type="submit" class="btn btn-success btn-xs" onclick="return confirm('Konfirmasi pembayaran Major Event ini? QR tiket peserta akan langsung aktif.')">
                                            Confirm
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.payments.reject', $payment->id) }}" method="POST" class="inline">
                                        @csrf @method('PUT')
                                        <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('Tolak pembayaran Major Event ini?')">
                                            Reject
                                        </button>
                                    </form>
                                @elseif($payment->status === 'confirmed')
                                    <form action="{{ route('admin.payments.refund', $payment->id) }}" method="POST" class="inline">
                                        @csrf @method('PUT')
                                        <button type="submit" class="btn btn-warning btn-xs" onclick="return confirm('Yakin ingin merefund pembayaran Major Event ini?')">
                                            Refund
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10">
                            <div class="empty-state">
                                <p class="empty-state-title">Belum ada pembayaran Major Event</p>
                                <p class="empty-state-text">Pembayaran tiket Major Event akan muncul di sini untuk dikonfirmasi.</p>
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
                    Showing {{ $payments->firstItem() }} to {{ $payments->lastItem() }} of {{ $payments->total() }} payments
                </div>
                <div class="pagination-links">{{ $payments->links() }}</div>
            </div>
        @endif
    </div>
</div>
@endsection
