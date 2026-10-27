@extends('layouts.app')
@section('title', 'Peserta Major Event')
@section('subtitle', 'Pendaftaran per acara, terpisah dari profil akun SH3')
@section('content')
<div class="card"><div class="card-body">
    <p class="mb-4">Satu orang dapat mengikuti beberapa event. Daftar ini menampilkan pendaftaran per event, termasuk member SH3 dan peserta umum. Riwayat pembayaran tidak dihapus bersama profil peserta.</p>
    @if(in_array(auth()->user()->role, ['admin_full_access', 'admin_member']))
    <a class="btn btn-secondary mb-4" href="{{ route('admin.participants.index') }}">Profil Akun SH3</a>
    @endif
    <form method="GET" class="grid md:grid-cols-4 gap-3 mb-6">
        <label class="form-label">Acara<select name="event_id" class="form-select"><option value="">Semua major event</option>@foreach($events as $event)<option value="{{ $event->id }}" @selected(($filters['event_id'] ?? '') == $event->id)>{{ $event->title }}</option>@endforeach</select></label>
        <label class="form-label">Peserta<select name="kind" class="form-select"><option value="">Semua peserta</option><option value="member" @selected(($filters['kind'] ?? '') === 'member')>Akun SH3</option><option value="guest" @selected(($filters['kind'] ?? '') === 'guest')>Umum / tanpa akun</option></select></label>
        <label class="form-label">Status<select name="status" class="form-select"><option value="">Semua status</option>@foreach(['pending','confirmed','rejected','refunded'] as $status)<option @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>@endforeach</select></label>
        <button class="btn btn-primary self-end">Tampilkan</button>
    </form>
    <div class="table-wrap overflow-x-auto"><table class="min-w-full"><thead><tr><th>Acara</th><th>Peserta</th><th>No. Hash</th><th>Komunitas</th><th>Kategori</th><th>Kontak</th><th>Status / Invoice</th><th>Pengelolaan</th></tr></thead><tbody>
    @forelse($registrations as $entry)
    <tr><td>{{ $entry->event->title }}</td><td>{{ $entry->participant?->name ?? '-' }}</td><td>{{ $entry->hash_number ?? ($entry->participant?->user_id ? $entry->participant->hash_id : 'Umum') }}</td><td>{{ $entry->community ?? '-' }}</td><td>{{ $entry->run_category_name ?? '-' }}</td><td>{{ $entry->participant?->contact_email ?? $entry->participant?->email ?? '-' }}<br>{{ $entry->participant?->phone ?? '-' }}</td><td>{{ $entry->payment_status }}<br>{{ $entry->payment?->invoice_number ?? 'Tanpa pembayaran' }}</td><td>
        @if($entry->payment_id && in_array(auth()->user()->role, ['admin_full_access','bendahara']))
            <a class="btn btn-secondary btn-sm" href="{{ route('admin.payments.show', $entry->payment_id) }}">Kelola Pembayaran</a>
        @elseif($entry->payment_id)
            <span class="text-sm">Penolakan / refund dikelola Bendahara</span>
        @else
            <span class="text-sm">Pendaftaran tanpa pembayaran</span>
        @endif
    </td></tr>
    @empty <tr><td colspan="8">Belum ada pendaftaran sesuai filter.</td></tr> @endforelse
    </tbody></table></div>
    <div class="mt-4">{{ $registrations->links() }}</div>
</div></div>
@endsection
