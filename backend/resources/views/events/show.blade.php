@extends('layouts.app')

@section('title', 'Pratinjau & Detail Event')
@section('subtitle', $event->title)

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [
        ['label' => 'Events', 'url' => route('admin.events.index')],
        ['label' => $event->title],
    ]])
@endsection

@php
    $isMajorEvent = strcasecmp(trim((string) ($event->category?->name ?? '')), 'Major Events') === 0;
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

    $bannerUrl = $event->banner ? \App\Helpers\ImageHelper::getUrl($event->banner) : null;
    $imageUrl = $event->image ? \App\Helpers\ImageHelper::getUrl($event->image) : null;
    $logoUrl = $event->event_logo ? \App\Helpers\ImageHelper::getUrl($event->event_logo) : null;
    $rundownPdfUrl = $event->rundown_pdf ? \App\Helpers\ImageHelper::getUrl($event->rundown_pdf) : null;
    $coverPreviewUrl = $bannerUrl ?: ($imageUrl ?: ($logoUrl ?: null));

    $generalPrice = (float) ($event->price ?? 0);
    $effectiveMemberPrice = $event->member_price !== null ? (float) $event->member_price : $generalPrice;
    $runCategories = is_array($event->run_categories) ? $event->run_categories : [];
    $keyPoints = is_array($event->key_points) ? array_values(array_filter($event->key_points, fn ($p) => is_string($p) && trim($p) !== '')) : [];

    $registeredCount = $event->eventParticipants->whereIn('payment_status', ['pending', 'confirmed'])->count();
    $remainingQuota = $event->quota ? max(0, (int) $event->quota - $registeredCount) : null;
    $quotaPercent = ($event->quota && $event->quota > 0) ? min(100, round(($registeredCount / $event->quota) * 100)) : 0;

    $checklist = [
        [
            'label' => 'Banner / Sampul Kartu',
            'ok' => (bool) ($event->banner || $event->image),
            'note' => $event->banner ? 'Banner terpasang' : ($event->image ? 'Menggunakan gambar detail' : 'Belum diunggah'),
        ],
        [
            'label' => 'Lokasi & Peta Titik Kumpul',
            'ok' => (bool) ($event->location && ($hasCoordinates || $event->route_map_url)),
            'note' => ($hasCoordinates || $event->route_map_url) ? 'Titik peta siap ditampilkan' : 'Koordinat/link peta belum diisi',
        ],
        [
            'label' => 'Deskripsi & Informasi Acara',
            'ok' => !empty(trim((string) $event->description)),
            'note' => !empty(trim((string) $event->description)) ? 'Deskripsi sudah terisi' : 'Deskripsi masih kosong',
        ],
        [
            'label' => $isMajorEvent ? 'Harga Umum & Harga Membership' : 'Skema Harga & E-Wallet Member',
            'ok' => $isMajorEvent ? ($event->price !== null && $event->member_price !== null) : ($event->price !== null),
            'note' => $isMajorEvent
                ? ('Umum: Rp ' . number_format($generalPrice, 0, ',', '.') . ' | Member: Rp ' . number_format($effectiveMemberPrice, 0, ',', '.'))
                : ('Umum: Rp ' . number_format($generalPrice, 0, ',', '.') . ' | Member: Potong E-Wallet'),
        ],
    ];

    if ($isMajorEvent) {
        $checklist[] = [
            'label' => 'Kategori Lari Major Event',
            'ok' => count($runCategories) > 0,
            'note' => count($runCategories) > 0 ? (count($runCategories) . ' kategori lari tersedia') : 'Belum ada kategori lari',
        ];
        $checklist[] = [
            'label' => 'Logo Acara / Rundown PDF',
            'ok' => (bool) ($event->event_logo || $event->rundown_pdf || $event->schedules->count() > 0),
            'note' => ($event->event_logo ? 'Logo ada' : 'Tanpa logo') . ' · ' . ($event->rundown_pdf ? 'PDF Rundown ada' : ($event->schedules->count() . ' jadwal manual')),
        ];
        $checklist[] = [
            'label' => 'Rekening Pembayaran Event',
            'ok' => (bool) ($event->payment_bank_name && $event->payment_account_number),
            'note' => ($event->payment_bank_name && $event->payment_account_number)
                ? ($event->payment_bank_name . ' · ' . $event->payment_account_number . ($event->payment_account_holder ? ' (a.n. ' . $event->payment_account_holder . ')' : ''))
                : 'Default SH3 (Bank Mandiri · 14800 8784 6666)',
        ];
    }
@endphp

@section('content')
<style>
    /* Scoped Admin Preview Layout Styles (independent of Vite Tailwind rebuilds) */
    .evp-banner {
        border: 2px solid #f59e0b;
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 45%, #ffffff 100%);
        border-radius: 16px;
        padding: 20px 24px;
        box-shadow: 0 2px 10px rgba(28, 26, 20, 0.05);
    }
    .evp-banner-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }
    .evp-checklist-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px solid rgba(217, 119, 6, 0.25);
    }
    .evp-check-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: rgba(255, 255, 255, 0.92);
        border: 1px solid #d6c8b0;
        border-radius: 12px;
        padding: 10px 14px;
    }
    .evp-check-item.is-ok { border-color: #6ee7b7; }
    .evp-check-icon {
        width: 22px;
        height: 22px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
        flex-shrink: 0;
    }
    .evp-check-icon.ok { background: #d1fae5; color: #047857; }
    .evp-check-icon.warn { background: #fef3c7; color: #b45309; }

    .evp-tabs {
        display: inline-flex;
        gap: 6px;
        background: #f3ece0;
        padding: 5px;
        border-radius: 12px;
        border: 1px solid #e7decb;
    }
    .evp-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
        color: #564e3c;
        background: transparent;
        border: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .evp-tab-btn.active {
        background: #ffffff;
        color: #1c1a14;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }

    .evp-top-grid {
        display: grid;
        grid-template-columns: 380px minmax(0, 1fr);
        gap: 24px;
        align-items: start;
    }
    .evp-catalog-card {
        background: #fffdf8;
        border: 1px solid #d6c8b0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 14px rgba(28, 26, 20, 0.07);
    }
    .evp-catalog-cover {
        position: relative;
        width: 100%;
        height: 215px;
        background: #e7decb;
        overflow: hidden;
    }
    .evp-catalog-cover img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .evp-date-badge {
        position: absolute;
        top: 12px;
        left: 12px;
        background: rgba(255, 253, 248, 0.96);
        border: 1px solid rgba(138, 90, 30, 0.25);
        border-radius: 12px;
        padding: 6px 10px;
        text-align: center;
        min-width: 54px;
        line-height: 1.1;
        box-shadow: 0 2px 6px rgba(0,0,0,0.12);
    }
    .evp-price-pill {
        position: absolute;
        top: 12px;
        right: 12px;
        background: rgba(255, 253, 248, 0.96);
        color: #1c1a14;
        border: 1px solid rgba(138, 90, 30, 0.25);
        border-radius: 999px;
        padding: 5px 12px;
        font-size: 12px;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(0,0,0,0.12);
    }
    .evp-cat-pill {
        position: absolute;
        bottom: 12px;
        left: 12px;
        background: rgba(22, 33, 26, 0.85);
        color: #fffdf8;
        border-radius: 6px;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .evp-price-compare {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
    .evp-media-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-top: 12px;
    }
    .evp-media-box {
        border: 1px solid #e7decb;
        border-radius: 12px;
        padding: 12px;
        background: #faf6ef;
    }
    .evp-media-box img {
        width: 100%;
        height: 96px;
        object-fit: cover;
        border-radius: 8px;
        margin-top: 8px;
        display: block;
        background: #ffffff;
    }

    /* Authentic Major Event Frontend Preview Styles (from frontend major-event.css) */
    .major-site {
        --paper: #f4efe1;
        --paper-alt: #ece4cf;
        --ink: #16211a;
        --brown: #8a5a1e;
        --gold: #f4c430;
        --line: #d9cfae;
        background: var(--paper);
        color: var(--ink);
        font-family: 'Inter', Arial, sans-serif;
        line-height: 1.6;
        border: 1px solid var(--line);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 6px 24px rgba(22, 33, 26, 0.08);
    }
    :root[data-theme="canopy"] .major-site {
        --paper: #e6f0ec;
        --paper-alt: #d8e6df;
        --ink: #10211a;
        --brown: #1f6f54;
        --gold: #c85a17;
        --line: #b6ccbf;
    }
    .major-site * { box-sizing: border-box; }
    .major-site h1, .major-site h2, .major-site h3 {
        font-family: Georgia, serif;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--ink);
        margin-top: 0;
    }
    .major-site h1 { font-size: clamp(28px, 3.6vw, 44px); line-height: 1.12; margin-bottom: 14px; }
    .major-site h1 em { font-style: italic; color: var(--brown); font-weight: 600; }
    .major-site h2 { font-size: clamp(22px, 2.5vw, 32px); line-height: 1.2; margin-bottom: 16px; }
    .major-site h3 { font-size: 20px; margin-bottom: 10px; }
    .major-wrap { max-width: 1080px; margin: 0 auto; padding: 0 28px; }
    .major-hero {
        padding: 48px 0 56px;
        background: radial-gradient(circle at 85% 15%, rgba(244, 196, 48, 0.22), transparent 45%), var(--paper);
        border-bottom: 1px solid var(--line);
    }
    .major-hero-grid {
        display: grid;
        grid-template-columns: 1.15fr 0.85fr;
        gap: 40px;
        align-items: center;
    }
    .major-eyebrow {
        color: var(--brown);
        font-size: 12px;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        font-weight: 700;
        margin: 0 0 8px;
    }
    .major-lede { font-size: 16px; color: #3c4a41; max-width: 52ch; margin: 12px 0; }
    .major-meta { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 18px; font-size: 13px; font-weight: 600; color: var(--brown); }
    .major-poster {
        width: 100%;
        max-height: 340px;
        object-fit: contain;
        border-radius: 12px;
        background: rgba(255, 253, 247, 0.7);
        border: 1px solid var(--line);
        padding: 12px;
    }
    .major-section { padding: 48px 0; border-bottom: 1px solid var(--line); }
    .major-section.alt { background: var(--paper-alt); }
    .major-two-col {
        display: grid;
        grid-template-columns: 1.15fr 0.85fr;
        gap: 28px;
        margin-top: 20px;
        align-items: start;
    }
    .major-description { white-space: pre-line; font-size: 15px; color: #2b372f; margin: 0; }
    .major-panel {
        background: #fffdf7;
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 24px;
        overflow-wrap: anywhere;
    }
    .major-run-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
        margin: 24px 0;
    }
    .major-run-card {
        display: flex;
        flex-direction: column;
        background: #fffdf7;
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 24px;
    }
    .major-run-card.featured {
        border: 2px solid var(--brown);
        box-shadow: 0 6px 18px rgba(138, 90, 30, 0.12);
    }
    .major-run-card h3 { font-size: 26px; color: var(--brown); margin: 0 0 4px; }
    .major-run-card strong { font-size: 13px; color: #4b554e; }
    .major-run-card ul { list-style: none; padding: 0; margin: 18px 0 0; flex: 1; }
    .major-run-card li { padding: 8px 0; border-bottom: 1px solid var(--line); font-size: 13.5px; color: #2b372f; }
    .major-run-card li:last-child { border-bottom: 0; }
    .major-price-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
        background: #fffdf7;
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 20px 24px;
        margin-top: 20px;
    }
    .major-price-summary span { display: block; font-size: 12px; color: #5c655c; font-weight: 600; text-transform: uppercase; }
    .major-price-summary strong { display: block; color: var(--brown); font-size: 22px; margin-top: 4px; font-family: Georgia, serif; }
    .major-route-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 28px;
        align-items: start;
    }
    .major-route-stats {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin: 22px 0;
    }
    .major-route-stats > div {
        border-top: 2px solid var(--line);
        padding-top: 12px;
    }
    .major-route-stats strong {
        display: block;
        font-family: Georgia, serif;
        font-size: 22px;
        color: var(--ink);
    }
    .major-route-stats span {
        display: block;
        font-size: 12px;
        color: #5c655c;
        margin-top: 4px;
    }
    .major-map {
        width: 100%;
        height: 360px;
        border: 1px solid var(--line);
        border-radius: 10px;
        display: block;
    }

    @media (max-width: 960px) {
        .evp-checklist-grid,
        .evp-top-grid,
        .evp-price-compare,
        .evp-media-grid,
        .major-hero-grid,
        .major-two-col,
        .major-run-grid,
        .major-price-summary,
        .major-route-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div x-data="{ activeTab: 'preview' }" class="space-y-6">

    {{-- Top Status & Action Banner --}}
    @if($event->status === 'draft')
        <div class="evp-banner">
            <div class="evp-banner-top">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge badge-warning">DRAFT — BELUM DIPUBLIKASIKAN</span>
                        <span class="badge badge-secondary">{{ $isMajorEvent ? 'Major Event' : 'Event Reguler / Mingguan' }}</span>
                    </div>
                    <h2 class="mt-2 text-lg font-bold text-slate-900">
                        Pratinjau Kesiapan Event Sebelum Publish
                    </h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Periksa simulasi kartu katalog, tampilan halaman peserta, skema 2 harga, dan titik peta di bawah ini. Jika sudah sesuai, klik <strong>Publikasikan Sekarang</strong>.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.events.edit', $event->id) }}" class="btn btn-secondary">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Edit Kembali
                    </a>
                    <form action="{{ route('admin.events.publish', $event->id) }}" method="POST" onsubmit="return confirm('Publikasikan event ini sekarang agar tampil di website dan aplikasi peserta?');">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="btn btn-success">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Publikasikan Sekarang
                        </button>
                    </form>
                </div>
            </div>

            <div class="evp-checklist-grid">
                @foreach($checklist as $item)
                    <div class="evp-check-item {{ $item['ok'] ? 'is-ok' : '' }}">
                        <span class="evp-check-icon {{ $item['ok'] ? 'ok' : 'warn' }}">
                            {{ $item['ok'] ? '✓' : '!' }}
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900">{{ $item['label'] }}</p>
                            <p class="text-xs text-slate-500 truncate">{{ $item['note'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-header">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="badge {{ $event->status === 'publish' ? 'badge-success' : ($event->status === 'ongoing' ? 'badge-info' : ($event->status === 'completed' ? 'badge-indigo' : 'badge-danger')) }}">
                        Status: {{ strtoupper($event->status) }}
                    </span>
                    <span class="text-sm text-slate-600">
                        Kategori: <strong>{{ $event->category->name ?? '-' }}</strong> · Pendaftar: <strong>{{ $event->eventParticipants->count() }} peserta</strong>
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.events.edit', $event->id) }}" class="btn btn-warning btn-sm">Edit Event</a>
                    @if($event->status === 'publish')
                        <form action="{{ route('admin.events.cancel', $event->id) }}" method="POST" onsubmit="return confirm('Batalkan event ini?');">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm">Batalkan Event</button>
                        </form>
                    @endif
                    <a href="{{ route('admin.events.index') }}" class="btn btn-secondary btn-sm">Kembali ke Daftar</a>
                </div>
            </div>
        </div>
    @endif

    {{-- Tab Switcher --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="evp-tabs">
            <button type="button" @click="activeTab = 'preview'" :class="activeTab === 'preview' ? 'active' : ''" class="evp-tab-btn">
                👁️ Pratinjau Tampilan Peserta (UI/UX)
            </button>
            <button type="button" @click="activeTab = 'data'" :class="activeTab === 'data' ? 'active' : ''" class="evp-tab-btn">
                📋 Data Teknis & Peserta Terdaftar ({{ $event->eventParticipants->count() }})
            </button>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 1: PRATINJAU TAMPILAN PESERTA (UI/UX SIMULATION)                  --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'preview'" class="space-y-6">

        {{-- Top Row: Simulated Event Card + Media & Price Overview --}}
        <div class="evp-top-grid">
            {{-- Left: Simulated EventCard --}}
            <div>
                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                    1. Tampilan Kartu di Beranda / Daftar Event
                </p>
                <div class="evp-catalog-card">
                    <div class="evp-catalog-cover">
                        @if($coverPreviewUrl)
                            <img src="{{ $coverPreviewUrl }}" alt="{{ $event->title }}">
                        @else
                            <div class="flex h-full w-full items-center justify-center text-xs text-slate-500">
                                Belum ada gambar sampul
                            </div>
                        @endif
                        <div class="evp-date-badge">
                            <div class="text-[10px] font-bold uppercase text-amber-800">{{ $event->start_date->translatedFormat('D') }}</div>
                            <div class="text-lg font-extrabold text-slate-900">{{ $event->start_date->format('d') }}</div>
                            <div class="text-[10px] font-semibold uppercase text-slate-500">{{ $event->start_date->translatedFormat('M') }}</div>
                        </div>
                        <div class="evp-price-pill">
                            {{ $generalPrice > 0 ? 'Rp ' . number_format($generalPrice, 0, ',', '.') : 'Gratis' }}
                        </div>
                        <div class="evp-cat-pill">
                            {{ $event->category->name ?? 'Event' }}
                        </div>
                    </div>
                    <div class="p-5">
                        <h3 class="text-lg font-bold text-slate-900">{{ $event->title }}</h3>
                        <p class="mt-1.5 text-xs text-slate-600 line-clamp-2">
                            {{ $event->description ?: 'Belum ada deskripsi singkat.' }}
                        </p>
                        <div class="mt-4 space-y-1.5 border-t border-slate-200 pt-3 text-xs text-slate-700">
                            <div><strong>Jadwal:</strong> {{ $event->start_date->format('d M Y, H:i') }} - {{ $event->end_date->format('H:i') }} WITA</div>
                            <div><strong>Lokasi:</strong> {{ $event->location ?: '-' }}</div>
                            <div>
                                <strong>Tarif Member:</strong>
                                @if($isMajorEvent)
                                    <span class="font-bold text-emerald-700">{{ $effectiveMemberPrice > 0 ? 'Rp ' . number_format($effectiveMemberPrice, 0, ',', '.') : 'Gratis' }}</span>
                                @else
                                    <span class="font-bold text-emerald-700">Potong Saldo E-Wallet</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right: Price Comparison + Media Assets --}}
            <div class="space-y-4">
                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                    2. Ringkasan 2 Skema Harga & File Media Terunggah
                </p>
                <div class="evp-price-compare">
                    <div class="card">
                        <div class="card-body">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Harga Peserta Umum</span>
                            <p class="mt-1 text-2xl font-bold text-slate-900">
                                {{ $generalPrice > 0 ? 'Rp ' . number_format($generalPrice, 0, ',', '.') : 'GRATIS' }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">Tarif pendaftaran peserta umum / non-member.</p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700">
                                {{ $isMajorEvent ? 'Harga Khusus Membership (Major Event)' : 'Skema Member Aktif SH3 (Event Biasa)' }}
                            </span>
                            @if($isMajorEvent)
                                <p class="mt-1 text-2xl font-bold text-emerald-700">
                                    {{ $effectiveMemberPrice > 0 ? 'Rp ' . number_format($effectiveMemberPrice, 0, ',', '.') : 'GRATIS' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $event->member_price !== null ? 'Menggunakan tarif khusus member_price.' : 'Mengikuti harga umum.' }}
                                </p>
                            @else
                                <p class="mt-1 text-xl font-bold text-emerald-700">Potong Saldo E-Wallet</p>
                                <p class="mt-1 text-xs text-slate-500">Ditanggung otomatis dari potongan saldo E-Wallet mingguan.</p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="flex items-center justify-between">
                            <h4 class="text-sm font-bold text-slate-900">Aset Gambar & Dokumen Event</h4>
                            <a href="{{ route('admin.events.edit', $event->id) }}" class="text-xs font-semibold text-primary-700 hover:underline">Ubah Aset →</a>
                        </div>
                        <div class="evp-price-compare" style="margin-top: 12px;">
                            <div class="evp-media-box">
                                <span class="text-xs font-semibold text-slate-700">Banner Sampul (Kartu Event)</span>
                                @if($bannerUrl)
                                    <img src="{{ $bannerUrl }}" alt="Banner">
                                @else
                                    <div class="mt-2 flex h-24 items-center justify-center rounded-lg bg-white text-xs text-slate-400">Belum diunggah</div>
                                @endif
                            </div>
                            @if($isMajorEvent)
                                <div class="evp-media-box">
                                    <span class="text-xs font-semibold text-slate-700">Logo Acara & Rundown PDF</span>
                                    @if($logoUrl)
                                        <img src="{{ $logoUrl }}" alt="Logo Acara" style="object-fit: contain; padding: 6px;">
                                    @else
                                        <div class="mt-2 flex h-20 items-center justify-center rounded-lg bg-white text-xs text-slate-400">Logo kosong</div>
                                    @endif
                                    <div class="mt-2">
                                        @if($rundownPdfUrl)
                                            <a href="{{ $rundownPdfUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-emerald-700 underline">
                                                📄 Lihat Rundown PDF ↗
                                            </a>
                                        @else
                                            <span class="text-[11px] text-slate-400">PDF belum diunggah</span>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="evp-media-box">
                                    <span class="text-xs font-semibold text-slate-700">Gambar Panduan Titik Kumpul</span>
                                    @if($imageUrl)
                                        <img src="{{ $imageUrl }}" alt="Gambar Detail">
                                    @else
                                        <div class="mt-2 flex h-24 items-center justify-center rounded-lg bg-white text-xs text-slate-400">Belum diunggah</div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bottom Row: Authentic Full-Page Frontend Simulation --}}
        <div>
            <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">
                3. Simulasi Halaman Detail Peserta ({{ $isMajorEvent ? 'Tampilan Asli Halaman Major Event' : 'Tampilan Halaman Event Reguler' }})
            </p>

            @if($isMajorEvent)
                {{-- AUTHENTIC MAJOR EVENT PAGE SIMULATION --}}
                <div class="major-site">
                    <section class="major-hero">
                        <div class="major-wrap major-hero-grid">
                            <div>
                                <p class="major-eyebrow">On-On · Samarinda, Kalimantan Timur</p>
                                <h1>{{ $event->title }}<br><em>Berlari, bersama, kembali ke alam.</em></h1>
                                <p class="major-lede">Terbuka untuk keluarga besar SH3 dan peserta umum. Bergabunglah dalam pengalaman lari dan kebersamaan di alam terbuka.</p>
                                <div class="major-meta">
                                    <span>📅 {{ $event->start_date->translatedFormat('d F Y, H:i') }} WITA</span>
                                    <span>📍 {{ $event->location ?: 'Lokasi akan diumumkan' }}</span>
                                </div>
                            </div>
                            <div>
                                @if($logoUrl || $bannerUrl || $imageUrl)
                                    <img class="major-poster" src="{{ $logoUrl ?: ($bannerUrl ?: $imageUrl) }}" alt="{{ $event->title }}">
                                @else
                                    <div class="major-panel text-center text-sm">Poster / Logo Belum Diunggah</div>
                                @endif
                            </div>
                        </div>
                    </section>

                    <section class="major-section">
                        <div class="major-wrap">
                            <p class="major-eyebrow">Tentang Acara</p>
                            <h2>Bukan sekadar lari.</h2>
                            <div class="major-two-col">
                                <p class="major-description">{{ $event->description ?: 'Berlari, bertemu teman, dan merayakan kebersamaan bersama Samarinda Hash House Harriers.' }}</p>
                                <aside class="major-panel">
                                    <h3>On-On, untuk semua.</h3>
                                    <p class="text-sm text-slate-600">Sudah punya akun SH3? Masuk dan gunakan data peserta yang sudah tersimpan. Peserta umum dapat mengikuti alur pendaftaran di bawah.</p>
                                    @if(count($keyPoints) > 0)
                                        <ul class="mt-3 space-y-1.5 pl-4 text-sm">
                                            @foreach($keyPoints as $point)
                                                <li>{{ $point }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </aside>
                            </div>
                        </div>
                    </section>

                    <section class="major-section alt">
                        <div class="major-wrap">
                            <p class="major-eyebrow">Kategori Lari</p>
                            <h2>Pilih langkah dan tantanganmu.</h2>
                            <p class="text-sm">Satu biaya registrasi untuk semua kategori. Pilih kategori lari saat mengisi formulir pendaftaran.</p>

                            @if(count($runCategories) > 0)
                                <div class="major-run-grid">
                                    @foreach($runCategories as $index => $category)
                                        <article class="{{ $index === 1 ? 'major-run-card featured' : 'major-run-card' }}">
                                            <h3>{{ $category['name'] ?? '-' }}</h3>
                                            <strong>{{ $category['subtitle'] ?? '' }}</strong>
                                            <ul>
                                                @foreach(array_filter(explode("\n", (string) ($category['description'] ?? ''))) as $line)
                                                    <li>{{ trim($line) }}</li>
                                                @endforeach
                                            </ul>
                                        </article>
                                    @endforeach
                                </div>
                            @else
                                <div class="major-panel mt-4 text-sm">Kategori lari belum ditambahkan.</div>
                            @endif

                            <div class="major-price-summary">
                                <div>
                                    <span>Peserta Umum</span>
                                    <strong>{{ $generalPrice > 0 ? 'Rp ' . number_format($generalPrice, 0, ',', '.') : 'Gratis' }}</strong>
                                </div>
                                <div>
                                    <span>Peserta SH3 (Membership)</span>
                                    <strong>{{ $effectiveMemberPrice > 0 ? 'Rp ' . number_format($effectiveMemberPrice, 0, ',', '.') : 'Gratis' }}</strong>
                                </div>
                                <div>
                                    <span>Kuota Peserta</span>
                                    <strong>{{ $event->quota ? ($remainingQuota . ' tempat tersisa dari ' . $event->quota) : 'Tanpa batas kuota' }}</strong>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="major-section">
                        <div class="major-wrap">
                            <p class="major-eyebrow">Rundown & Catatan</p>
                            <h2>Susunan hari-H.</h2>
                            <div class="major-two-col">
                                <div class="major-panel">
                                    <h3>Dokumen Rundown</h3>
                                    @if($rundownPdfUrl)
                                        <p class="text-sm">File PDF rundown sudah terpasang dan dapat dibuka oleh peserta:</p>
                                        <a href="{{ $rundownPdfUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary mt-2">
                                            📄 Buka Rundown PDF ↗
                                        </a>
                                    @elseif($event->schedules->count())
                                        <div class="space-y-2">
                                            @foreach($event->schedules as $s)
                                                <div class="border-b border-slate-200 pb-2 text-sm">
                                                    <strong>{{ $s->start_time->format('H:i') }}</strong> — {{ $s->title }}
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-sm text-slate-500">Rundown terperinci akan diumumkan panitia.</p>
                                    @endif
                                </div>

                                <div class="major-panel">
                                    <h3>Catatan Peserta & Panitia</h3>
                                    <p class="major-description">{{ $event->participant_notes ?: 'Tidak ada catatan khusus.' }}</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="major-section alt" style="border-bottom: 0;">
                        <div class="major-wrap">
                            <p class="major-eyebrow">Rute</p>
                            <h2>{{ $event->route_title ?: ($event->location ?: 'Lokasi acara') }}</h2>
                            <div class="major-panel major-route-grid">
                                <div>
                                    <p class="major-description">{{ $event->route_description ?: 'Informasi rute akan diumumkan panitia.' }}</p>
                                    @if($event->address)
                                        <p class="mt-3 text-xs text-slate-600"><strong>Detail Alamat:</strong> {{ $event->address }}</p>
                                    @endif
                                    <div class="major-route-stats">
                                        <div>
                                            <strong>{{ $event->route_elevation !== null ? '+' . $event->route_elevation . 'm' : '-' }}</strong>
                                            <span>Elevasi gain</span>
                                        </div>
                                        <div>
                                            <strong>{{ $event->route_water_stations !== null ? $event->route_water_stations : '-' }}</strong>
                                            <span>Water station</span>
                                        </div>
                                        <div>
                                            <strong>{{ $event->route_surface ?: '-' }}</strong>
                                            <span>Jenis permukaan</span>
                                        </div>
                                        <div>
                                            <strong>{{ $event->route_gpx_note ?: '-' }}</strong>
                                            <span>Info GPX</span>
                                        </div>
                                    </div>
                                    @if($externalMapLink)
                                        <a href="{{ $externalMapLink }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                                            Buka di Google Maps ↗
                                        </a>
                                    @endif
                                </div>
                                <div>
                                    @if($mapEmbedUrl)
                                        <iframe
                                            class="major-map"
                                            src="{{ $mapEmbedUrl }}"
                                            title="Peta {{ $event->location ?: $event->title }}"
                                            loading="lazy"
                                            referrerpolicy="no-referrer-when-downgrade"
                                            allowfullscreen
                                        ></iframe>
                                    @else
                                        <div class="flex h-64 items-center justify-center rounded-lg border border-dashed border-slate-300 text-sm text-slate-500">
                                            Titik peta belum ditentukan.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            @else
                {{-- REGULAR EVENT SIMULATION --}}
                <div class="major-site">
                    <section class="major-section" style="border-bottom: 0;">
                        <div class="major-wrap major-route-grid">
                            <div class="space-y-4">
                                @if($coverPreviewUrl)
                                    <img src="{{ $coverPreviewUrl }}" alt="{{ $event->title }}" class="w-full rounded-xl object-cover" style="max-height: 300px;">
                                @endif
                                <p class="major-eyebrow">{{ $event->category->name ?? 'Weekly Run' }}</p>
                                <h2>{{ $event->title }}</h2>
                                <p class="major-description">{{ $event->description ?: 'Belum ada deskripsi untuk event ini.' }}</p>

                                @if($event->address || ($imageUrl && $imageUrl !== $bannerUrl))
                                    <div class="major-panel" style="margin-top: 16px;">
                                        <h3>Lokasi & Panduan Titik Kumpul</h3>
                                        @if($event->address)
                                            <p class="text-sm text-slate-700">{{ $event->address }}</p>
                                        @endif
                                        @if($imageUrl)
                                            <img src="{{ $imageUrl }}" alt="Panduan Titik Kumpul" class="mt-3 rounded-lg object-contain" style="max-height: 220px; width: auto;">
                                            <span class="mt-1 block text-xs text-slate-500">Panduan Titik Kumpul</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="space-y-4">
                                <div class="major-panel">
                                    <p class="major-eyebrow">Biaya Registrasi Run</p>
                                    <h3 class="text-2xl font-bold">
                                        {{ $generalPrice > 0 ? 'Rp ' . number_format($generalPrice, 0, ',', '.') . ' / peserta umum' : 'GRATIS' }}
                                    </h3>
                                    <p class="mt-2 text-sm font-semibold text-emerald-700">
                                        ✨ Member Aktif SH3: Potong Saldo E-Wallet
                                    </p>
                                    <div class="mt-4 space-y-2 border-t border-slate-200 pt-3 text-sm">
                                        <div><strong>Mulai:</strong> {{ $event->start_date->format('d M Y, H:i') }} WITA</div>
                                        <div><strong>Selesai:</strong> {{ $event->end_date->format('d M Y, H:i') }} WITA</div>
                                        <div><strong>Pendaftaran:</strong> {{ $event->registration_start_date->format('d/m/Y') }} - {{ $event->registration_end_date->format('d/m/Y') }}</div>
                                        <div><strong>Kuota:</strong> {{ $event->quota ? ($remainingQuota . ' dari ' . $event->quota . ' tersisa') : 'Tanpa batas' }}</div>
                                        <div><strong>Lokasi:</strong> {{ $event->location ?: '-' }}</div>
                                    </div>
                                </div>
                                @if($mapEmbedUrl)
                                    <iframe
                                        class="major-map"
                                        style="height: 260px;"
                                        src="{{ $mapEmbedUrl }}"
                                        title="Peta {{ $event->location ?: $event->title }}"
                                        loading="lazy"
                                        referrerpolicy="no-referrer-when-downgrade"
                                    ></iframe>
                                @endif
                            </div>
                        </div>
                    </section>
                </div>
            @endif
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- TAB 2: DATA TEKNIS & PESERTA TERDAFTAR                                --}}
    {{-- ===================================================================== --}}
    <div x-show="activeTab === 'data'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-header-title">Detail Event</h3>
                    <span class="badge {{ $event->status === 'publish' ? 'badge-success' : ($event->status === 'draft' ? 'badge-secondary' : ($event->status === 'ongoing' ? 'badge-info' : ($event->status === 'completed' ? 'badge-indigo' : 'badge-danger'))) }}">
                        {{ ucfirst($event->status) }}
                    </span>
                </div>
                <div class="card-body">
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
                            <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">Harga Umum</span>
                            <p class="mt-1 text-sm font-medium text-gray-900 dark:text-slate-100">{{ $event->price ? 'Rp '.number_format($event->price, 0, ',', '.') : 'Gratis' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-medium uppercase tracking-wider text-gray-400 dark:text-slate-500">Tarif Membership</span>
                            <p class="mt-1 text-sm font-medium text-gray-900 dark:text-slate-100">
                                @if($isMajorEvent)
                                    {{ $effectiveMemberPrice ? 'Rp '.number_format($effectiveMemberPrice, 0, ',', '.') : 'Gratis' }}
                                @else
                                    <span class="badge badge-success">Potong Saldo E-Wallet</span>
                                @endif
                            </p>
                        </div>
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
                                    <td class="px-4 py-3">{{ $ep->participant?->contact_email ?? $ep->participant?->email ?? '-' }}<br>{{ $ep->participant?->phone ?? '-' }}</td>
                                    <td class="px-4 py-3">{{ $ep->run_category_name ?? '-' }}</td>
                                    <td class="px-4 py-3"><span class="badge {{ $ep->payment_status === 'confirmed' ? 'badge-success' : 'badge-warning' }}">{{ $ep->payment_status }}</span></td>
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

</div>
@endsection
