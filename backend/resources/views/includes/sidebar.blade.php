@php
    $user = auth()->user();
    $roleLabel = str_replace('_', ' ', $user->role);
@endphp

{{-- Desktop sidebar --}}
<aside class="admin-sidebar hidden w-64 shrink-0 flex-col border-r lg:sticky lg:top-0 lg:flex lg:h-screen">
    {{-- Brand --}}
    <a href="{{ route('admin.dashboard') }}" class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-200/80 px-5 transition-colors hover:bg-primary-50/40">
        <img src="{{ asset('images/sh3logo.png') }}" alt="SH3 Logo" class="h-9 w-9 shrink-0 object-contain drop-shadow-xs">
        <div class="min-w-0">
            <span class="block text-base font-bold tracking-tight text-slate-900">SH3 <span class="text-xs font-semibold text-primary-700">Admin</span></span>
            <span class="block truncate text-[10px] font-medium text-slate-500">Samarinda Hash House</span>
        </div>
        <span class="ml-auto hidden rounded-md border border-primary-300/60 bg-primary-100/70 px-1.5 py-0.5 text-[10px] font-semibold text-primary-800 xl:inline">v1.0</span>
    </a>

    {{-- Navigation (shared with mobile) --}}
    @include('includes.sidebar-nav', ['navId' => 'desktop'])

    {{-- User --}}
    <div class="shrink-0 border-t border-slate-200/80 p-4">
        <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-50/90 p-2.5">
            <div class="avatar h-9 w-9 shrink-0">{{ substr($user->name, 0, 2) }}</div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                <p class="truncate text-xs text-slate-500">{{ $roleLabel }}</p>
            </div>
            <span class="badge-dot bg-emerald-500 ring-2 ring-white" title="Online"></span>
        </div>
    </div>
</aside>

{{-- Mobile sidebar --}}
<div x-show="sidebarOpen" x-cloak class="sidebar-mobile lg:hidden" role="dialog" aria-modal="true" aria-label="Navigasi">
    <div class="sidebar-mobile-backdrop" @click="sidebarOpen = false"></div>
    <div class="sidebar-mobile-panel">
        {{-- Mobile header --}}
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200/80 px-4">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5" @click="sidebarOpen = false">
                <img src="{{ asset('images/sh3logo.png') }}" alt="SH3 Logo" class="h-8 w-8 shrink-0 object-contain drop-shadow-xs">
                <div>
                    <span class="block text-sm font-bold tracking-tight text-slate-900">SH3 <span class="text-[11px] font-semibold text-primary-700">Admin</span></span>
                    <span class="block text-[10px] text-slate-500">Samarinda Hash House</span>
                </div>
            </a>
            <button type="button" class="sidebar-mobile-close" @click="sidebarOpen = false" aria-label="Tutup navigasi">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Navigation (shared with desktop) --}}
        @include('includes.sidebar-nav', ['navId' => 'mobile'])

        {{-- Mobile user --}}
        <div class="shrink-0 border-t border-slate-200/80 p-4">
            <div class="flex items-center gap-3">
                <div class="avatar h-9 w-9 shrink-0">{{ substr($user->name, 0, 2) }}</div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $roleLabel }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="icon-btn" aria-label="Keluar" title="Keluar">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
