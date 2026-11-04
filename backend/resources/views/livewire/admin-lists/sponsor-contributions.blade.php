@if($errors->any())
    <div class="alert alert-error mb-6">
        <div>
            @foreach($errors->all() as $error)
                <p class="text-sm font-medium">{{ $error }}</p>
            @endforeach
        </div>
    </div>
@endif

{{-- KARTU CATAT KONTRIBUSI SPONSOR --}}
<div class="card mb-6">
    <div class="card-header">
        <div>
            <h3 class="card-header-title">Catat Kontribusi Sponsor</h3>
            <p class="text-xs text-slate-500 mt-0.5">Nomor bukti referensi transaksi (CTR-xxx) akan dibuat otomatis oleh sistem.</p>
        </div>
    </div>
    <div class="card-body">
        <p class="text-sm text-slate-600 mb-4">
            Isi nilai uang atau taksiran barang yang disetujui admin. Jika sponsor berasal dari member SH3, pilih profilnya agar poin juga masuk ke saldo member.
        </p>

        <form method="POST" action="{{ route('admin.sponsor-contributions.store') }}">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label font-medium text-slate-700">Sponsor <span class="text-red-500">*</span></label>
                    <select name="sponsor_id" class="form-select mt-1" required>
                        <option value="">Pilih sponsor...</option>
                        @foreach($sponsors as $s)
                            <option value="{{ $s->id }}" @selected(old('sponsor_id') == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label font-medium text-slate-700">Member Penerima Poin <span class="text-xs text-slate-400 font-normal">(opsional)</span></label>
                    <select name="participant_id" class="form-select mt-1">
                        <option value="">Sponsor tanpa akun member</option>
                        @foreach($participants as $p)
                            <option value="{{ $p->id }}" @selected(old('participant_id') == $p->id)>{{ $p->hash_id }} - {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label font-medium text-slate-700">Event Terkait <span class="text-xs text-slate-400 font-normal">(opsional)</span></label>
                    <select name="event_id" class="form-select mt-1">
                        <option value="">Tidak terkait event tertentu</option>
                        @foreach($events as $e)
                            <option value="{{ $e->id }}" @selected(old('event_id') == $e->id)>{{ $e->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label font-medium text-slate-700">Bentuk Kontribusi <span class="text-red-500">*</span></label>
                    <select name="kind" class="form-select mt-1">
                        <option value="money" @selected(old('kind') === 'money')>Uang Tunai</option>
                        <option value="goods" @selected(old('kind') === 'goods')>Barang / Logistik</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="form-label font-medium text-slate-700">Nilai Kontribusi (Rp) <span class="text-red-500">*</span></label>
                    <input name="value" type="number" min="1" step="1" required class="form-input mt-1" placeholder="Contoh: 500000" value="{{ old('value') }}">
                </div>

                <div class="md:col-span-2">
                    <label class="form-label font-medium text-slate-700">Keterangan Barang / Pembayaran <span class="text-red-500">*</span></label>
                    <textarea name="description" maxlength="1000" required class="form-textarea mt-1" rows="3" placeholder="Rincian pembayaran atau barang sponsor...">{{ old('description') }}</textarea>
                </div>
            </div>

            <div class="mt-5">
                <button type="submit" class="btn btn-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    Catat Kontribusi &amp; Tambahkan Poin
                </button>
            </div>
        </form>
    </div>
</div>

{{-- RIWAYAT KONTRIBUSI SPONSOR --}}
<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-header-title">Riwayat Kontribusi Sponsor</h3>
            <p class="text-xs text-slate-500 mt-0.5">Daftar pencatatan kontribusi dan penambahan poin sponsor/member</p>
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
                                <code class="rounded bg-slate-100 px-2 py-1 font-mono text-xs font-semibold text-slate-800">
                                    {{ $c->reference }}
                                </code>
                            </td>
                            <td>
                                <div class="font-semibold text-slate-900">{{ $c->sponsor->name }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">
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
                                <div class="font-medium text-slate-900">
                                    Rp{{ number_format($c->value, 0, ',', '.') }}
                                </div>
                                <span class="badge {{ $c->kind === 'goods' ? 'badge-warning' : 'badge-success' }} mt-0.5">
                                    {{ $c->kind === 'goods' ? 'Barang' : 'Uang' }}
                                </span>
                            </td>
                            <td>
                                <div class="font-bold text-emerald-600">
                                    +{{ number_format($c->points) }} pts
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    Rp{{ number_format($c->point_rate, 0, ',', '.') }}/poin
                                </div>
                            </td>
                            <td class="whitespace-normal max-w-xs">
                                <span class="text-xs text-slate-600 block line-clamp-2" title="{{ $c->description }}">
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
                                    <form method="POST" action="{{ route('admin.sponsor-contributions.void', $c->id) }}" class="inline-flex items-center gap-2">
                                        @csrf
                                        <input class="form-input py-1 px-2.5 text-xs w-36 rounded-lg" name="reason" maxlength="255" placeholder="Alasan koreksi..." required>
                                        <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('Batalkan kontribusi dan koreksi poinnya?')">
                                            Batalkan
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400 text-sm">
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

