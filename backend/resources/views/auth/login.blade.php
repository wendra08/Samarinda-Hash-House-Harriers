<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/sh3logo.png') }}">
    <title>Masuk Clubhouse - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
    <script>
        (function () {
            var stored = localStorage.getItem('sh3-theme');
            var dark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (dark) document.documentElement.classList.add('dark');
        })();
    </script>
</head>
<body class="bg-slate-50 font-sans antialiased dark:bg-slate-950">
    <div class="grid min-h-screen lg:grid-cols-12">
        {{-- Brand panel (desktop - 7 cols) --}}
        <div class="relative hidden overflow-hidden bg-slate-950 lg:col-span-7 lg:flex lg:flex-col lg:justify-between p-10 xl:p-14 border-r border-slate-800/80">
            {{-- Warm ambient trail glow --}}
            <div class="pointer-events-none absolute -left-24 -top-24 h-[420px] w-[420px] rounded-full bg-amber-500/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -right-24 h-[460px] w-[460px] rounded-full bg-orange-600/20 blur-3xl"></div>
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(#f59e0b_1px,transparent_1px)] [background-size:28px_28px] opacity-[0.04]"></div>

            {{-- Top brand --}}
            <div class="relative flex items-center gap-3.5">
                <img src="{{ asset('images/sh3logo.png') }}" alt="SH3 Logo" class="h-12 w-12 object-contain drop-shadow-md">
                <div>
                    <span class="block text-lg font-bold tracking-tight text-white">Samarinda Hash House Harriers</span>
                    <span class="block text-xs font-semibold uppercase tracking-wider text-amber-400">Clubhouse &bull; Admin Portal</span>
                </div>
            </div>

            {{-- Main content --}}
            <div class="relative max-w-xl my-auto py-8">
                <div class="inline-flex items-center gap-2 rounded-full border border-amber-500/30 bg-amber-500/10 px-3.5 py-1 text-xs font-semibold text-amber-300 backdrop-blur mb-6">
                    <span class="h-2 w-2 rounded-full bg-amber-400 animate-pulse"></span>
                    Portal Resmi Pengurus &amp; Panitia Event
                </div>

                <h1 class="text-balance text-4xl xl:text-5xl font-extrabold leading-[1.15] tracking-tight text-white">
                    Satu Komunitas, Berjuta Jejak &amp; <span class="bg-gradient-to-r from-amber-400 via-orange-400 to-amber-200 bg-clip-text text-transparent">Semangat Sehat.</span>
                </h1>

                <p class="mt-4 text-base leading-relaxed text-slate-300">
                    Pusat komando terintegrasi untuk mengelola event lari mingguan, tiket major event, database anggota hash, verifikasi pembayaran, dan presensi QR pelari SH3.
                </p>

                <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-4 border-t border-slate-800/80">
                    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3.5 backdrop-blur">
                        <div class="mb-2 inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500/15 text-amber-400">
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                        </div>
                        <p class="text-xs font-semibold text-white">Event &amp; Rute Lari</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">Jadwal lari, rute peta, &amp; kuota tiket</p>
                    </div>

                    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3.5 backdrop-blur">
                        <div class="mb-2 inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500/15 text-amber-400">
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                        </div>
                        <p class="text-xs font-semibold text-white">Member &amp; Poin</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">Peringkat member &amp; kontribusi</p>
                    </div>

                    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3.5 backdrop-blur">
                        <div class="mb-2 inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500/15 text-amber-400">
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                        </div>
                        <p class="text-xs font-semibold text-white">Scan Presensi QR</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">Check-in cepat di lokasi lari</p>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="relative flex items-center justify-between text-xs text-slate-500 pt-4 border-t border-slate-900">
                <span class="font-medium text-amber-500/80">Samarinda Hash House Harriers &bull; On-On!</span>
                <span>&copy; {{ date('Y') }} SH3. All rights reserved.</span>
            </div>
        </div>

        {{-- Form panel (5 cols) --}}
        <div class="relative flex flex-col items-center justify-center px-5 py-12 sm:px-8 lg:col-span-5 lg:px-12 bg-slate-50 dark:bg-slate-900">
            <div class="w-full max-w-sm animate-slide-up">
                {{-- Header with SH3 Logo --}}
                <div class="mb-7 text-center">
                    <img src="{{ asset('images/sh3logo.png') }}" alt="SH3 Logo" class="mx-auto mb-3.5 h-16 w-16 object-contain drop-shadow-md">
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Masuk ke Clubhouse</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Portal administrasi dan pengurus SH3</p>
                </div>

                {{-- Form Card --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-7 dark:border-slate-800 dark:bg-slate-800/80 backdrop-blur">
                    @if ($errors->any())
                        <div class="alert alert-error mb-5 animate-slide-up" role="alert">
                            <svg class="alert-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                            </svg>
                            <div>
                                <p class="alert-title">Gagal masuk</p>
                                <p class="alert-desc">{{ $errors->first() }}</p>
                            </div>
                        </div>
                    @endif

                    <form action="{{ route('login') }}" method="POST" class="space-y-4" novalidate>
                        @csrf

                        <div class="form-group">
                            <label for="email" class="form-label text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">Email Pengurus</label>
                            <div class="input-affix">
                                <svg class="input-affix-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
                                </svg>
                                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                                       autocomplete="email" class="form-input focus:border-amber-500 focus:ring-amber-500/20 @error('email') error @enderror"
                                       placeholder="admin@sh3samarinda.com">
                            </div>
                            @error('email')
                                <p class="form-error" role="alert">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="password" class="form-label text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">Password</label>
                            <div class="input-affix">
                                <svg class="input-affix-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                </svg>
                                <input type="password" name="password" id="password" required
                                       autocomplete="current-password" class="form-input focus:border-amber-500 focus:ring-amber-500/20 @error('password') error @enderror"
                                       placeholder="••••••••">
                            </div>
                            @error('password')
                                <p class="form-error" role="alert">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <label class="form-check-group cursor-pointer">
                                <input type="checkbox" name="remember" class="form-check accent-amber-600">
                                <span class="text-xs text-slate-600 dark:text-slate-400">Ingat sesi saya</span>
                            </label>
                            <a href="#" class="link text-xs font-semibold text-amber-600 hover:text-amber-700 dark:text-amber-400">Bantuan login?</a>
                        </div>

                        <button type="submit" class="btn btn-primary w-full py-2.5 mt-2 font-semibold text-sm">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                            </svg>
                            Masuk ke Dashboard
                        </button>
                    </form>
                </div>

                {{-- Back to frontend link --}}
                <div class="mt-6 text-center">
                    <a href="http://localhost:3000" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-amber-600 dark:text-slate-400 dark:hover:text-amber-400 transition-colors">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                        Buka Website Utama SH3
                    </a>
                </div>

                <p class="mt-6 text-center text-xs text-slate-400 dark:text-slate-600 lg:hidden">
                    &copy; {{ date('Y') }} Samarinda Hash House Harriers.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
