@extends('layouts.app')
@section('title', 'Pengajuan Sponsor')
@section('subtitle', 'Verifikasi kontribusi member pada major event')
@section('content')
<div class="card mb-6"><div class="card-body"><form method="GET" class="flex flex-wrap items-end gap-4">
<label class="form-label">Status<select name="status" class="form-select">@foreach(['pending'=>'Menunggu Admin Sponsor','pending_finance'=>'Menunggu Bendahara','approved'=>'Disetujui','rejected'=>'Ditolak'] as $value=>$label)<option value="{{ $value }}" @selected($status===$value)>{{ $label }}</option>@endforeach</select></label>
<label class="form-label">Event<select name="event_id" class="form-select"><option value="">Semua event</option>@foreach($events as $event)<option value="{{ $event->id }}" @selected(request('event_id')==$event->id)>{{ $event->title }}</option>@endforeach</select></label><button class="btn btn-primary">Tampilkan</button>
</form></div></div>
<div class="card"><div class="table-wrap overflow-x-auto"><table class="min-w-full"><thead><tr><th>Pengajuan</th><th>Event</th><th>Member</th><th>Sponsor</th><th>Kontribusi</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($applications as $a)<tr><td>#{{ $a->id }}<br>{{ $a->created_at->format('d/m/Y H:i') }}</td><td>{{ $a->event->title }}</td><td>{{ $a->participant->name }}<br>No. Hash {{ $a->participant->hash_id }}</td><td>{{ $a->sponsor_name }}</td><td>{{ $a->kind==='money'?'Uang':'Barang' }}<br>{{ $a->proposed_value?'Rp'.number_format($a->proposed_value,0,',','.'):'Nilai ditentukan admin' }}</td><td>{{ $a->contribution?->voided_at?'Kontribusi dibatalkan':(['pending'=>'Menunggu Admin Sponsor','pending_finance'=>'Menunggu Bendahara','approved'=>'Disetujui','rejected'=>'Ditolak'][$a->status]) }}</td><td><a class="btn btn-primary btn-sm" href="{{ route('admin.sponsor-applications.show',$a->id) }}">Periksa</a></td></tr>
@empty<tr><td colspan="7">Belum ada pengajuan dengan filter ini.</td></tr>@endforelse
</tbody></table></div><div class="card-body">{{ $applications->links() }}</div></div>
@endsection
