<footer class="shrink-0 border-t border-slate-200/80 bg-white/75 px-4 py-5 backdrop-blur-sm sm:px-6 lg:px-8">
    <div class="mx-auto flex max-w-7xl 2xl:max-w-[1536px] flex-col items-center justify-between gap-3 text-sm text-slate-500 sm:flex-row">
        <div class="flex flex-col items-center gap-1.5 sm:flex-row sm:gap-3">
            <span class="inline-flex items-center gap-2 font-semibold text-slate-800">
                <img src="{{ asset('images/sh3logo.png') }}" alt="SH3 Logo" class="h-6 w-6 shrink-0 object-contain drop-shadow-xs">
                {{ config('app.name') }} <span class="font-medium text-primary-700">Admin</span>
            </span>
            <span class="hidden h-3 w-px bg-slate-200 sm:block"></span>
            <span>&copy; {{ date('Y') }} Samarinda Hash House Harriers. All rights reserved.</span>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2">
            <a href="{{ route('admin.dashboard') }}" class="transition-colors duration-150 hover:text-primary-700">Dashboard</a>
            <a href="{{ route('admin.events.index') }}" class="transition-colors duration-150 hover:text-primary-700">Events</a>
            <a href="{{ route('admin.payments.index') }}" class="transition-colors duration-150 hover:text-primary-700">Payments</a>
            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600">
                <span class="badge-dot bg-emerald-500"></span>
                Systems Operational
            </span>
        </div>
    </div>
</footer>
