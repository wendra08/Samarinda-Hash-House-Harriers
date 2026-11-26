@extends('layouts.app')

@php
    $hour = (int) now()->format('H');
    $greeting = match (true) {
        $hour < 11 => 'Selamat Pagi',
        $hour < 15 => 'Selamat Siang',
        $hour < 18 => 'Selamat Sore',
        default => 'Selamat Malam',
    };
    $processedPayments = max(0, (int) $stats['total_payments'] - (int) $stats['pending_payments']);
    $completionRate = (int) $stats['total_payments'] > 0
        ? (int) round(($processedPayments / (int) $stats['total_payments']) * 100)
        : 100;
    $ringCircumference = 276.46; // 2 * pi * 44
    $ringTargetOffset = round($ringCircumference * (1 - ($completionRate / 100)), 2);
@endphp

@section('title', $greeting . ', ' . (auth()->user()?->name ?? 'Admin'))
@section('subtitle', 'Overview aktivitas dan performa Samarinda Hash House Harriers')

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [['label' => 'Dashboard']]])
@endsection

@section('actions')
    <button type="button" class="btn btn-secondary btn-sm" @click="showToast('info', 'Info', 'Laporan sedang disiapkan')">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
        </svg>
        Export
    </button>
    <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
        </svg>
        Buat Event
    </a>
@endsection

@section('content')
{{-- Loading skeleton demo --}}
<div class="hidden" x-data="{ loading: false }">
    <div x-show="loading">
        @include('includes.skeletons', ['variant' => 'cards', 'count' => 4])
    </div>
</div>

{{-- Glassy Hero Banner & Agenda Card (V24 Showcase) --}}
<div class="mb-6 grid grid-cols-1 gap-5 lg:grid-cols-3">
    {{-- Hero Gradient Glass Card --}}
    <div class="hero-glass-card stagger-card relative overflow-hidden rounded-3xl p-6 text-white sm:p-7 lg:col-span-2" style="--stagger-delay: 40ms">
        <div class="hero-glass-glow" aria-hidden="true"></div>
        <div class="relative z-10 flex flex-col justify-between gap-6 sm:flex-row sm:items-center">
            <div class="max-w-xl space-y-4">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-semibold tracking-wide text-white backdrop-blur-md">
                    <span class="h-2 w-2 rounded-full bg-emerald-300 shadow-[0_0_8px_#6ee7b7]"></span>
                    SH3 Live Overview &middot; {{ now()->format('d M Y') }}
                </span>

                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                        Komunitas berjalan <em class="font-serif italic font-semibold text-amber-100">aktif</em> minggu ini
                    </h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-white/85">
                        Terdapat <strong class="font-bold text-white">{{ $stats['upcoming_events'] }}</strong> event mendatang dan <strong class="font-bold text-white">{{ $stats['pending_payments'] }}</strong> pembayaran menunggu konfirmasi admin.
                    </p>
                </div>

                {{-- Mini Glass Pills --}}
                <div class="grid grid-cols-3 gap-2.5 pt-1 sm:max-w-md">
                    <div class="rounded-2xl border border-white/20 bg-white/12 px-3.5 py-2.5 backdrop-blur-md">
                        <span class="block text-xl font-extrabold text-white" data-countup="{{ $stats['upcoming_events'] }}">0</span>
                        <span class="text-[11px] font-medium text-white/75">Upcoming</span>
                    </div>
                    <div class="rounded-2xl border border-white/20 bg-white/12 px-3.5 py-2.5 backdrop-blur-md">
                        <span class="block text-xl font-extrabold text-white" data-countup="{{ $stats['pending_payments'] }}">0</span>
                        <span class="text-[11px] font-medium text-white/75">Pending</span>
                    </div>
                    <div class="rounded-2xl border border-white/20 bg-white/12 px-3.5 py-2.5 backdrop-blur-md">
                        <span class="block text-xl font-extrabold text-white" data-countup="{{ $completionRate }}" data-suffix="%">0%</span>
                        <span class="text-[11px] font-medium text-white/75">Terverifikasi</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <a href="{{ route('admin.events.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-xs font-bold text-slate-900 shadow-md transition-transform duration-200 hover:-translate-y-0.5">
                        Lihat Event
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                    </a>
                    <a href="{{ route('admin.payments.index') }}" class="inline-flex items-center gap-1.5 rounded-full border border-white/30 bg-white/15 px-4 py-2 text-xs font-semibold text-white backdrop-blur-md transition-colors hover:bg-white/25">
                        Cek Pembayaran
                    </a>
                </div>
            </div>

            {{-- Animated Circular Progress Ring --}}
            <div class="relative mx-auto flex h-32 w-32 shrink-0 items-center justify-center sm:mx-0 sm:h-36 sm:w-36">
                <svg class="h-full w-full -rotate-90 drop-shadow-[0_4px_12px_rgba(0,0,0,0.12)]" viewBox="0 0 100 100">
                    <circle cx="50" cy="50" r="44" fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="8" />
                    <circle cx="50" cy="50" r="44" fill="none" stroke="#ffffff" stroke-width="8"
                            stroke-linecap="round"
                            stroke-dasharray="{{ $ringCircumference }}"
                            stroke-dashoffset="{{ $ringCircumference }}"
                            data-ring-offset="{{ $ringTargetOffset }}"
                            class="transition-[stroke-dashoffset] duration-1000 ease-out" />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                    <span class="text-2xl font-extrabold tracking-tight text-white" data-countup="{{ $completionRate }}" data-suffix="%">0%</span>
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-white/75">Tuntas</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Glassy Calendar & Quick Agenda Card --}}
    <div class="card stagger-card flex flex-col justify-between rounded-3xl p-6" style="--stagger-delay: 100ms">
        <div>
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-baseline gap-3">
                    <span class="text-4xl font-extrabold tracking-tight text-primary-700" data-countup="{{ (int) now()->format('d') }}">{{ now()->format('d') }}</span>
                    <div>
                        <p class="text-sm font-bold text-slate-900">{{ now()->translatedFormat('l') }}</p>
                        <p class="text-xs font-medium text-slate-500">{{ now()->translatedFormat('F Y') }}</p>
                    </div>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-primary-100/80 p-1.5 ring-1 ring-primary-300/50">
                    <img src="{{ asset('images/sh3logo.png') }}" alt="SH3" class="h-full w-full object-contain">
                </div>
            </div>

            <div class="mt-5 space-y-2.5">
                @forelse ($upcomingEvents->take(2) as $ev)
                    <a href="{{ route('admin.events.show', $ev->id) }}" class="flex items-center gap-3 rounded-2xl border border-white/80 bg-white/65 px-3.5 py-2.5 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-primary-300 hover:bg-white/90">
                        <span class="rounded-lg bg-primary-600/12 px-2 py-1 text-[11px] font-bold text-primary-800">
                            {{ $ev->start_date->format('d M') }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-bold text-slate-900">{{ $ev->title }}</p>
                            <p class="truncate text-[11px] text-slate-500">{{ $ev->location ?? 'Samarinda' }}</p>
                        </div>
                    </a>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300/70 bg-white/40 px-4 py-5 text-center text-xs text-slate-500">
                        Belum ada jadwal event terdekat.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="mt-4 flex items-center justify-between border-t border-slate-200/60 pt-3 text-xs">
            <span class="font-medium text-slate-500">Agenda Komunitas</span>
            <a href="{{ route('admin.events.create') }}" class="font-bold text-primary-700 hover:text-primary-800">+ Jadwalkan Event</a>
        </div>
    </div>
</div>

{{-- Statistik (4 Glassy Cards dengan Animasi Count-Up) --}}
<div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
    <div class="stat-card stagger-card" style="--stagger-delay: 150ms">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Total Events</p>
                <p class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900" data-countup="{{ $stats['total_events'] }}">0</p>
            </div>
            <div class="stat-icon bg-primary-100/85 text-primary-700 ring-1 ring-white/80">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                </svg>
            </div>
        </div>
        <div class="mt-4 flex items-center justify-between border-t border-slate-200/60 pt-3">
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.306a11.95 11.95 0 015.814-5.518l2.74-1.22m0 0l-5.94-2.281m5.94 2.28l-2.28 5.941"/></svg>
                <span data-countup="{{ $stats['upcoming_events'] }}">0</span> upcoming
            </span>
            <a href="{{ route('admin.events.index') }}" class="link inline-flex items-center gap-1 text-xs font-semibold">
                Lihat semua
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
            </a>
        </div>
    </div>

    <div class="stat-card stagger-card" style="--stagger-delay: 210ms">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Participants</p>
                <p class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900" data-countup="{{ $stats['total_participants'] }}">0</p>
            </div>
            <div class="stat-icon bg-emerald-100/85 text-emerald-700 ring-1 ring-white/80">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                </svg>
            </div>
        </div>
        <div class="mt-4 flex items-center justify-between border-t border-slate-200/60 pt-3">
            <span class="text-xs text-slate-500">Total terdaftar</span>
            <a href="{{ route('admin.participants.index') }}" class="link inline-flex items-center gap-1 text-xs font-semibold">
                Kelola
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
            </a>
        </div>
    </div>

    <div class="stat-card stat-card-featured stagger-card" style="--stagger-delay: 270ms">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-sm font-medium text-white/80">Payments</p>
                <p class="mt-2 text-3xl font-extrabold tracking-tight text-white" data-countup="{{ $stats['total_payments'] }}">0</p>
            </div>
            <div class="stat-icon bg-white/20 text-white ring-1 ring-white/30 backdrop-blur-md">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>
                </svg>
            </div>
        </div>
        <div class="mt-4 flex items-center justify-between border-t border-white/20 pt-3">
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-100">
                <span class="badge-dot bg-amber-200"></span>
                <span data-countup="{{ $stats['pending_payments'] }}">0</span> pending
            </span>
            <a href="{{ route('admin.payments.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-white hover:text-amber-100">
                Lihat
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
            </a>
        </div>
    </div>

    <div class="stat-card stagger-card" style="--stagger-delay: 330ms">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Users</p>
                <p class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900" data-countup="{{ $stats['total_users'] }}">0</p>
            </div>
            <div class="stat-icon bg-primary-100/85 text-primary-700 ring-1 ring-white/80">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
                </svg>
            </div>
        </div>
        <div class="mt-4 flex items-center justify-between border-t border-slate-200/60 pt-3">
            <span class="text-xs text-slate-500">Seluruh sistem</span>
            <a href="{{ route('admin.users.index') }}" class="link inline-flex items-center gap-1 text-xs font-semibold">
                Kelola
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
            </a>
        </div>
    </div>
</div>

<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
    {{-- Recent Activity --}}
    <div class="card lg:col-span-2">
        <div class="card-header">
            <div>
                <h3 class="card-header-title">Aktivitas Terbaru</h3>
                <p class="mt-0.5 text-xs text-slate-400">Pembaruan terbaru di seluruh sistem</p>
            </div>
            <span class="badge badge-secondary">Live</span>
        </div>
        <div class="card-body">
            <ol class="relative space-y-6 border-l border-slate-200 pl-6">
                @forelse ($recentActivity as $activity)
                    @php
                        $activityStyles = [
                            'payment_confirmed' => ['bg-emerald-100 text-emerald-700', 'M4.5 12.75l6 6 9-13.5'],
                            'payment' => ['bg-amber-100 text-amber-700', 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z'],
                            'event' => ['bg-primary-100 text-primary-700', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25'],
                            'participant' => ['bg-primary-100 text-primary-800', 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z'],
                            'membership' => ['bg-sky-100 text-sky-700', 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                            'attendance' => ['bg-emerald-100 text-emerald-700', 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z'],
                        ];
                        $style = $activityStyles[$activity['type']] ?? $activityStyles['payment'];
                    @endphp
                    <li class="relative">
                        <span class="absolute -left-[31px] flex h-5 w-5 items-center justify-center rounded-full ring-4 ring-white {{ $style[0] }}">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $style[1] }}"/></svg>
                        </span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-sm text-slate-700">{!! $activity['title'] !!}</p>
                            <span class="text-xs text-slate-400">{{ $activity['time'] ? $activity['time']->diffForHumans() : '' }}</span>
                        </div>
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $activity['description'] }}</p>
                    </li>
                @empty
                    <li class="text-sm text-slate-400">Belum ada aktivitas terbaru.</li>
                @endforelse
            </ol>
        </div>
    </div>

    {{-- Upcoming Events --}}
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="card-header-title">Upcoming Events</h3>
                <p class="mt-0.5 text-xs text-slate-400">Event yang akan datang</p>
            </div>
            <span class="badge badge-blue">{{ $stats['upcoming_events'] }} event</span>
        </div>
        <div class="card-body">
            @if ($stats['upcoming_events'] > 0)
                <p class="text-sm text-slate-600">
                    Ada <span class="font-semibold text-slate-900">{{ $stats['upcoming_events'] }}</span> event terjadwal.
                </p>
                <div class="mt-4 space-y-3">
                    @forelse ($upcomingEvents as $event)
                        <a href="{{ route('admin.events.show', $event->id) }}" class="flex items-center gap-3 rounded-xl border border-slate-200/80 p-3 transition-colors duration-150 hover:border-primary-300 hover:bg-primary-50/50">
                            <div class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-xl bg-primary-100/80 text-primary-800">
                                <span class="text-[10px] font-semibold uppercase leading-none">{{ $event->start_date->format('M') }}</span>
                                <span class="text-base font-bold leading-tight">{{ $event->start_date->format('d') }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $event->title }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $event->location ?? 'Lokasi belum diatur' }}</p>
                            </div>
                            <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </a>
                    @empty
                        <p class="text-sm text-slate-400">Tidak ada event yang akan datang.</p>
                    @endforelse
                </div>
            @else
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                        </svg>
                    </div>
                    <p class="empty-state-title">Belum ada event</p>
                    <p class="empty-state-text">Jadwalkan event pertama Anda untuk memulai.</p>
                    <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm mt-4">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Buat Event
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
