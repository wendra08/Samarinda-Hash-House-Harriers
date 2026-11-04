<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="savanna">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/sh3logo.png') }}">
    <title>Masuk Admin - {{ config('app.name') }}</title>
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
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans antialiased">
    <div class="grid min-h-screen lg:grid-cols-12">
        {{-- Brand showcase panel (desktop - 7 cols, bright warm SH3 theme) --}}
        <div class="admin-login-showcase relative hidden overflow-hidden border-r p-10 lg:col-span-7 lg:flex lg:flex-col lg:justify-between xl:p-14">
            {{-- Soft ambient radial glows (warm gold in Savanna, botanical mist in Canopy) --}}
            <div class="pointer-events-none absolute -left-24 -top-24 h-[420px] w-[420px] rounded-full blur-3xl" style="background: var(--login-glow-1);"></div>
            <div class="pointer-events-none absolute -bottom-28 -right-20 h-[440px] w-[440px] rounded-full blur-3xl" style="background: var(--login-glow-2);"></div>

            {{-- Subtle SH3 Batik Motif Ornamentation (flush to panel edges so flat base meets border cleanly) --}}
            <svg class="pointer-events-none absolute right-0 top-6 h-36 w-auto -scale-x-100 text-primary-600 opacity-[0.14] transition-colors duration-300" viewBox="0 -2 117 75" fill="currentColor" aria-hidden="true">
                <path d="M2.38788 24.4613L0 12.8921V33.5687C2.38823 33.5687 5.19259 35.6507 5.19259 39.7269C5.19259 43.8031 1.55247 45.7415 0 45.7415V49.9376C0 49.9376 4.63683 51.8558 6.62674 60.0082C8.61665 68.1606 4.41794 69.2396 2.92551 68.6402C3.46312 69.959 8.83158 72.1936 10.0295 66.9617C11.2274 61.7299 9.37282 56.4116 7.5222 53.0547C10.1485 55.5124 15.3425 62.0463 25.6105 64.2043C35.8786 66.3623 40.8333 61.5068 36.5347 55.1527C36.9949 62.5858 28.3567 63.1853 21.5512 59.169C10.2526 52.5012 10.1485 43.8832 10.1485 43.8832L23.2222 49.0384L10.7455 39.3874C10.7455 39.3874 24.7152 34.6518 30.9237 39.9869C37.1322 45.3219 32.6549 51.0765 29.4909 50.537C26.327 49.9975 26.5956 47.1802 27.2224 45.9213C28.1776 44.0031 30.6849 43.8233 31.3416 46.1012C32.2967 44.9622 30.2073 42.025 27.4612 43.2238C23.5439 44.9341 23.8794 49.9376 26.5061 51.9158C29.1328 53.8939 32.9585 53.6541 35.8786 50.0575C38.0666 47.3626 38.2665 42.6843 33.6698 38.2485C29.0731 33.8126 21.8496 32.1571 8.05913 34.472C14.8016 29.9077 19.9388 25.4804 23.6998 20.2053C27.4607 14.9302 29.9557 8.03663 28.5949 4.20021C27.2342 0.36378 23.6216 -1.02131 16.4167 0.783382C21.9851 0.605983 25.6179 4.21123 22.864 10.7341C20.1101 17.257 15.3552 23.0765 5.91003 28.5375C3.99971 20.0255 8.59638 13.154 11.9991 13.9711C14.7452 14.6305 14.8049 17.4479 13.5513 18.7666C12.2976 20.0854 9.37245 19.0064 11.4618 16.4888C10.1491 16.9928 9.49183 18.4669 10.1485 19.6658C10.8052 20.8647 12.781 21.4427 14.4467 19.8456C16.1125 18.2486 15.9246 16.4275 15.581 15.11C14.9243 12.5924 12.7155 12.0364 11.4618 11.993C6.38758 11.8173 3.14223 18.659 2.38788 24.4613Z"/>
                <path d="M73.698 24.4613L76.0858 12.8921V33.5687C73.6976 33.5687 70.8932 35.6507 70.8932 39.7269C70.8932 43.8031 74.5334 45.7415 76.0858 45.7415V49.9376C76.0858 49.9376 71.449 51.8558 69.4591 60.0082C67.4692 68.1606 71.6679 69.2396 73.1603 68.6402C72.6227 69.959 67.2543 72.1936 66.0563 66.9617C64.8584 61.7299 66.713 56.4116 68.5636 53.0547C65.9373 55.5124 60.7434 62.0463 50.4753 64.2043C40.2073 66.3623 35.2525 61.5068 39.5511 55.1527C39.0909 62.5858 47.7291 63.1853 54.5346 59.169C65.8332 52.5012 65.9373 43.8832 65.9373 43.8832L52.8637 49.0384L65.3404 39.3874C65.3404 39.3874 51.3707 34.6518 45.1621 39.9869C38.9536 45.3219 43.4309 51.0765 46.5949 50.537C49.7589 49.9975 49.4902 47.1802 48.8634 45.9213C47.9082 44.0031 45.4009 43.8233 44.7443 46.1012C43.7891 44.9622 45.8785 42.025 48.6246 43.2238C52.542 44.9341 52.2064 49.9376 49.5798 51.9158C46.9531 53.8939 43.1274 53.6541 40.2073 50.0575C38.0193 47.3626 37.8194 42.6843 42.4161 38.2485C47.0128 33.8126 54.2362 32.1571 68.0267 34.472C61.2843 29.9077 56.147 25.4804 52.3861 20.2053C48.6251 14.9302 46.1301 8.03663 47.4909 4.20021C48.8517 0.36378 52.4642 -1.02131 59.6691 0.783382C54.1008 0.605983 50.4679 4.21123 53.2218 10.7341C55.9757 17.257 60.7306 23.0765 70.1758 28.5375C72.0861 20.0255 67.4895 13.154 64.0867 13.9711C61.3406 14.6305 61.2809 17.4479 62.5346 18.7666C63.7882 20.0854 66.7134 19.0064 64.624 16.4888C65.9368 16.9928 66.594 18.4669 65.9373 19.6658C65.2806 20.8647 63.3049 21.4427 61.6391 19.8456C59.9733 18.2486 60.1612 16.4275 60.5049 15.11C61.1615 12.5924 63.3703 12.0364 64.624 11.993C69.6983 11.8173 72.9436 18.659 73.698 24.4613Z"/>
                <path d="M78.3879 24.4613L76 12.8921V33.5687C78.3882 33.5687 81.1926 35.6507 81.1926 39.7269C81.1926 43.8031 77.5525 45.7415 76 45.7415V49.9376C76 49.9376 80.6368 51.8558 82.6267 60.0082C84.6167 68.1606 80.4179 69.2396 78.9255 68.6402C79.4631 69.959 84.8316 72.1936 86.0295 66.9617C87.2274 61.7299 85.3728 56.4116 83.5222 53.0547C86.1485 55.5124 91.3425 62.0463 101.611 64.2043C111.879 66.3623 116.833 61.5068 112.535 55.1527C112.995 62.5858 104.357 63.1853 97.5512 59.169C86.2526 52.5012 86.1485 43.8832 86.1485 43.8832L99.2222 49.0384L86.7455 39.3874C86.7455 39.3874 100.715 34.6518 106.924 39.9869C113.132 45.3219 108.655 51.0765 105.491 50.537C102.327 49.9975 102.596 47.1802 103.222 45.9213C104.178 44.0031 106.685 43.8233 107.342 46.1012C108.297 44.9622 106.207 42.025 103.461 43.2238C99.5439 44.9341 99.8794 49.9376 102.506 51.9158C105.133 53.8939 108.958 53.6541 111.879 50.0575C114.067 47.3626 114.266 42.6843 109.67 38.2485C105.073 33.8126 97.8496 32.1571 84.0591 34.472C90.8016 29.9077 95.9388 25.4804 99.6998 20.2053C103.461 14.9302 105.956 8.03663 104.595 4.20021C103.234 0.36378 99.6216 -1.02131 92.4167 0.783382C97.9851 0.605983 101.618 4.21123 98.864 10.7341C96.1101 17.257 91.3552 23.0765 81.91 28.5375C79.9997 20.0255 84.5964 13.154 87.9991 13.9711C90.7452 14.6305 90.8049 17.4479 89.5513 18.7666C88.2976 20.0854 85.3725 19.0064 87.4618 16.4888C86.1491 16.9928 85.4918 18.4669 86.1485 19.6658C86.8052 20.8647 88.781 21.4427 90.4467 19.8456C92.1125 18.2486 91.9246 16.4275 91.581 15.11C90.9243 12.5924 88.7155 12.0364 87.4618 11.993C82.3876 11.8173 79.1422 18.659 78.3879 24.4613Z"/>
            </svg>

            <svg class="pointer-events-none absolute bottom-12 left-0 h-32 w-auto text-primary-600 opacity-[0.12] transition-colors duration-300" viewBox="0 -2 117 75" fill="currentColor" aria-hidden="true">
                <path d="M2.38788 24.4613L0 12.8921V33.5687C2.38823 33.5687 5.19259 35.6507 5.19259 39.7269C5.19259 43.8031 1.55247 45.7415 0 45.7415V49.9376C0 49.9376 4.63683 51.8558 6.62674 60.0082C8.61665 68.1606 4.41794 69.2396 2.92551 68.6402C3.46312 69.959 8.83158 72.1936 10.0295 66.9617C11.2274 61.7299 9.37282 56.4116 7.5222 53.0547C10.1485 55.5124 15.3425 62.0463 25.6105 64.2043C35.8786 66.3623 40.8333 61.5068 36.5347 55.1527C36.9949 62.5858 28.3567 63.1853 21.5512 59.169C10.2526 52.5012 10.1485 43.8832 10.1485 43.8832L23.2222 49.0384L10.7455 39.3874C10.7455 39.3874 24.7152 34.6518 30.9237 39.9869C37.1322 45.3219 32.6549 51.0765 29.4909 50.537C26.327 49.9975 26.5956 47.1802 27.2224 45.9213C28.1776 44.0031 30.6849 43.8233 31.3416 46.1012C32.2967 44.9622 30.2073 42.025 27.4612 43.2238C23.5439 44.9341 23.8794 49.9376 26.5061 51.9158C29.1328 53.8939 32.9585 53.6541 35.8786 50.0575C38.0666 47.3626 38.2665 42.6843 33.6698 38.2485C29.0731 33.8126 21.8496 32.1571 8.05913 34.472C14.8016 29.9077 19.9388 25.4804 23.6998 20.2053C27.4607 14.9302 29.9557 8.03663 28.5949 4.20021C27.2342 0.36378 23.6216 -1.02131 16.4167 0.783382C21.9851 0.605983 25.6179 4.21123 22.864 10.7341C20.1101 17.257 15.3552 23.0765 5.91003 28.5375C3.99971 20.0255 8.59638 13.154 11.9991 13.9711C14.7452 14.6305 14.8049 17.4479 13.5513 18.7666C12.2976 20.0854 9.37245 19.0064 11.4618 16.4888C10.1491 16.9928 9.49183 18.4669 10.1485 19.6658C10.8052 20.8647 12.781 21.4427 14.4467 19.8456C16.1125 18.2486 15.9246 16.4275 15.581 15.11C14.9243 12.5924 12.7155 12.0364 11.4618 11.993C6.38758 11.8173 3.14223 18.659 2.38788 24.4613Z"/>
                <path d="M73.698 24.4613L76.0858 12.8921V33.5687C73.6976 33.5687 70.8932 35.6507 70.8932 39.7269C70.8932 43.8031 74.5334 45.7415 76.0858 45.7415V49.9376C76.0858 49.9376 71.449 51.8558 69.4591 60.0082C67.4692 68.1606 71.6679 69.2396 73.1603 68.6402C72.6227 69.959 67.2543 72.1936 66.0563 66.9617C64.8584 61.7299 66.713 56.4116 68.5636 53.0547C65.9373 55.5124 60.7434 62.0463 50.4753 64.2043C40.2073 66.3623 35.2525 61.5068 39.5511 55.1527C39.0909 62.5858 47.7291 63.1853 54.5346 59.169C65.8332 52.5012 65.9373 43.8832 65.9373 43.8832L52.8637 49.0384L65.3404 39.3874C65.3404 39.3874 51.3707 34.6518 45.1621 39.9869C38.9536 45.3219 43.4309 51.0765 46.5949 50.537C49.7589 49.9975 49.4902 47.1802 48.8634 45.9213C47.9082 44.0031 45.4009 43.8233 44.7443 46.1012C43.7891 44.9622 45.8785 42.025 48.6246 43.2238C52.542 44.9341 52.2064 49.9376 49.5798 51.9158C46.9531 53.8939 43.1274 53.6541 40.2073 50.0575C38.0193 47.3626 37.8194 42.6843 42.4161 38.2485C47.0128 33.8126 54.2362 32.1571 68.0267 34.472C61.2843 29.9077 56.147 25.4804 52.3861 20.2053C48.6251 14.9302 46.1301 8.03663 47.4909 4.20021C48.8517 0.36378 52.4642 -1.02131 59.6691 0.783382C54.1008 0.605983 50.4679 4.21123 53.2218 10.7341C55.9757 17.257 60.7306 23.0765 70.1758 28.5375C72.0861 20.0255 67.4895 13.154 64.0867 13.9711C61.3406 14.6305 61.2809 17.4479 62.5346 18.7666C63.7882 20.0854 66.7134 19.0064 64.624 16.4888C65.9368 16.9928 66.594 18.4669 65.9373 19.6658C65.2806 20.8647 63.3049 21.4427 61.6391 19.8456C59.9733 18.2486 60.1612 16.4275 60.5049 15.11C61.1615 12.5924 63.3703 12.0364 64.624 11.993C69.6983 11.8173 72.9436 18.659 73.698 24.4613Z"/>
                <path d="M78.3879 24.4613L76 12.8921V33.5687C78.3882 33.5687 81.1926 35.6507 81.1926 39.7269C81.1926 43.8031 77.5525 45.7415 76 45.7415V49.9376C76 49.9376 80.6368 51.8558 82.6267 60.0082C84.6167 68.1606 80.4179 69.2396 78.9255 68.6402C79.4631 69.959 84.8316 72.1936 86.0295 66.9617C87.2274 61.7299 85.3728 56.4116 83.5222 53.0547C86.1485 55.5124 91.3425 62.0463 101.611 64.2043C111.879 66.3623 116.833 61.5068 112.535 55.1527C112.995 62.5858 104.357 63.1853 97.5512 59.169C86.2526 52.5012 86.1485 43.8832 86.1485 43.8832L99.2222 49.0384L86.7455 39.3874C86.7455 39.3874 100.715 34.6518 106.924 39.9869C113.132 45.3219 108.655 51.0765 105.491 50.537C102.327 49.9975 102.596 47.1802 103.222 45.9213C104.178 44.0031 106.685 43.8233 107.342 46.1012C108.297 44.9622 106.207 42.025 103.461 43.2238C99.5439 44.9341 99.8794 49.9376 102.506 51.9158C105.133 53.8939 108.958 53.6541 111.879 50.0575C114.067 47.3626 114.266 42.6843 109.67 38.2485C105.073 33.8126 97.8496 32.1571 84.0591 34.472C90.8016 29.9077 95.9388 25.4804 99.6998 20.2053C103.461 14.9302 105.956 8.03663 104.595 4.20021C103.234 0.36378 99.6216 -1.02131 92.4167 0.783382C97.9851 0.605983 101.618 4.21123 98.864 10.7341C96.1101 17.257 91.3552 23.0765 81.91 28.5375C79.9997 20.0255 84.5964 13.154 87.9991 13.9711C90.7452 14.6305 90.8049 17.4479 89.5513 18.7666C88.2976 20.0854 85.3725 19.0064 87.4618 16.4888C86.1491 16.9928 85.4918 18.4669 86.1485 19.6658C86.8052 20.8647 88.781 21.4427 90.4467 19.8456C92.1125 18.2486 91.9246 16.4275 91.581 15.11C90.9243 12.5924 88.7155 12.0364 87.4618 11.993C82.3876 11.8173 79.1422 18.659 78.3879 24.4613Z"/>
            </svg>

            {{-- Top brand --}}
            <div class="relative flex items-center gap-3.5">
                <div class="flex h-13 w-13 items-center justify-center rounded-2xl border border-slate-200/90 bg-white/90 p-2 shadow-sm">
                    <img src="{{ asset('images/sh3logo.png') }}" alt="SH3 Logo" class="h-full w-full object-contain">
                </div>
                <div>
                    <span class="block text-lg font-extrabold tracking-tight text-slate-900">Samarinda Hash House Harriers</span>
                    <span class="block text-xs font-bold uppercase tracking-wider text-primary-700">Panel Admin &amp; Pengurus</span>
                </div>
            </div>

            {{-- Main showcase copy --}}
            <div class="relative my-auto max-w-xl py-8">
                <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-primary-600/25 bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-primary-800 shadow-2xs backdrop-blur-sm">
                    <span class="h-2 w-2 rounded-full bg-primary-600"></span>
                    Sistem Manajemen Resmi SH3
                </div>

                <h1 class="text-balance text-4xl font-extrabold leading-[1.15] tracking-tight text-slate-900 xl:text-5xl">
                    Satu Komunitas, Berjuta Jejak &amp; <span class="admin-login-title-accent">Semangat Sehat.</span>
                </h1>

                <p class="mt-4 text-base leading-relaxed text-slate-600">
                    Pusat pengelolaan terpadu untuk menjadwalkan event lari mingguan, tiket major event, database anggota hash, verifikasi pembayaran, dan presensi QR pelari SH3.
                </p>

                <div class="mt-8 grid grid-cols-1 gap-3.5 border-t border-slate-300/60 pt-6 sm:grid-cols-3">
                    <div class="rounded-2xl border border-white/80 bg-white/80 p-4 shadow-xs backdrop-blur-sm transition-transform duration-200 hover:-translate-y-0.5">
                        <div class="mb-2.5 inline-flex h-9 w-9 items-center justify-center rounded-xl bg-primary-100 text-primary-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                        </div>
                        <p class="text-xs font-bold text-slate-900">Event &amp; Rute Lari</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">Jadwal lari, peta lokasi, &amp; kuota peserta</p>
                    </div>

                    <div class="rounded-2xl border border-white/80 bg-white/80 p-4 shadow-xs backdrop-blur-sm transition-transform duration-200 hover:-translate-y-0.5">
                        <div class="mb-2.5 inline-flex h-9 w-9 items-center justify-center rounded-xl bg-primary-100 text-primary-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                        </div>
                        <p class="text-xs font-bold text-slate-900">Member &amp; Poin</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">Data keanggotaan &amp; peringkat pelari</p>
                    </div>

                    <div class="rounded-2xl border border-white/80 bg-white/80 p-4 shadow-xs backdrop-blur-sm transition-transform duration-200 hover:-translate-y-0.5">
                        <div class="mb-2.5 inline-flex h-9 w-9 items-center justify-center rounded-xl bg-primary-100 text-primary-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/></svg>
                        </div>
                        <p class="text-xs font-bold text-slate-900">Scan Presensi QR</p>
                        <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">Check-in cepat di lokasi lari</p>
                    </div>
                </div>
            </div>

            {{-- Showcase footer --}}
            <div class="relative flex items-center justify-between border-t border-slate-300/60 pt-4 text-xs text-slate-500">
                <span class="font-semibold text-primary-800">Samarinda Hash House Harriers &bull; On-On!</span>
                <span>&copy; {{ date('Y') }} SH3. All rights reserved.</span>
            </div>
        </div>

        {{-- Form panel (5 cols, warm clean canvas) --}}
        <div class="relative flex flex-col items-center justify-center px-5 py-12 sm:px-8 lg:col-span-5 lg:px-12">
            {{-- Top-right Theme Switcher Pill --}}
            <div class="absolute right-5 top-5 sm:right-7 sm:top-6">
                @include('includes.theme-toggle', ['showLabels' => true])
            </div>

            <div class="w-full max-w-sm animate-slide-up pt-6 sm:pt-0">
                {{-- Header with SH3 Logo --}}
                <div class="mb-7 text-center">
                    <div class="mx-auto mb-3.5 flex h-16 w-16 items-center justify-center rounded-2xl border border-slate-200/90 bg-white p-2 shadow-sm">
                        <img src="{{ asset('images/sh3logo.png') }}" alt="SH3 Logo" class="h-full w-full object-contain">
                    </div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Selamat Datang</h2>
                    <p class="mt-1 text-sm text-slate-500">Masuk ke Panel Admin SH3</p>
                </div>

                {{-- Form Card --}}
                <div class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-[0_8px_30px_rgba(28,26,20,0.06)] sm:p-7">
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
                            <label for="email" class="form-label text-xs font-semibold uppercase tracking-wider text-slate-600">Email Pengurus</label>
                            <div class="input-affix">
                                <svg class="input-affix-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
                                </svg>
                                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                                       autocomplete="email" class="form-input @error('email') error @enderror"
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
                            <label for="password" class="form-label text-xs font-semibold uppercase tracking-wider text-slate-600">Password</label>
                            <div class="input-affix">
                                <svg class="input-affix-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                </svg>
                                <input type="password" name="password" id="password" required
                                       autocomplete="current-password" class="form-input @error('password') error @enderror"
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
                                <input type="checkbox" name="remember" class="form-check">
                                <span class="text-xs text-slate-600">Ingat sesi saya</span>
                            </label>
                            <a href="#" class="link text-xs font-semibold">Bantuan login?</a>
                        </div>

                        <button type="submit" class="btn btn-primary mt-2 w-full py-2.5 text-sm font-semibold">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                            </svg>
                            Masuk ke Dashboard
                        </button>
                    </form>
                </div>

                {{-- Back to frontend link --}}
                <div class="mt-6 text-center">
                    <a href="http://localhost:3000" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 transition-colors hover:text-primary-700">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                        Buka Website Utama SH3
                    </a>
                </div>

                <p class="mt-6 text-center text-xs text-slate-400 lg:hidden">
                    &copy; {{ date('Y') }} Samarinda Hash House Harriers.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
