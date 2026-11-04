@extends('layouts.app')

@section('title', 'Detail Event')
@section('subtitle', $event->title)

@php
    $hasCoordinates = $event->latitude !== null && $event->longitude !== null;
    $cleanLat = $hasCoordinates ? rtrim(rtrim((string) $event->latitude, '0'), '.') : null;
    $cleanLng = $hasCoordinates ? rtrim(rtrim((string) $event->longitude, '0'), '.') : null;
    $mapEmbedUrl = null;
    if (!empty($event->route_map_url) && str_starts_with($event->route_map_url, 'https://') && str_contains($event->route_map_url, '/maps/embed')) {
        $mapEmbedUrl = $event->route_map_url;
    } elseif ($hasCoordinates) {
        $mapEmbedUrl = 'https://www.google.com/maps?q=' . urlencode($cleanLat . ',' . $cleanLng) . '&output=embed';
    }
    $externalMapLink = $event->route_map_url ?: ($hasCoordinates ? 'https://www.google.com/maps?q=' . urlencode($cleanLat . ',' . $cleanLng) : null);
@endphp

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-header-title">Detail Event</h3>
                <span class="badge {{ $event->status === 'publish' ? 'badge-success' : ($event->status === 'draft' ? 'badge-secondary' : ($event->status === 'ongoing' ? 'badge-info' : ($event->status === 'completed' ? 'badge-indigo' : 'badge-danger'))) }}">
                    {{ ucfirst($event->status) }}
                </span>
            </div>
            <div class="card-body">
                <div class="mb-6 space-y-3">
@if($event->banner)
<img src="{{ \App\Helpers\ImageHelper::getUrl($event->banner) }}" alt="Banner {{ $event->title }}" class="w-full rounded-xl object-cover" style="max-height:240px">
@endif
@if($event->image)
<img src="{{ \App\Helpers\ImageHelper::getUrl($event->image) }}" alt="{{ $event->title }}" class="h-24 w-36 rounded-lg object-cover">
@endif
</div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">Category</span>
                        <p class="mt-1 text-sm font-medium text-gray-900 dark:text-slate-100">{{ $event->category->name ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">Start</span>
                        <p class="mt-1 text-sm font-medium text-gray-900 dark:text-slate-100">{{ $event->start_date->format('d/m/Y H:i') }}</p>
                    </div>
                    <div>
                        <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">End</span>
                        <p class="mt-1 text-sm font-medium text-gray-900 dark:text-slate-100">{{ $event->end_date->format('d/m/Y H:i') }}</p>
                    </div>
                    <div>
                        <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">Registration</span>
                        <p class="mt-1 text-sm font-medium text-gray-900 dark:text-slate-100">{{ $event->registration_start_date->format('d/m/Y') }} - {{ $event->registration_end_date->format('d/m/Y') }}</p>
                    </div>
                    <div>
                        <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">Location</span>
                        <p class="mt-1 text-sm font-medium text-gray-900 dark:text-slate-100">{{ $event->location ?? '-' }}</p>
                    </div>
                    <div>
                        <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">Quota</span>
                        <p class="mt-1 text-sm font-medium text-gray-900 dark:text-slate-100">{{ $event->quota ?? 'Unlimited' }} <span class="text-gray-500 dark:text-slate-400">({{ $event->remainingQuota() }} tersisa)</span></p>
                    </div>
                    <div>
                        <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">Price</span>
                        <p class="mt-1 text-sm font-medium text-gray-900 dark:text-slate-100">{{ $event->price ? 'Rp '.number_format($event->price, 0, ',', '.') : 'Gratis' }}</p>
                    </div>
                    <div>
                        <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">Free for members</span>
                        <p class="mt-1">
                            @if($event->is_free_for_members)
                                <span class="badge badge-success">Ya</span>
                            @else
                                <span class="badge badge-secondary">Tidak</span>
                            @endif
                        </p>
                    </div>
                </div>
                <hr class="my-6 border-gray-100 dark:border-slate-700/60">
                <div>
                    <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">Description</span>
                    <p class="mt-2 text-sm text-gray-700 leading-relaxed dark:text-slate-300">{{ $event->description ?? 'Tidak ada deskripsi.' }}</p>
                </div>
                <hr class="my-6 border-gray-100 dark:border-slate-700/60">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">Titik Lokasi & Alamat</span>
                        @if($externalMapLink)
                            <a href="{{ $externalMapLink }}" target="_blank" rel="noopener noreferrer" class="link text-xs font-semibold underline">
                                Buka di Google Maps ↗
                            </a>
                        @endif
                    </div>

                    @if($event->address)
                        <p class="text-sm text-gray-700 dark:text-slate-300">{{ $event->address }}</p>
                    @endif

                    @if($hasCoordinates)
                        <p class="text-xs text-gray-500 dark:text-slate-400">Koordinat: <span class="font-mono">{{ $cleanLat }}, {{ $cleanLng }}</span></p>
                    @elseif(!$event->address && !$externalMapLink)
                        <p class="text-sm text-gray-700 dark:text-slate-300">-</p>
                    @endif

                    @if($mapEmbedUrl)
                        <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                            <iframe
                                title="Peta titik lokasi {{ $event->title }}"
                                src="{{ $mapEmbedUrl }}"
                                class="h-60 w-full border-0"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                            ></iframe>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-header-title">Peserta Terdaftar</h3>
                <span class="badge badge-indigo">{{ $event->eventParticipants->count() }}</span>
            </div>
            <div class="p-0">
                @if($event->eventParticipants->count())
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead><tr><th class="px-4 py-3">Peserta</th><th class="px-4 py-3">No. Hash</th><th class="px-4 py-3">Komunitas</th><th class="px-4 py-3">Kontak Pendaftaran</th><th class="px-4 py-3">Kategori Lari</th><th class="px-4 py-3">Status</th></tr></thead>
                            <tbody>
                        @foreach($event->eventParticipants as $ep)
                        <tr class="border-t border-gray-100 dark:border-slate-700">
                            <td class="px-4 py-3">{{ $ep->participant->name ?? '#' . $ep->participant_id }}</td>
                            <td class="px-4 py-3">{{ $ep->hash_number ?? ($ep->participant?->user_id ? $ep->participant->hash_id : 'Umum') }}</td>
                            <td class="px-4 py-3">{{ $ep->community ?? ($ep->participant?->user_id ? 'SH3' : '-') }}</td>
                            <td class="px-4 py-3">{{ $ep->participant?->contact_email ?? $ep->participant?->email ?? '-' }}<br>{{ $ep->participant?->phone ?? '-' }}</td><td class="px-4 py-3">{{ $ep->run_category_name ?? '-' }}</td><td class="px-4 py-3"><span class="badge {{ $ep->payment_status === 'confirmed' ? 'badge-success' : 'badge-warning' }}">{{ $ep->payment_status }}</span></td>
                        </tr>
                        @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="empty-state py-8">
                        <svg class="empty-state-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                        <p class="empty-state-title">Belum ada peserta</p>
                    </div>
                @endif
            </div>
        </div>

        @if($event->schedules->count())
        <div class="card">
            <div class="card-header">
                <h3 class="card-header-title">Schedule</h3>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-slate-700/60">
                @foreach($event->schedules as $s)
                <div class="flex items-center gap-4 px-6 py-3.5">
                    <span class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-indigo-50 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ $s->start_time->format('H:i') }}</span>
                    <span class="text-sm text-gray-900 dark:text-slate-100">{{ $s->title }}</span>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>

<div class="mt-6 flex items-center gap-3">
    <a href="{{ route('admin.events.edit', $event->id) }}" class="btn btn-warning">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
        Edit
    </a>
    <a href="{{ route('admin.events.index') }}" class="btn btn-secondary">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Kembali
    </a>
</div>
@endsection
