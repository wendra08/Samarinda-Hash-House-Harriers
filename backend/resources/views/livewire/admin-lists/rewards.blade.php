@if($errors->any())
    <div class="alert alert-error mb-6">
        <div>
            @foreach($errors->all() as $error)
                <p class="text-sm font-medium">{{ $error }}</p>
            @endforeach
        </div>
    </div>
@endif

{{-- KARTU ATURAN & PENGATURAN POIN --}}
<div class="card mb-6">
    <div class="card-header">
        <h3 class="card-header-title">Aturan &amp; Konversi Poin</h3>
    </div>
    <div class="card-body space-y-3">
        <p class="text-sm text-slate-600">
            <strong>Rp{{ number_format($settings->rupiah_per_point, 0, ',', '.') }} = 1 poin</strong>. Sisa nominal rupiah diakumulasi terpisah untuk transaksi member dan sponsor. Saldo belanja digabung. Ranking sepanjang waktu memakai perolehan bersih, bukan saldo setelah belanja. Tier memakai pencapaian poin tertinggi.
        </p>
        <p class="text-xs text-slate-500">
            Keikutsertaan event mingguan &amp; pembayaran major event yang dikonfirmasi menghasilkan poin member (membership dan merchandise tidak menghasilkan poin). Kontribusi sponsor dapat dicatat terpisah melalui menu <a href="{{ route('admin.sponsor-contributions.index') }}" class="font-semibold text-primary-700 hover:underline">Kontribusi Sponsor</a>.
        </p>

        @if(in_array(auth()->user()->role, ['admin_full_access', 'bendahara'], true))
            <hr class="my-4 border-slate-200" />
            <form method="POST" action="{{ route('admin.rewards.settings') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="max-w-md">
                    <label class="form-label font-medium text-slate-700">Rupiah untuk 1 poin</label>
                    <input class="form-input mt-1" name="rupiah_per_point" type="number" min="1" required value="{{ old('rupiah_per_point', $settings->rupiah_per_point) }}">
                    <p class="text-xs text-slate-400 mt-1">Perubahan berlaku pada transaksi berikutnya.</p>
                </div>

                <div class="pt-2">
                    <label class="form-label font-medium text-slate-700 mb-2 block">Level Tier &amp; Minimal Poin</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        @foreach(old('tiers', $settings->tiers) as $i => $tier)
                            @php
                                $tName = strtolower($tier['name'] ?? '');
                                $badgeStyle = match(true) {
                                    str_contains($tName, 'diamond') => 'bg-cyan-100 text-cyan-800 border-cyan-300',
                                    str_contains($tName, 'platinum') => 'bg-slate-200 text-slate-800 border-slate-300',
                                    str_contains($tName, 'gold') => 'bg-amber-100 text-amber-800 border-amber-300',
                                    str_contains($tName, 'silver') => 'bg-slate-100 text-slate-700 border-slate-200',
                                    default => 'bg-orange-100 text-orange-800 border-orange-300',
                                };
                            @endphp
                            <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/70 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tier #{{ $i + 1 }}</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold border {{ $badgeStyle }}">{{ $tier['name'] }}</span>
                                </div>
                                <div>
                                    <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Tier</label>
                                    <input class="form-input mt-1" name="tiers[{{ $i }}][name]" value="{{ $tier['name'] }}" required>
                                </div>
                                <div>
                                    <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">Minimal Poin</label>
                                    <input class="form-input mt-1" type="number" min="0" name="tiers[{{ $i }}][minimum]" value="{{ $tier['minimum'] }}" required>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-sm">Simpan Pengaturan Poin</button>
            </form>
        @endif
    </div>
</div>

{{-- GRID RANKING: MEMBER & SPONSOR --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    @foreach([
        ['title' => 'Ranking Member', 'rows' => $members, 'icon' => 'user'],
        ['title' => 'Ranking Sponsor', 'rows' => $sponsorRanks, 'icon' => 'sponsor']
    ] as $rankTable)
        <div class="card flex flex-col justify-between">
            <div>
                <div class="card-header">
                    <div>
                        <h3 class="card-header-title">{{ $rankTable['title'] }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Poin sama mendapat peringkat yang sama.</p>
                    </div>
                </div>
                <div class="p-4 sm:p-5">
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th class="w-20 text-center">Peringkat</th>
                                    <th>Nama</th>
                                    <th class="text-right">Total Poin</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rankTable['rows'] as $row)
                                    <tr>
                                        <td class="text-center">
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold {{ $row->rank == 1 ? 'bg-amber-400 text-amber-950 ring-2 ring-amber-300' : ($row->rank == 2 ? 'bg-slate-300 text-slate-900' : ($row->rank == 3 ? 'bg-amber-700 text-amber-50' : 'bg-slate-100 text-slate-600')) }}">
                                                {{ $row->rank }}
                                            </span>
                                        </td>
                                        <td class="font-medium text-slate-900">
                                            {{ $row->name }}
                                        </td>
                                        <td class="text-right font-bold text-amber-600">
                                            {{ number_format($row->points) }} <span class="text-xs font-normal text-slate-400">pts</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-6 text-slate-400 text-sm">
                                            Belum ada perolehan poin.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @if($rankTable['rows']->hasPages())
                <div class="px-5 pb-4">
                    {{ $rankTable['rows']->withQueryString()->links() }}
                </div>
            @endif
        </div>
    @endforeach
</div>
