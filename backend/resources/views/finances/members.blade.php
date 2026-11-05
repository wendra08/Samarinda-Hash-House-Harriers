@extends('layouts.app')

@section('title', 'Monitor Saldo Member')
@section('subtitle', 'Pantau saldo e-wallet member dan total dana yang telah terpotong masuk ke kas SH3')

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [
        ['label' => 'Peserta & Member'],
        ['label' => 'Monitor Saldo Member'],
    ]])
@endsection

@section('actions')
    <a href="{{ route('admin.finances.index') }}" class="btn btn-secondary btn-sm flex items-center gap-1.5">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
        </svg>
        Dashboard Keuangan
    </a>
@endsection

@section('content')
<div class="space-y-6">

    {{-- Metric Cards --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <div class="stat-card ring-1 ring-amber-500/20 bg-gradient-to-b from-white to-amber-50/20">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Saldo E-Wallet Seluruh Member</p>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight text-amber-700">
                        Rp {{ number_format($totalFloatingWallet, 0, ',', '.') }}
                    </p>
                </div>
                <div class="stat-icon bg-amber-100 text-amber-800">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3" />
                    </svg>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500">Dana titipan yang belum terpakai untuk pendaftaran event</p>
        </div>

        <div class="stat-card ring-1 ring-emerald-500/20 bg-gradient-to-b from-white to-emerald-50/20">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dana Member Masuk ke Kas SH3</p>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight text-emerald-700">
                        Rp {{ number_format($totalRealizedFromMembers, 0, ',', '.') }}
                    </p>
                </div>
                <div class="stat-icon bg-emerald-100 text-emerald-800">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500">Total potongan saldo member yang telah terealisasi lewat event</p>
        </div>

        <div class="stat-card">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Member Aktif</p>
                    <p class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">
                        {{ $totalActiveMembers }} Member
                    </p>
                </div>
                <div class="stat-icon bg-teal-100 text-teal-800">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6 0 3.375 3.375 0 0 1 6 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500">Member dengan masa langganan aktif saat ini</p>
        </div>
    </div>

    {{-- Filter Search & Table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 px-6 py-4 gap-3">
            <div>
                <h4 class="text-base font-bold text-slate-900">Daftar Saldo & Penggunaan Dana Member</h4>
                <p class="text-xs text-slate-500">Saldo e-wallet member tidak hangus pada tutup buku 31 Desember setiap tahunnya selama masa membership masih aktif</p>
            </div>

            <form method="GET" action="{{ route('admin.finances.members') }}" class="flex items-center gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama / email / hash..." class="rounded-lg border-slate-300 py-1.5 px-3 text-xs text-slate-700 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 w-56 sm:w-64" />
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                @if($search)
                    <a href="{{ route('admin.finances.members') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50/75 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-3.5">Nama Member</th>
                        <th class="px-6 py-3.5">Paket Membership</th>
                        <th class="px-6 py-3.5">Masa Berlaku</th>
                        <th class="px-6 py-3.5 text-right">Saldo E-Wallet</th>
                        <th class="px-6 py-3.5 text-right">Dana Masuk ke SH3</th>
                        <th class="px-6 py-3.5 text-center">Event Diikuti</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($participants as $member)
                        @php
                            $isActive = $member->isMembershipActive();
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="whitespace-nowrap px-6 py-3.5">
                                <div class="font-medium text-slate-900">{{ $member->name }}</div>
                                <div class="text-xs text-slate-500">{{ $member->email ?? $member->phone }}</div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-xs">
                                @if($member->membership_type === 'tahunan')
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                        Tahunan (Diskon 10%)
                                    </span>
                                @elseif($member->membership_type === 'setengah_tahun')
                                    <span class="inline-flex items-center rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold text-teal-800">
                                        6 Bulan (Diskon 5%)
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                        {{ ucfirst($member->membership_type ?? 'Non Member') }}
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-xs">
                                @if($member->membership_end_date)
                                    <div class="{{ $isActive ? 'text-slate-700 font-medium' : 'text-rose-600' }}">
                                        s/d {{ $member->membership_end_date->format('d M Y') }}
                                    </div>
                                    <span class="text-[10px] {{ $isActive ? 'text-emerald-600' : 'text-rose-500' }}">
                                        {{ $isActive ? 'Aktif' : 'Sudah Berakhir' }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-bold text-amber-700">
                                Rp {{ number_format($member->wallet_balance, 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-bold text-emerald-700">
                                Rp {{ number_format($member->total_event_deducted ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-center text-xs font-semibold text-slate-700">
                                {{ $member->eventParticipants->count() }} event
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-slate-400">
                                Tidak ada data member yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($participants->hasPages())
            <div class="border-t border-slate-100 px-6 py-4">
                {{ $participants->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

