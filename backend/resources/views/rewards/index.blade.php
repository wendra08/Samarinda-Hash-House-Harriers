@extends('layouts.app')

@section('title', 'Poin & Ranking')
@section('subtitle', 'Poin member, kontribusi sponsor, dan pengaturan konversi')

@section('content')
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
        <p class="text-sm text-slate-600 dark:text-slate-300">
            <strong>Rp{{ number_format($settings->rupiah_per_point, 0, ',', '.') }} = 1 poin</strong>. Sisa nominal rupiah diakumulasi terpisah untuk transaksi member dan sponsor. Saldo belanja digabung. Ranking sepanjang waktu memakai perolehan bersih, bukan saldo setelah belanja. Tier memakai pencapaian poin tertinggi.
        </p>
        <p class="text-xs text-slate-500 dark:text-slate-400">
            Pembayaran event (termasuk major event), membership, dan uang tunai pembelian merchandise yang dikonfirmasi menghasilkan poin member. Peserta umum tanpa akun tidak memperoleh poin. Transaksi lama tidak dihitung ulang otomatis.
        </p>

        @if(auth()->user()->role === 'admin_full_access')
            <hr class="my-4 border-slate-200 dark:border-slate-700/60" />
            <form method="POST" action="{{ route('admin.rewards.settings') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="max-w-md">
                    <label class="form-label font-medium text-slate-700 dark:text-slate-200">Rupiah untuk 1 poin</label>
                    <input class="form-input mt-1" name="rupiah_per_point" type="number" min="1" required value="{{ old('rupiah_per_point', $settings->rupiah_per_point) }}">
                    <p class="text-xs text-slate-400 mt-1">Perubahan berlaku pada transaksi berikutnya.</p>
                </div>

                <div class="pt-2">
                    <label class="form-label font-medium text-slate-700 dark:text-slate-200 mb-2 block">Level Tier &amp; Minimal Poin</label>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @foreach(old('tiers', $settings->tiers) as $i => $tier)
                            <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50 dark:border-slate-700 dark:bg-slate-800/50 space-y-2">
                                <div>
                                    <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nama Tier</label>
                                    <input class="form-input mt-1" name="tiers[{{ $i }}][name]" value="{{ $tier['name'] }}" required>
                                </div>
                                <div>
                                    <label class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Minimal Poin</label>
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

{{-- KARTU CATAT KONTRIBUSI SPONSOR --}}
<div class="card mb-6">
    <div class="card-header">
        <h3 class="card-header-title">Catat Kontribusi Sponsor</h3>
    </div>
    <div class="card-body">
        <p class="text-sm text-slate-600 dark:text-slate-300 mb-4">
            Isi nilai uang atau taksiran barang yang disetujui admin. Jika sponsor berasal dari member SH3, pilih profilnya agar poin juga masuk ke saldo member.
        </p>

        <form method="POST" action="{{ route('admin.rewards.contributions') }}">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label font-medium text-slate-700 dark:text-slate-200">Sponsor <span class="text-red-500">*</span></label>
                    <select name="sponsor_id" class="form-select mt-1" required>
                        <option value="">Pilih sponsor...</option>
                        @foreach($sponsors as $s)
                            <option value="{{ $s->id }}" @selected(old('sponsor_id') == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label font-medium text-slate-700 dark:text-slate-200">Member Penerima Poin <span class="text-xs text-slate-400 font-normal">(opsional)</span></label>
                    <select name="participant_id" class="form-select mt-1">
                        <option value="">Sponsor tanpa akun member</option>
                        @foreach($participants as $p)
                            <option value="{{ $p->id }}" @selected(old('participant_id') == $p->id)>{{ $p->hash_id }} - {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label font-medium text-slate-700 dark:text-slate-200">Event Terkait <span class="text-xs text-slate-400 font-normal">(opsional)</span></label>
                    <select name="event_id" class="form-select mt-1">
                        <option value="">Tidak terkait event tertentu</option>
                        @foreach($events as $e)
                            <option value="{{ $e->id }}" @selected(old('event_id') == $e->id)>{{ $e->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label font-medium text-slate-700 dark:text-slate-200">Bentuk Kontribusi <span class="text-red-500">*</span></label>
                    <select name="kind" class="form-select mt-1">
                        <option value="money" @selected(old('kind') === 'money')>Uang Tunai</option>
                        <option value="goods" @selected(old('kind') === 'goods')>Barang / Logistik</option>
                    </select>
                </div>

                <div>
                    <label class="form-label font-medium text-slate-700 dark:text-slate-200">Nilai Kontribusi (Rp) <span class="text-red-500">*</span></label>
                    <input name="value" type="number" min="1" step="1" required class="form-input mt-1" placeholder="Contoh: 500000" value="{{ old('value') }}">
                </div>

                <div>
                    <label class="form-label font-medium text-slate-700 dark:text-slate-200">Referensi / No. Bukti <span class="text-red-500">*</span></label>
                    <input name="reference" maxlength="100" required class="form-input mt-1" placeholder="Contoh: SPONSOR-APPLICATION-1" value="{{ old('reference') }}">
                </div>

                <div class="md:col-span-2">
                    <label class="form-label font-medium text-slate-700 dark:text-slate-200">Keterangan Barang / Pembayaran <span class="text-red-500">*</span></label>
                    <textarea name="description" maxlength="1000" required class="form-textarea mt-1" rows="3" placeholder="Rincian pembayaran atau barang sponsor...">{{ old('description') }}</textarea>
                </div>
            </div>

            <div class="mt-5">
                <button type="submit" class="btn btn-primary">
                    Catat Kontribusi &amp; Tambahkan Poin
                </button>
            </div>
        </form>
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
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Poin sama mendapat peringkat yang sama.</p>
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
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold {{ $row->rank == 1 ? 'bg-amber-400 text-amber-950 ring-2 ring-amber-300' : ($row->rank == 2 ? 'bg-slate-300 text-slate-900' : ($row->rank == 3 ? 'bg-amber-700 text-amber-50' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300')) }}">
                                                {{ $row->rank }}
                                            </span>
                                        </td>
                                        <td class="font-medium text-slate-900 dark:text-slate-100">
                                            {{ $row->name }}
                                        </td>
                                        <td class="text-right font-bold text-amber-600 dark:text-amber-400">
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

{{-- RIWAYAT KONTRIBUSI SPONSOR --}}
<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-header-title">Riwayat Kontribusi Sponsor</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Daftar pencatatan kontribusi dan penambahan poin sponsor/member</p>
        </div>
    </div>
    <div class="p-4 sm:p-5">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Referensi</th>
                        <th>Sponsor / Member</th>
                        <th>Event</th>
                        <th>Nilai Kontribusi</th>
                        <th>Poin Diberikan</th>
                        <th>Keterangan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($contributions as $c)
                        <tr>
                            <td>
                                <code class="rounded bg-slate-100 px-2 py-1 font-mono text-xs text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                                    {{ $c->reference }}
                                </code>
                            </td>
                            <td>
                                <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $c->sponsor->name }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    <span class="text-slate-400">Penerima:</span> {{ $c->participant?->name ?? 'Tanpa akun member' }}
                                </div>
                            </td>
                            <td>
                                @if($c->event)
                                    <span class="badge badge-blue">{{ $c->event->title }}</span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td>
                                <div class="font-medium text-slate-900 dark:text-slate-100">
                                    Rp{{ number_format($c->value, 0, ',', '.') }}
                                </div>
                                <span class="badge {{ $c->kind === 'goods' ? 'badge-amber' : 'badge-success' }} mt-0.5">
                                    {{ $c->kind === 'goods' ? 'Barang' : 'Uang' }}
                                </span>
                            </td>
                            <td>
                                <div class="font-bold text-emerald-600 dark:text-emerald-400">
                                    +{{ number_format($c->points) }} pts
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    Rp{{ number_format($c->point_rate, 0, ',', '.') }}/poin
                                </div>
                            </td>
                            <td class="whitespace-normal max-w-xs">
                                <span class="text-xs text-slate-600 dark:text-slate-300 block line-clamp-2" title="{{ $c->description }}">
                                    {{ $c->description }}
                                </span>
                            </td>
                            <td class="text-right">
                                @if($c->voided_at)
                                    <div class="inline-flex flex-col items-end">
                                        <span class="badge badge-danger">Dibatalkan</span>
                                        <span class="text-[11px] text-red-500 mt-0.5">{{ $c->void_reason }}</span>
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('admin.rewards.void', $c->id) }}" class="inline-flex items-center gap-2">
                                        @csrf
                                        <input class="form-input py-1 px-2.5 text-xs w-36 rounded-lg dark:bg-slate-700" name="reason" maxlength="255" placeholder="Alasan koreksi..." required>
                                        <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('Batalkan kontribusi dan koreksi poinnya?')">
                                            Batalkan
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-6 text-slate-400 text-sm">
                                Belum ada riwayat kontribusi sponsor yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($contributions->hasPages())
            <div class="mt-4">
                {{ $contributions->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
