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
            <p class="mt-3 text-xs text-slate-500">Dana titipan membership yang belum terpotong mingguan</p>
        </div>

        <div class="stat-card ring-1 ring-emerald-500/20 bg-gradient-to-b from-white to-emerald-50/20">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pemasukkan Mingguan Membership</p>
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
            <p class="mt-3 text-xs text-slate-500">Total potongan mingguan e-wallet membership yang masuk ke kas SH3</p>
        </div>

        <div class="stat-card">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Membership Aktif</p>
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
            <p class="mt-3 text-xs text-slate-500">Member dengan masa langganan membership aktif saat ini</p>
        </div>
    </div>

    {{-- Livewire Search, Filter & Table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 px-6 py-4 gap-3">
            <div>
                <h4 class="text-base font-bold text-slate-900">Daftar Saldo &amp; Potongan Mingguan Membership</h4>
                <p class="text-xs text-slate-500">Saldo e-wallet dipotong otomatis setiap hari Minggu selama masa berlaku membership (12 bulan / 6 bulan)</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5">
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </div>
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Cari nama, email, phone, Hash ID..."
                           class="rounded-lg border border-slate-300 py-1.5 pl-8 pr-3 text-xs text-slate-700 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 w-60 sm:w-72" />
                </div>

                <select wire:model.live="membershipFilter" class="rounded-lg border-slate-300 py-1.5 px-3 text-xs text-slate-700 shadow-sm focus:border-emerald-600 focus:ring-emerald-600">
                    <option value="">Semua Status</option>
                    <option value="tahunan">Member 1 Tahun</option>
                    <option value="setengah_tahun">Member 6 Bulan</option>
                </select>

                @if($search || $membershipFilter)
                    <button type="button" wire:click="clearSearch" class="btn btn-secondary btn-sm text-xs py-1.5">
                        Reset
                    </button>
                @endif
            </div>
        </div>

        {{-- Loading Indicator --}}
        <div wire:loading.delay class="w-full bg-emerald-50 px-6 py-1.5 border-b border-emerald-100 text-xs text-emerald-700 flex items-center gap-2">
            <svg class="animate-spin h-3.5 w-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>Memperbarui data pencarian real-time...</span>
        </div>

        <div class="overflow-x-auto" wire:loading.class="opacity-60">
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
                                <div class="text-xs text-slate-500">
                                    {{ $member->email ?? $member->phone }}
                                    @if($member->hash_id)
                                        <span class="ml-1 text-[11px] font-mono text-emerald-700">({{ $member->hash_id }})</span>
                                    @endif
                                </div>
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
                                Tidak ada data member yang sesuai dengan pencarian.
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

