@extends('layouts.app')
@section('title', 'Poin & Ranking')
@section('subtitle', 'Poin member, kontribusi sponsor, dan pengaturan konversi')
@section('content')
@if($errors->any())<div class="card mb-6"><div class="card-body">@foreach($errors->all() as $error)<p class="form-error">{{ $error }}</p>@endforeach</div></div>@endif
<div class="card mb-6"><div class="card-body">
<h3 class="card-header-title">Aturan poin</h3>
<p class="form-hint">Rp{{ number_format($settings->rupiah_per_point,0,',','.') }} = 1 poin. Sisa rupiah diakumulasi terpisah untuk transaksi member dan sponsor. Saldo belanja digabung. Ranking sepanjang waktu memakai perolehan bersih, bukan saldo setelah belanja. Tier memakai pencapaian poin tertinggi.</p>
<p class="form-hint">Pembayaran event (termasuk major event), membership, dan uang tunai pembelian merchandise yang dikonfirmasi menghasilkan poin member. Peserta umum tanpa akun tidak memperoleh poin. Transaksi lama tidak dihitung ulang otomatis.</p>
@if(auth()->user()->role === 'admin_full_access')
<form method="POST" action="{{ route('admin.rewards.settings') }}">@csrf @method('PUT')
<div class="form-group"><label class="form-label">Rupiah untuk 1 poin</label><input class="form-input" name="rupiah_per_point" type="number" min="1" required value="{{ old('rupiah_per_point',$settings->rupiah_per_point) }}"></div>
<p class="form-hint">Perubahan berlaku pada transaksi berikutnya. Tier terakhir tidak memiliki batas atas, sehingga poin di atas 500 tetap Gold sampai aturan diubah.</p>
@foreach(old('tiers',$settings->tiers) as $i=>$tier)
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-4"><label class="form-label">Nama tier<input class="form-input" name="tiers[{{ $i }}][name]" value="{{ $tier['name'] }}" required></label><label class="form-label">Mulai dari poin<input class="form-input" type="number" min="0" name="tiers[{{ $i }}][minimum]" value="{{ $tier['minimum'] }}" required></label></div>
@endforeach
<button class="btn btn-primary">Simpan pengaturan</button></form>
@endif
</div></div>
<div class="card mb-6"><div class="card-body"><h3 class="card-header-title">Catat kontribusi sponsor yang sudah diterima</h3>
<p class="form-hint">Isi nilai uang atau taksiran barang yang disetujui admin. Jika sponsor berasal dari member SH3, pilih profilnya agar poin juga masuk ke saldo member. Tier sponsor acara (Platinum/Gold/dll.) berbeda dari poin ini.</p>
<form method="POST" action="{{ route('admin.rewards.contributions') }}">@csrf
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<label class="form-label">Sponsor<select name="sponsor_id" class="form-select" required><option value="">Pilih sponsor</option>@foreach($sponsors as $s)<option value="{{ $s->id }}" @selected(old('sponsor_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></label>
<label class="form-label">Member penerima poin (opsional)<select name="participant_id" class="form-select"><option value="">Sponsor tanpa akun member</option>@foreach($participants as $p)<option value="{{ $p->id }}" @selected(old('participant_id')==$p->id)>{{ $p->hash_id }} ? {{ $p->name }}</option>@endforeach</select></label>
<label class="form-label">Event (opsional)<select name="event_id" class="form-select"><option value="">Tidak terkait event tertentu</option>@foreach($events as $e)<option value="{{ $e->id }}" @selected(old('event_id')==$e->id)>{{ $e->title }}</option>@endforeach</select></label>
<label class="form-label">Bentuk kontribusi<select name="kind" class="form-select"><option value="money" @selected(old('kind')==='money')>Uang</option><option value="goods" @selected(old('kind')==='goods')>Barang</option></select></label>
<label class="form-label">Nilai kontribusi (Rp)<input name="value" type="number" min="1" step="1" required class="form-input" value="{{ old('value') }}"></label>
<label class="form-label">Referensi unik / nomor bukti<input name="reference" maxlength="100" required class="form-input" value="{{ old('reference') }}"></label>
<label class="form-label">Keterangan barang / pembayaran<textarea name="description" maxlength="1000" required class="form-textarea">{{ old('description') }}</textarea></label>
</div><button class="btn btn-primary mt-6">Catat kontribusi & tambahkan poin</button></form></div></div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
@foreach(['Member'=>$members,'Sponsor'=>$sponsorRanks] as $label=>$rows)
<div class="card"><div class="card-body"><h3 class="card-header-title">Ranking {{ $label }}</h3><p class="form-hint">Poin sama mendapat peringkat sama.</p><table class="w-full"><thead><tr><th>Peringkat</th><th>Nama</th><th>Poin</th></tr></thead><tbody>
@php($rank=0) @php($previous=null)
@foreach($rows as $row) @php($position=$rows->firstItem()+$loop->index) @php($rank=$previous===$row->points?$rank:$position) @php($previous=$row->points)
<tr><td>{{ $row->rank }}</td><td>{{ $row->name }}</td><td>{{ $row->points }}</td></tr>
@endforeach
</tbody></table>{{ $rows->withQueryString()->links() }}</div></div>
@endforeach
</div>
<div class="card"><div class="card-body"><h3 class="card-header-title">Riwayat kontribusi sponsor</h3><div class="overflow-x-auto"><table class="w-full"><thead><tr><th>Referensi</th><th>Sponsor / Member</th><th>Event</th><th>Nilai</th><th>Poin</th><th>Keterangan</th><th>Aksi</th></tr></thead><tbody>
@foreach($contributions as $c)<tr><td>{{ $c->reference }}</td><td>{{ $c->sponsor->name }}<br>{{ $c->participant?->name ?? 'Tanpa akun' }}</td><td>{{ $c->event?->title ?? '?' }}</td><td>Rp{{ number_format($c->value,0,',','.') }} ({{ $c->kind==='goods'?'Barang':'Uang' }})</td><td>{{ $c->points }}<br><small>Rp{{ number_format($c->point_rate) }}/poin</small></td><td>{{ $c->description }}</td><td>
@if($c->voided_at)Dibatalkan: {{ $c->void_reason }}@else<form method="POST" action="{{ route('admin.rewards.void',$c->id) }}">@csrf<input class="form-input" name="reason" maxlength="255" placeholder="Alasan koreksi" required><button class="btn btn-secondary" onclick="return confirm('Batalkan kontribusi dan koreksi poinnya?')">Batalkan kontribusi</button></form>@endif
</td></tr>@endforeach</tbody></table></div>{{ $contributions->withQueryString()->links() }}</div></div>
@endsection
