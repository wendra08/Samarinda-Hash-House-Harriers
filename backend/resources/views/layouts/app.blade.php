<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="savanna">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/sh3logo.png') }}">
    <title>@yield('title', 'Dashboard') - {{ config('app.name') }}</title>
    <script>
        (function () {
            try {
                var raw = localStorage.getItem('sh3-admin-theme') || localStorage.getItem('sh3-theme');
                var theme = raw === 'canopy' ? 'canopy' : 'savanna';
                document.documentElement.classList.remove('dark');
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {
                document.documentElement.classList.remove('dark');
                document.documentElement.setAttribute('data-theme', 'savanna');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('head')
</head>
<body class="admin-glass-body overflow-x-clip font-sans antialiased">
    {{-- Ambient Glassy Mesh Orbs --}}
    <div class="admin-canvas-mesh" aria-hidden="true">
        <div class="admin-orb admin-orb-sidebar"></div>
        <div class="admin-orb admin-orb-1"></div>
        <div class="admin-orb admin-orb-2"></div>
        <div class="admin-orb admin-orb-3"></div>
    </div>

    {{-- Post-Login SH3 Logo Intro Splash --}}
    @if (session('admin_login_splash'))
        <div id="admin-login-splash"
             x-data="{
                 visible: true,
                 closing: false,
                 finish() {
                     if (this.closing) return;
                     this.closing = true;
                     setTimeout(() => {
                         this.visible = false;
                         window.dispatchEvent(new CustomEvent('sh3:splash-complete'));
                     }, 520);
                 },
                 init() {
                     setTimeout(() => this.finish(), 1350);
                 }
             }"
             x-init="init()"
             x-show="visible"
             @click="finish()"
             :class="{ 'is-closing': closing }"
             class="admin-splash-overlay"
             role="status"
             aria-label="Memuat Dashboard SH3">
            <div class="admin-splash-glow"></div>
            <div class="admin-splash-content">
                <div class="admin-splash-logo-ring">
                    <img src="{{ asset('images/sh3logo.png') }}" alt="SH3 Logo" class="h-20 w-20 object-contain drop-shadow-[0_8px_24px_rgba(201,133,32,0.45)]">
                </div>
                <p class="mt-5 text-xs font-bold uppercase tracking-[0.28em] text-amber-200/90">Samarinda Hash House Harriers</p>
                <h2 class="mt-1.5 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                    Selamat Datang, {{ auth()->user()?->name ?? 'Admin' }}
                </h2>
                <div class="admin-splash-bar">
                    <div class="admin-splash-bar-fill"></div>
                </div>
            </div>
        </div>
    @endif

    <div class="relative z-10 flex min-h-screen w-full overflow-x-clip" x-data="{ sidebarOpen: false, toastVisible: false }">
        @auth
            @include('includes.sidebar')
        @endauth

        <div class="flex min-w-0 flex-1 flex-col transition-all duration-200">
            @auth
                @include('includes.navbar')
            @endauth

            <main class="w-full min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto w-full min-w-0 max-w-7xl 2xl:max-w-[1536px]">
                    {{-- Breadcrumb --}}
                    @hasSection('breadcrumb')
                        <div class="animate-fade-in">
                            @yield('breadcrumb')
                        </div>
                    @endif

                    {{-- Page header --}}
                    <div class="page-header animate-fade-in @hasSection('breadcrumb') mt-4 @endif">
                        <div>
                            <h1>@yield('title', 'Dashboard')</h1>
                            <p>@yield('subtitle', '&nbsp;')</p>
                        </div>
                        @hasSection('actions')
                            <div class="flex flex-wrap items-center gap-2.5">
                                @yield('actions')
                            </div>
                        @endif
                    </div>

                    {{-- Flash alerts --}}
                    @include('includes.alerts')

                    {{-- Page content --}}
                    <div class="animate-slide-up" style="animation-delay: 50ms">
                        @yield('content')
                    </div>
                </div>
            </main>

            @auth
                @include('includes.footer')
            @endauth
        </div>
    </div>

    {{-- Toast placeholder --}}
    @include('includes.toast')

    @livewireScriptConfig
    @stack('scripts')
</body>
</html>
