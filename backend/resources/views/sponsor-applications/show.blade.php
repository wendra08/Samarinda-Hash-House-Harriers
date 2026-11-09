@extends('layouts.app')
@section('title', 'Periksa Pengajuan Sponsor #'.$application->id)
@section('subtitle', $application->event->title)
@section('content')
<a class="btn btn-secondary mb-6" href="{{ route('admin.sponsor-applications.index') }}">Kembali ke pengajuan</a>
@if($errors->any())<div class="card mb-6"><div class="card-body">@foreach($errors->all() as $error)<p class="form-error">{{ $error }}</p>@endforeach</div></div>@endif
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<div class="card"><div class="card-body">
<h3 class="card-header-title">{{ $application->sponsor_name }}</h3>
@if($application->logo)<img class="h-32 w-32 object-contain my-4" src="{{ Storage::disk('public')->url($application->logo) }}" alt="Logo sponsor">@endif
<p>Member: <strong>{{ $application->participant->name }}</strong> / No. Hash {{ $application->participant->hash_id }}</p>
<p>Kontak: {{ $application->contact_phone }}</p><p>Bentuk: {{ $application->kind==='goods'?'Barang':'Uang' }}</p>
<p>Nominal / taksiran pengaju: {{ $application->proposed_value?'Rp'.number_format($application->proposed_value,0,',','.'):'Belum ditentukan' }}</p>
<p class="whitespace-pre-line my-4">{{ $application->description }}</p>
@if($application->proof)<a class="btn btn-secondary" target="_blank" rel="noopener" href="{{ route('admin.sponsor-applications.proof',$application->id) }}">Lihat bukti kontribusi</a>@else<p class="form-hint">Tidak ada bukti terlampir. Pastikan penerimaan uang/barang melalui koordinasi dengan pengaju sebelum menyetujui.</p>@endif
</div></div>
<div class="card"><div class="card-body">
@php($canSponsor=in_array(auth()->user()->role,['sponsor','admin_full_access']))
@php($canFinance=in_array(auth()->user()->role,['bendahara','admin_full_access']))
<h3 class="card-header-title">Persetujuan bertahap</h3>
<p>1. Admin Sponsor memeriksa identitas, logo, dan tier acara.</p>
<p>2. Bendahara memeriksa penerimaan serta nilai uang/barang. Sponsor dan poin aktif setelah tahap ini selesai.</p>
@if($application->sponsor_reviewed_at)
<p class="my-4"><strong>Tahap 1 selesai:</strong> {{ $application->sponsorReviewer?->name ?? 'Petugas' }} &bull; {{ $application->sponsor_reviewed_at->format('d/m/Y H:i') }}<br>Tier: {{ $application->tier }}<br>Data sponsor: {{ $application->sponsor?->name ?? "Sponsor baru dari pengajuan" }}<br>{{ $application->sponsor_review_note }}</p>
@endif
@if($application->status==='pending' && $canSponsor)
<form method="POST" action="{{ route('admin.sponsor-applications.review',$application->id) }}">@csrf
<label class="form-label">Tier sponsor acara<select name="tier" class="form-select" required><option value="">Pilih tier</option>@foreach(['platinum'=>'Platinum','gold'=>'Gold','silver'=>'Silver','partner'=>'Mitra'] as $value=>$label)<option value="{{ $value }}" @selected(old('tier')===$value)>{{ $label }}</option>@endforeach</select></label>
<label class="form-label">Data sponsor<select name="sponsor_id" class="form-select"><option value="">Buat sponsor baru saat verifikasi selesai</option>@foreach($sponsors as $s)<option value="{{ $s->id }}" @selected(old('sponsor_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></label>
<p class="form-hint">Pilih sponsor lama jika usaha yang sama sudah tercatat. Nama/logo sponsor lama tetap digunakan. Sponsor baru hanya tampil pada event terkait.</p>
<label class="form-label">Catatan tinjauan untuk member dan Bendahara<textarea class="form-textarea" name="review_note" maxlength="2000">{{ old('review_note') }}</textarea></label>
<button class="btn btn-primary mt-4">Setujui tahap 1 & teruskan ke Bendahara</button></form>
@elseif($application->status==='pending_finance' && $canFinance)
<h3 class="card-header-title">Tahap 2 &mdash; Verifikasi Bendahara</h3>
<form method="POST" action="{{ route('admin.sponsor-applications.approve',$application->id) }}">@csrf
<label class="form-label">Nilai kontribusi terverifikasi (Rp)<input class="form-input" type="number" name="verified_value" min="1" max="1000000000" required value="{{ old('verified_value',$application->proposed_value) }}"></label>
<p class="form-hint">Untuk barang, tetapkan nilai rupiahnya. Poin memakai kurs saat verifikasi akhir. Tier dan data sponsor mengikuti hasil tahap 1.</p>
<label class="form-label">Catatan verifikasi untuk member<textarea class="form-textarea" name="review_note" maxlength="2000">{{ old('review_note') }}</textarea></label>
<label class="flex items-start gap-2 my-4"><input type="checkbox" name="received" value="1" required> Uang/barang sudah diterima dan nilainya sudah diverifikasi.</label>
<button class="btn btn-primary">Selesaikan verifikasi & tambahkan poin</button></form>
@elseif(in_array($application->status,['pending','pending_finance']))
<p class="my-4">{{ $application->status==='pending'?'Menunggu tinjauan Admin Sponsor.':'Menunggu verifikasi Bendahara. Poin belum diberikan.' }}</p>
@else
<h3 class="card-header-title">{{ $application->status==='approved'?'Disetujui':'Ditolak' }}</h3>
<p>{{ $application->review_note }}</p>
<p>Diproses oleh {{ $application->financeReviewer?->name ?? 'Petugas' }} pada {{ $application->reviewed_at?->format('d/m/Y H:i') }}.</p>
@if($application->status==='approved' && !$application->sponsor_reviewed_at)<p class="form-hint">Disetujui melalui alur lama sebelum persetujuan bertahap diberlakukan.</p>@endif
@if($application->contribution)
<p>Nilai terverifikasi: Rp{{ number_format($application->verified_value,0,',','.') }}</p><p>Tier acara: {{ $application->tier }}</p>
<p>Poin member: {{ $application->contribution->member_points }}</p><p>Referensi: {{ $application->contribution->reference }}</p>
@if($application->contribution->voided_at)<p class="form-error">Kontribusi dibatalkan: {{ $application->contribution->void_reason }}</p>@endif
<a class="btn btn-secondary mt-4" href="{{ route('admin.rewards.index') }}">Lihat riwayat / koreksi kontribusi</a>
@endif
@endif
@if(($application->status==='pending' && $canSponsor) || ($application->status==='pending_finance' && $canFinance))
<hr class="my-6"><form method="POST" action="{{ route('admin.sponsor-applications.reject',$application->id) }}">@csrf<label class="form-label">Alasan penolakan<textarea class="form-textarea" name="review_note" maxlength="2000" required></textarea></label><button class="btn btn-secondary mt-4">Tolak pengajuan pada tahap ini</button></form>
@endif
</div></div></div>
@endsection
