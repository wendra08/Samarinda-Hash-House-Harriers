"use client";

import { useEffect, useRef, useState } from 'react';
import QRCode from 'qrcode';
import { useAuth } from '@/src/contexts/AuthContext';
import api from '@/src/services/api';
import { saveRegistrationReceipt, importLegacyReceipt } from '@/src/lib/registrationReceipts.mjs';

const money = value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value || 0));
const readLocal = (key, fallback) => { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch { return fallback; } };
const writeLocal = (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* Receipt can still be downloaded. */ } };

export default function MajorEventRegistration({ event, onRegistered, selectedCategory = '', onCategoryChange }) {
    const { user, isLoggedIn, loading: authLoading, login } = useAuth();
    const receiptPanelRef = useRef(null);
    const [showLogin, setShowLogin] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [result, setResult] = useState(null);
    const [activeReceipt, setActiveReceipt] = useState(null);
    const [ownReceipt, setOwnReceipt] = useState(null);
    const [receipts, setReceipts] = useState([]);
    const [forOther, setForOther] = useState(false);
    const [formVersion, setFormVersion] = useState(0);
    const [contact, setContact] = useState({ email: '', phone: '' });
    const [previousContact, setPreviousContact] = useState(null);
    const [guestToken, setGuestToken] = useState('');
    const [needsProof, setNeedsProof] = useState(false);
    const [qrState, setQrState] = useState({ code: '', url: '' });
    const memberAccount = isLoggedIn && user?.role === 'participant';
    const member = memberAccount && !forOther;
    const receiptKey = `sh3-major-receipt-${event.id}`;

    const historyKey = receiptKey + '-history';
    useEffect(() => {
        if (authLoading) return;
        let active = true;
        Promise.resolve().then(async () => {
            let stored = readLocal(historyKey, []);
            if (!Array.isArray(stored)) stored = [];
            const legacy = readLocal(receiptKey, null);
            stored = importLegacyReceipt(stored, legacy, readLocal('sh3-guest-access', {}));
            if (!active) return;
            setReceipts(stored);
            writeLocal(historyKey, stored);
            const previous = readLocal('sh3-registration-contact', null);
            setPreviousContact(previous);
            setResult(null); setActiveReceipt(null); setOwnReceipt(null); setForOther(false);
            if (memberAccount) {
                try {
                    const { data } = await api.get('/my-events');
                    const joined = data.data?.find(item => item.id === event.id);
                    if (active && joined?.order) {
                        const receipt = { event_title: event.title, participant_name: user.name, event_participant_id: joined.order.id,
                            payment_status: joined.order.payment_status || joined.order.status, amount: joined.order.amount,
                            ticket_code: joined.order.ticket_code || joined.order.qr_code, invoice_number: joined.order.invoice_number,
                            hash_number: joined.order.hash_number, community: joined.order.community, run_category: joined.order.run_category };
                        setOwnReceipt(receipt); setResult(receipt); setActiveReceipt({ type: 'member', result: receipt });
                    }
                } catch { /* The registration form remains available. */ }
            } else if (stored.length) {
                const last = stored[stored.length - 1];
                setResult(last.result); setActiveReceipt(last);
            }

            // Refresh any pending guest / "daftarkan orang lain" receipts in the background
            const pendingGuests = stored.filter(
                entry => entry?.type !== 'member' && entry?.email && entry?.token && entry?.result?.payment_status === 'pending'
            );
            if (pendingGuests.length && active) {
                let updatedList = stored;
                for (const entry of pendingGuests) {
                    try {
                        const { data } = await api.post(`/major-events/${event.id}/guest-status`, {
                            email: entry.email,
                            guest_access_token: entry.token,
                        });
                        const refreshed = data.data;
                        updatedList = saveRegistrationReceipt(updatedList, { ...entry, result: refreshed });
                    } catch { /* Keep existing receipt if offline or unreachable. */ }
                }
                if (active) {
                    setReceipts(updatedList);
                    writeLocal(historyKey, updatedList);
                    if (!memberAccount && updatedList.length) {
                        const latestEntry = updatedList[updatedList.length - 1];
                        setResult(latestEntry.result);
                        setActiveReceipt(latestEntry);
                    }
                }
            }
        });
        return () => { active = false; };
    }, [authLoading, memberAccount, event.id, event.title, historyKey, receiptKey, user?.id, user?.name]);

    // Generate QR Code image whenever a confirmed receipt with ticket_code/qr_code is shown
    const activeTicketCode = result && ['confirmed', 'paid', 'free'].includes(result.payment_status)
        ? (result.ticket_code || result.qr_code || '')
        : '';
    const qrDataUrl = activeTicketCode && qrState.code === activeTicketCode ? qrState.url : '';

    useEffect(() => {
        if (!activeTicketCode) return;
        let cancelled = false;
        QRCode.toDataURL(activeTicketCode, {
            width: 300,
            margin: 2,
            color: { dark: '#000000', light: '#ffffff' },
        })
            .then(url => { if (!cancelled) setQrState({ code: activeTicketCode, url }); })
            .catch(() => { if (!cancelled) setQrState({ code: activeTicketCode, url: '' }); });
        return () => { cancelled = true; };
    }, [activeTicketCode]);

    // Auto-poll payment status while viewing a pending receipt (member or guest / "daftarkan orang lain")
    useEffect(() => {
        if (!result || result.payment_status !== 'pending' || !activeReceipt) return;
        let cancelled = false;
        const poll = async () => {
            try {
                if (activeReceipt.type === 'member') {
                    const { data } = await api.get('/my-events');
                    const order = data.data?.find(item => item.id === event.id)?.order;
                    if (!order || cancelled) return;
                    const nextStatus = order.payment_status || order.status;
                    if (nextStatus !== 'pending') {
                        const updated = {
                            ...result,
                            payment_status: nextStatus,
                            ticket_code: order.ticket_code || order.qr_code,
                            qr_code: order.qr_code || order.ticket_code,
                            amount: order.amount,
                            invoice_number: order.invoice_number,
                        };
                        setOwnReceipt(updated);
                        setResult(updated);
                        setActiveReceipt({ type: 'member', result: updated });
                    }
                } else if (activeReceipt.email && activeReceipt.token) {
                    const { data } = await api.post(`/major-events/${event.id}/guest-status`, {
                        email: activeReceipt.email,
                        guest_access_token: activeReceipt.token,
                    });
                    const refreshed = data.data;
                    if (!refreshed || cancelled) return;
                    if (refreshed.payment_status !== 'pending') {
                        const updatedEntry = { ...activeReceipt, result: refreshed };
                        const latest = readLocal(historyKey, []);
                        const nextList = saveRegistrationReceipt(Array.isArray(latest) ? latest : [], updatedEntry);
                        setReceipts(nextList);
                        writeLocal(historyKey, nextList);
                        setActiveReceipt(updatedEntry);
                        setResult(refreshed);
                    }
                }
            } catch { /* Silent polling retry */ }
        };
        const intervalId = setInterval(poll, 5000);
        const timeoutId = setTimeout(() => clearInterval(intervalId), 300000);
        return () => {
            cancelled = true;
            clearInterval(intervalId);
            clearTimeout(timeoutId);
        };
    }, [result, activeReceipt, event.id, historyKey]);

    function saveReceipt(entry) {
        const latest = readLocal(historyKey, receipts);
        const updated = saveRegistrationReceipt(Array.isArray(latest) ? latest : receipts, entry);
        setReceipts(updated); writeLocal(historyKey, updated); setActiveReceipt(entry);
    }

    function startRegistration(other) {
        if (!other && ownReceipt) {
            setForOther(false); setResult(ownReceipt); setActiveReceipt({ type: 'member', result: ownReceipt }); setError('');
            return;
        }
        setForOther(other); setResult(null); setActiveReceipt(null); setError(''); setNeedsProof(false);
        setShowLogin(false); setContact({ email: '', phone: '' }); setFormVersion(value => value + 1);
        onCategoryChange?.('');
        setGuestToken(Array.from(crypto.getRandomValues(new Uint8Array(32)), byte => byte.toString(16).padStart(2, '0')).join(''));
    }

    function viewReceipt(entry) {
        setActiveReceipt(entry); setResult(entry.result); setError(''); setForOther(entry.type !== 'member');
        requestAnimationFrame(() => {
            const panel = receiptPanelRef.current;
            panel?.focus({ preventScroll: true });
            panel?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'start' });
        });
    }

    const now = new Date();
    const registrationDate = value => new Intl.DateTimeFormat('id-ID', { dateStyle: 'long', timeStyle: 'short', timeZone: 'Asia/Makassar' }).format(new Date(value)) + ' WITA';
    let closedReason = null;
    if (event.status === 'completed' || new Date(event.end_date) < now) closedReason = ['Acara telah selesai.', 'Halaman ini tetap tersedia sebagai arsip. Pendaftaran tidak lagi dibuka.'];
    else if (!['publish', 'ongoing'].includes(event.status)) closedReason = ['Pendaftaran tidak tersedia.', 'Status acara saat ini tidak menerima pendaftaran.'];
    else if (event.registration_end_date && new Date(event.registration_end_date) < now) closedReason = ['Pendaftaran telah ditutup.', `Batas pendaftaran: ${registrationDate(event.registration_end_date)}.`];
    else if (event.registration_start_date && new Date(event.registration_start_date) > now) closedReason = ['Pendaftaran belum dibuka.', `Formulir tersedia mulai ${registrationDate(event.registration_start_date)}. Kembali dan muat ulang halaman setelah waktu tersebut.`];
    else if (event.remaining_quota === 0) closedReason = ['Kuota peserta sudah penuh.', 'Hubungi panitia untuk informasi ketersediaan tempat.'];
    const membershipActive = member && user.membership_type && user.membership_type !== 'none' && user.membership_end_date && new Date(user.membership_end_date).getTime() >= new Date().setHours(0, 0, 0, 0);
    const memberPrice = event.member_price !== null && event.member_price !== undefined ? Number(event.member_price) : Number(event.price);
    const effectivePrice = (membershipActive && !forOther) ? memberPrice : Number(event.price);
    const paid = effectivePrice > 0;

    async function handleLogin(e) {
        e.preventDefault(); setBusy(true); setError('');
        const form = new FormData(e.currentTarget);
        try { await login(form.get('username'), form.get('password')); setShowLogin(false); setResult(null); }
        catch (err) { setError(err.message || 'Login gagal.'); }
        finally { setBusy(false); }
    }

    async function submit(e) {
        e.preventDefault(); setBusy(true); setError('');
        const form = new FormData(e.currentTarget);
        const email = contact.email.trim().toLowerCase();
        form.set('consent', '1');
        if (!member) {
            form.set('contact_email', email);
            const token = guestToken || Array.from(crypto.getRandomValues(new Uint8Array(32)), byte => byte.toString(16).padStart(2, '0')).join('');
            setGuestToken(token);
            form.set('guest_access_token', token);
        }
        const proof = form.get('payment_proof');
        if (proof && proof.size === 0) form.delete('payment_proof');
        try {
            const { data } = await api.post(`/major-events/${event.id}/${member ? 'register' : 'guest-register'}`, form, { headers: { 'Content-Type': 'multipart/form-data' } });
            const { guest_access_token: token, ...receipt } = data.data;
            if (!member) {
                const entry = { email, token, type: 'guest', result: receipt };
                saveReceipt(entry);
                const savedContact = { email, phone: contact.phone };
                writeLocal('sh3-registration-contact', savedContact); setPreviousContact(savedContact);
            } else { setOwnReceipt(receipt); setActiveReceipt({ type: 'member', result: receipt }); }
            setResult(receipt);
            onRegistered();
        } catch (err) {
            const errors = err.response?.data?.errors;
            if (errors?.payment_proof) setNeedsProof(true);
            setError(errors ? Object.values(errors).flat().join('\n') : err.response?.data?.message || 'Pendaftaran gagal. Periksa koneksi dan coba lagi.');
        } finally { setBusy(false); }
    }

    async function refreshStatus() {
        setBusy(true); setError('');
        try {
            let receipt;
            if (activeReceipt?.type === 'member') {
                const { data } = await api.get('/my-events');
                const order = data.data.find(item => item.id === event.id)?.order;
                if (!order) throw new Error('Pendaftaran tidak ditemukan.');
                receipt = { ...result, payment_status: order.payment_status || order.status, ticket_code: order.ticket_code || order.qr_code, amount: order.amount, invoice_number: order.invoice_number };
                setOwnReceipt(receipt);
            } else {
                const { data } = await api.post(`/major-events/${event.id}/guest-status`, { email: activeReceipt.email, guest_access_token: activeReceipt.token });
                receipt = data.data;
                saveReceipt({ ...activeReceipt, result: receipt });
            }
            setResult(receipt);
        } catch (err) { setError(err.response?.data?.message || err.message || 'Status belum dapat diperiksa.'); }
        finally { setBusy(false); }
    }

    function downloadReceipt() {
        const confirmed = ['confirmed', 'paid', 'free'].includes(result.payment_status);
        const ticket = result.ticket_code || result.qr_code;
        const content = `${result.event_title}\nPeserta: ${result.participant_name}\nNo. Hash: ${result.hash_number || "-"}\nKomunitas: ${result.community || "-"}\nKategori lari: ${result.run_category || "-"}\nNomor pendaftaran: ${result.event_participant_id || '-'}\nInvoice: ${result.invoice_number || '-'}\nStatus: ${result.payment_status}\nBiaya: ${money(result.amount)}\n${confirmed ? `Kode tiket: ${ticket || '-'}` : 'Menunggu konfirmasi panitia. Ini bukan tiket aktif.'}`;
        const url = URL.createObjectURL(new Blob([content], { type: 'text/plain;charset=utf-8' }));
        const link = document.createElement('a'); link.href = url; link.download = `pendaftaran-${event.id}-${result.event_participant_id}.txt`; link.click(); URL.revokeObjectURL(url);
    }

    function downloadQrCode() {
        if (!qrDataUrl || !activeTicketCode) return;
        const safeName = String(result?.participant_name || 'peserta')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '');
        const link = document.createElement('a');
        link.href = qrDataUrl;
        link.download = `tiket-${activeTicketCode}-${safeName || 'peserta'}.png`;
        link.click();
    }

    const [copiedBank, setCopiedBank] = useState(false);
    const bankName = event.payment_bank_name || 'Bank BRI';
    const bankNumber = event.payment_account_number || '206901666666565';
    const bankHolder = event.payment_account_holder || 'Samarinda Hidup Hutan Hijau';

    function copyBankNumber() {
        const clean = String(bankNumber).replace(/\s+/g, '');
        if (navigator?.clipboard?.writeText) {
            navigator.clipboard.writeText(clean).then(() => {
                setCopiedBank(true);
                setTimeout(() => setCopiedBank(false), 2000);
            }).catch(() => {});
        }
    }

    if (authLoading) return <p role="status">Memeriksa akun...</p>;
    const deviceReceipts = ownReceipt ? [{ type: 'member', result: ownReceipt }, ...receipts] : receipts;
    function renderContent() {
    if (result) {
        const confirmed = ['confirmed', 'paid', 'free'].includes(result.payment_status);
        const ticketCode = result.ticket_code || result.qr_code;
        return <div ref={receiptPanelRef} tabIndex={-1} aria-label="Bukti pendaftaran" className="major-success major-receipt-panel">
            <h3>{confirmed ? 'Pendaftaran terkonfirmasi. On-On!' : result.payment_status === 'pending' ? 'Pendaftaran diterima.' : 'Status pendaftaran'}</h3>
            <p>{result.participant_name} · {result.event_title}</p>
            <p>No. Hash: <strong>{result.hash_number || "-"}</strong> &middot; Komunitas: <strong>{result.community || "-"}</strong></p>
            <p>Kategori lari: <strong>{result.run_category || "-"}</strong></p>
            <p><a className="major-btn ghost major-account-toggle" href={`/major-events/${event.id}/entries`}>Lihat Entry List <span aria-hidden="true">&rarr;</span></a></p>
            <p>Status: <strong>{result.payment_status}</strong> · Biaya: {money(result.amount)}</p>
            {result.invoice_number && <p>Invoice: {result.invoice_number}</p>}
            {confirmed && ticketCode ? (
                <div className="major-qr-ticket">
                    <span className="major-qr-badge">QR Code Tiket Aktif</span>
                    <div className="major-qr-frame">
                        {qrDataUrl ? (
                            <img src={qrDataUrl} alt={`QR Code tiket ${result.participant_name}`} className="major-qr-image" />
                        ) : (
                            <p className="major-muted">Menyiapkan QR Code...</p>
                        )}
                    </div>
                    <p className="major-receipt">Kode tiket: <strong>{ticketCode}</strong></p>
                    <p className="major-qr-hint">Tunjukkan QR Code ini kepada panitia saat check-in di lokasi event.</p>
                    {qrDataUrl && (
                        <button type="button" className="major-btn" onClick={downloadQrCode}>
                            Download QR Code
                        </button>
                    )}
                </div>
            ) : (
                <p>Pembayaran akan diperiksa panitia. Simpan bukti pendaftaran ini dan cek status secara berkala. QR Code tiket aktif otomatis setelah pembayaran dikonfirmasi.</p>
            )}
            <div className="major-actions">
                <button className="major-btn ghost major-account-toggle" disabled={busy} onClick={() => startRegistration(true)}>Daftarkan Peserta Lain</button>
                <button className="major-btn ghost" onClick={downloadReceipt}>Simpan Bukti Pendaftaran</button>
                <button className="major-btn ghost" disabled={busy} onClick={refreshStatus}>{busy ? 'Memeriksa...' : 'Cek Status'}</button>
            </div>
            {error && <p role="alert" className="major-error">{error}</p>}
        </div>;
    }
    if (closedReason) return <div className="major-panel" role="status"><h3>{closedReason[0]}</h3><p>{closedReason[1]}</p></div>;

    return <div className="major-two-col">
        <aside className="major-registration-sidebar">
            <section className="major-panel">
                <h3>{memberAccount ? `Halo, ${user.name}.` : 'Sudah punya akun SH3?'}</h3>
                <p>{memberAccount && forOther ? 'Isi identitas orang yang akan ikut. Pendaftaran ini tidak menggunakan identitas atau manfaat membership akunmu.' : member ? 'Data profilmu digunakan langsung untuk mendaftar. Tidak perlu mengisi ulang identitas.' : 'Masuk untuk menggunakan profil peserta yang sudah tersimpan. Belum punya akun? Isi formulir peserta umum tanpa membuat akun.'}</p>
                {!memberAccount && <button type="button" className="major-btn ghost major-account-toggle" onClick={() => { setShowLogin(!showLogin); setError(''); }}>{showLogin ? 'Daftar sebagai peserta umum' : 'Masuk Akun SH3'}</button>}
                <div className="major-registration-fee"><h3>Biaya pendaftaran</h3><strong className="major-price">{paid || needsProof ? money(effectivePrice) : 'Gratis'}</strong><p className="major-muted">{membershipActive && !forOther ? 'Menggunakan tarif khusus Membership SH3.' : 'Tarif peserta umum.'}</p></div>
            </section>
            {(paid || needsProof) && <section className="major-panel major-payment-panel">
                <h3>Transfer ke rekening panitia</h3>
                <dl className="major-bank-details">
                    <div><dt>Bank</dt><dd>{bankName}</dd></div>
                    <div><dt>No. Rekening</dt><dd className="major-bank-number">{bankNumber}</dd></div>
                    <div><dt>Atas Nama</dt><dd>{bankHolder}</dd></div>
                </dl>
                <div style={{ marginTop: '0.75rem' }}>
                    <button type="button" className="major-btn ghost major-account-toggle" onClick={copyBankNumber}>
                        {copiedBank ? 'Nomor Rekening Tersalin!' : 'Salin Nomor Rekening'}
                    </button>
                </div>
                <p className="major-transfer-instructions">Cantumkan <strong>nama lengkap + kategori</strong> pada berita transfer (contoh: &quot;Budi Santoso Medium&quot;). Setelah transfer, unggah bukti pembayaran pada formulir pendaftaran. Status pendaftaran dapat dicek melalui tombol Cek Status setelah mendaftar; peserta yang sudah terkonfirmasi tampil di halaman <a href={`/major-events/${event.id}/entries`}>Entry List</a>.</p>
            </section>}
        </aside>
        {showLogin && !member ? <form className="major-form major-panel" onSubmit={handleLogin}><h3>Masuk Akun SH3</h3><label>Username<input name="username" autoComplete="username" required /></label><label className="major-field">Password<input name="password" type="password" autoComplete="current-password" required /></label>{error && <p role="alert" className="major-error">{error}</p>}<button className="major-btn major-field" disabled={busy}>{busy ? 'Memproses...' : 'Masuk'}</button></form> : <form key={formVersion} className="major-form major-panel" onSubmit={submit}>
            <h3>{member ? 'Konfirmasi Pendaftaran Saya' : 'Data Peserta'}</h3>
            <label className="major-field">Kota asal<input name="city" placeholder="Contoh: Samarinda" maxLength={100} required /><span className="major-form-note">Nama kota ini ditampilkan pada Entry List. Jangan isi alamat lengkap di sini.</span></label>
            {!!event.run_categories?.length && <label className="major-field">Kategori lari<select name="run_category_id" value={selectedCategory} onChange={e => onCategoryChange(e.target.value)} required><option value="" disabled>Pilih kategori lari</option>{event.run_categories.map(category => <option key={category.id} value={category.id}>{category.name}</option>)}</select></label>}
            {!member && <div className="major-form-grid">
                <label>Nama lengkap<input name="name" autoComplete="name" maxLength={255} required /></label>
                <label>Jenis kelamin<select name="gender" defaultValue="" required><option value="" disabled>Pilih</option><option value="male">Laki-laki</option><option value="female">Perempuan</option></select></label>
                <label>Ukuran jersey<select name="jersey_size" defaultValue="" required><option value="" disabled>Pilih</option>{['XS', 'S', 'M', 'L', 'XL', 'XXL'].map(size => <option key={size}>{size}</option>)}</select></label>
                <label>Kota / alamat asal<input name="address" autoComplete="street-address" maxLength={1000} required /></label>
                <label>Komunitas <span className="major-muted">(opsional)</span><input name="community" placeholder="Nama komunitas kamu" maxLength={255} /><span className="major-form-note">No. Hash peserta umum otomatis ditampilkan sebagai Umum.</span></label>
                <label>Nama kontak darurat<input name="emergency_contact" maxLength={255} required /></label>
                <label>Telepon kontak darurat<input name="emergency_phone" type="tel" maxLength={20} required /></label>
            </div>}
            {!member && <fieldset className="major-contact-fields">
                <legend>Kontak Pendaftaran</legend><p className="major-muted">Kontak orang yang mengurus pendaftaran. Email dan WhatsApp boleh sama untuk beberapa peserta.</p>
                {previousContact && <label><input type="checkbox" onChange={e => setContact(e.target.checked ? { ...previousContact } : { email: '', phone: '' })} />Gunakan kontak WhatsApp dan email sebelumnya</label>}
                <div className="major-form-grid"><label>Email kontak<input name="contact_email" type="email" value={contact.email} onChange={e => setContact({ ...contact, email: e.target.value })} maxLength={255} required /></label><label>WhatsApp kontak<input name="phone" type="tel" value={contact.phone} onChange={e => setContact({ ...contact, phone: e.target.value })} maxLength={20} required /></label></div>
                <p className="major-form-note">Peserta ini didaftarkan sebagai Umum. Untuk memakai identitas dan manfaat member SH3, peserta harus masuk dengan akunnya sendiri.</p>
            </fieldset>}
            {member && <p>No. Hash: <strong>{user.hash_id}</strong> · Komunitas: <strong>SH3</strong></p>}
            {(paid || needsProof) && <><label className="major-field">Metode pembayaran<select name="payment_method" defaultValue="transfer"><option value="transfer">Transfer {bankName}</option></select></label><label className="major-field">Bukti pembayaran<input name="payment_proof" type="file" accept="image/jpeg,image/png,image/webp" required /><span className="major-form-note">JPG, PNG, atau WebP. Maksimal 5 MB.</span></label></>}
            <label className="major-field"><input type="checkbox" name="consent" required />Saya memastikan data yang diberikan benar dan bersedia dihubungi panitia terkait pendaftaran ini.</label>
            {error && <p role="alert" className="major-error">{error}</p>}
            <button className="major-btn major-field" disabled={busy}>{busy ? 'Mengirim pendaftaran...' : member ? 'Daftar Menggunakan Akun SH3' : 'Kirim Pendaftaran'}</button>
        </form>}
    </div>;
    }
    return <>
        {memberAccount && <div className="major-actions major-registration-modes"><button className="major-btn ghost major-account-toggle" aria-pressed={!forOther} disabled={busy} onClick={() => startRegistration(false)}>Daftar untuk saya</button><button className="major-btn ghost major-account-toggle" aria-pressed={forOther} disabled={busy} onClick={() => startRegistration(true)}>Daftarkan orang lain</button></div>}
        {renderContent()}
        {!!deviceReceipts.length && <section className="major-panel major-device-history"><h3>Pendaftaran di perangkat ini</h3><p className="major-muted">Bukti &amp; QR Code peserta umum / peserta lain tersimpan di browser ini. Simpan QR Code masing-masing sebelum menghapus data browser.</p><div className="major-table-scroll"><table className="major-entry-table"><thead><tr><th>Peserta</th><th>Kategori</th><th>Status</th><th>Tiket &amp; QR</th></tr></thead><tbody>{deviceReceipts.map(entry => { const isEntryConfirmed = ['confirmed', 'paid', 'free'].includes(entry.result.payment_status); return <tr key={entry.result.event_participant_id}><td>{entry.result.participant_name}</td><td>{entry.result.run_category || '-'}</td><td>{entry.result.payment_status}</td><td><button className="major-btn ghost major-account-toggle" type="button" aria-label={`Lihat bukti dan QR pendaftaran ${entry.result.participant_name}`} disabled={busy} onClick={() => viewReceipt(entry)}>{isEntryConfirmed ? 'Lihat QR & Bukti' : 'Lihat Bukti'}</button></td></tr>; })}</tbody></table></div></section>}
    </>;
}
