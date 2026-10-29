"use client";
import { useEffect, useRef, useState } from 'react';
import { useAuth } from '@/src/contexts/AuthContext';
import api from '@/src/services/api';

const money = value => `Rp${Number(value).toLocaleString('id-ID')}`;
const statuses = { pending: 'Menunggu Admin Sponsor', pending_finance: 'Menunggu Bendahara', approved: 'Disetujui', rejected: 'Ditolak', voided: 'Kontribusi dibatalkan' };
function requestId() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    const hex = Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('');
    return `${hex.slice(0,8)}-${hex.slice(8,12)}-${hex.slice(12,16)}-${hex.slice(16,20)}-${hex.slice(20)}`;
}

export default function MajorEventSponsorApplication({ event }) {
    const { user, isLoggedIn, loading, login } = useAuth();
    const member = isLoggedIn && user?.role === 'participant';
    const [open, setOpen] = useState(false);
    const [kind, setKind] = useState('money');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [historyError, setHistoryError] = useState('');
    const [message, setMessage] = useState('');
    const [history, setHistory] = useState(null);
    const [page, setPage] = useState(1);
    const [revision, setRevision] = useState(0);
    const key = useRef(null);
    const closed = !['publish','ongoing'].includes(event.status) || new Date(event.end_date).getTime() < new Date().getTime();
    const rows = history?.owner === user?.id && history?.eventId === event.id ? history.data : null;
    const pending = rows?.some(row => ['pending','pending_finance'].includes(row.status));

    useEffect(() => {
        if (!member) return;
        let active = true;
        api.get(`/major-events/${event.id}/sponsor-applications`, { params: { page } })
            .then(({data}) => { if (active) { setHistory({...data, owner:user.id, eventId:event.id}); setHistoryError(''); } })
            .catch(() => { if (active) setHistoryError('Riwayat pengajuan belum dapat dimuat.'); });
        return () => { active = false; };
    }, [member, user?.id, event.id, page, revision]);

    async function signIn(e) {
        e.preventDefault(); setBusy(true); setError('');
        const data = new FormData(e.currentTarget);
        try { await login(data.get('username'), data.get('password')); }
        catch (err) { setError(err.message || 'Login gagal.'); }
        finally { setBusy(false); }
    }
    async function submit(e) {
        e.preventDefault(); setBusy(true); setError(''); setMessage('');
        const form = e.currentTarget;
        const data = new FormData(form);
        key.current ||= requestId();
        data.set('request_key',key.current);
        for (const field of ['logo','proof']) if (!data.get(field)?.size) data.delete(field);
        try {
            const response = await api.post(`/major-events/${event.id}/sponsor-applications`,data,{headers:{'Content-Type':'multipart/form-data'}});
            setMessage(response.data.message); key.current=null; form.reset(); setKind('money'); setOpen(false); setPage(1); setRevision(n=>n+1);
        } catch (err) {
            const errors=err.response?.data?.errors;
            setError(errors ? Object.values(errors).flat().join(' ') : err.response?.data?.message || 'Pengajuan belum berhasil dikonfirmasi. Coba kirim ulang; pengajuan yang sudah diterima tidak dibuat dua kali.');
            setRevision(n=>n+1);
        } finally { setBusy(false); }
    }
    return <div className="major-sponsor-application">
        <div className="major-panel">
            <h3>Jadi bagian dari acara ini.</h3>
            <p>Member SH3 dapat menjadi sponsor atas nama sendiri atau usaha, melalui uang maupun barang. Pengajuan ditinjau Admin Sponsor, kemudian penerimaan dan nilainya diverifikasi Bendahara. Setelah kedua tahap selesai, poin masuk ke profil member.</p>
            {loading ? <p role="status">Memeriksa akun...</p> : closed ? <p>Pengajuan sponsor ditutup karena acara sudah selesai atau tidak tersedia.</p> : <button type="button" className="major-btn ghost major-account-toggle" disabled={busy || pending} aria-expanded={open} aria-controls={`sponsor-form-${event.id}`} onClick={()=>{setOpen(v=>!v);setError('');}}>{pending?'Pengajuan Menunggu Verifikasi':open?'Tutup Formulir':'Jadi Sponsor Acara Ini'}</button>}
            {message && <p role="status">{message}</p>}
            {open && !closed && <div id={`sponsor-form-${event.id}`} className="major-field">
                {!isLoggedIn ? <form className="major-form" onSubmit={signIn}><h3>Masuk Akun SH3</h3><p>Pengajuan dan poin sponsor akan terhubung ke akunmu.</p><div className="major-form-grid"><label>Username<input name="username" autoComplete="username" required /></label><label>Password<input type="password" name="password" autoComplete="current-password" required /></label></div><button className="major-btn major-field" disabled={busy}>{busy?'Memproses...':'Masuk & Lanjutkan'}</button></form> : !member ? <p>Gunakan akun peserta SH3 untuk mengajukan sponsor dan memperoleh poin.</p> : pending ? <p>Panitia sedang memeriksa pengajuanmu. Statusnya tersedia di bawah.</p> : <form className="major-form" onSubmit={submit}>
                    <h3>Pengajuan sponsor ? {event.title}</h3><p>Pengaju dan penerima poin: <strong>{user.name}</strong>. Tier sponsor acara ditentukan panitia.</p>
                    <div className="major-form-grid">
                        <label>Nama sponsor / usaha<input name="sponsor_name" maxLength={255} defaultValue={user.name} required /></label>
                        <label>Nomor WhatsApp<input name="contact_phone" type="tel" maxLength={20} defaultValue={user.phone || ''} required /></label>
                        <label>Bentuk kontribusi<select name="kind" value={kind} onChange={e=>setKind(e.target.value)}><option value="money">Uang</option><option value="goods">Barang</option></select></label>
                        <label>{kind==='money'?'Nominal kontribusi (Rp)':'Taksiran nilai barang (Rp, opsional)'}<input name="proposed_value" type="number" min={1} max={1000000000} step={1} required={kind==='money'} /></label>
                        <label>Logo sponsor (opsional)<input name="logo" type="file" accept="image/png,image/jpeg,image/webp" /><span className="major-form-note">JPG, PNG, atau WebP, maksimal 2 MB. Ditampilkan setelah disetujui.</span></label>
                        <label>Bukti kontribusi (opsional)<input name="proof" type="file" accept="image/png,image/jpeg,image/webp" /><span className="major-form-note">Bukti transfer atau foto penyerahan barang, maksimal 5 MB. Hanya dapat dibuka petugas verifikasi.</span></label>
                    </div>
                    <label className="major-field">Rincian kontribusi<textarea name="description" maxLength={2000} rows={4} required placeholder="Contoh: 20 dus air mineral, jadwal penyerahan, atau keterangan transfer." /></label>
                    <p className="major-form-note">Koordinasikan penyerahan uang/barang melalui kontak panitia pada bagian Info. Nilai akhir barang ditetapkan admin. Poin belum masuk selama pengajuan menunggu verifikasi.</p>
                    <button className="major-btn major-field" disabled={busy}>{busy?'Mengirim...':'Kirim Pengajuan Sponsor'}</button>
                </form>}
                {error && <p role="alert" className="major-error">{error}</p>}
            </div>}
        </div>
        {member && <div className="major-panel major-field"><div className="major-sponsor-history-heading"><h3>Pengajuan sponsor saya</h3><button type="button" className="major-btn ghost major-account-toggle" onClick={()=>setRevision(v=>v+1)}>Cek Status</button></div>
            {historyError && <p role="alert" className="major-error">{historyError}</p>}
            {!rows && !historyError && <p role="status">Memuat pengajuan...</p>}
            {rows?.length === 0 && <p>Belum ada pengajuan untuk acara ini.</p>}
            {rows?.map(row=><article className="major-sponsor-request" key={row.id}><h4>#{row.id} ? {row.sponsor_name}</h4><p><strong>{statuses[row.status]}</strong> ? {row.kind==='goods'?'Barang':'Uang'}{row.proposed_value ? ` ? Pengajuan ${money(row.proposed_value)}` : ''}</p>{row.status==='approved' && <p>Nilai terverifikasi {money(row.verified_value)} ? Tier {row.tier==='partner'?'Mitra':row.tier} ? <strong>+{row.points} poin sponsor</strong></p>}{row.sponsor_review_note && <p>Catatan Admin Sponsor: {row.sponsor_review_note}</p>}{row.review_note && <p>Catatan panitia: {row.review_note}</p>}</article>)}
            {rows && history.last_page > 1 && <div className="major-actions"><button className="major-btn ghost" disabled={page<=1} onClick={()=>setPage(p=>p-1)}>Sebelumnya</button><span>{page} / {history.last_page}</span><button className="major-btn ghost" disabled={page>=history.last_page} onClick={()=>setPage(p=>p+1)}>Berikutnya</button></div>}
        </div>}
    </div>;
}
