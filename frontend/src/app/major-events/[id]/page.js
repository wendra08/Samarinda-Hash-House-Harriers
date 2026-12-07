"use client";

import { use, useEffect, useState } from "react";
import Link from "next/link";
import api from "@/src/services/api";
import MajorEventSponsorApplication from "@/src/components/MajorEventSponsorApplication";
import MajorEventRegistration from "@/src/components/MajorEventRegistration";
import "../major-event.css";
import MajorEventHeader from "@/src/components/MajorEventHeader";
import { groupEventSponsors, eventMap } from "@/src/lib/majorEventContent.mjs";

const rupiah = (value) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value || 0));
const date = (value) => value ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'long', timeStyle: 'short', timeZone: 'Asia/Makassar' }).format(new Date(value)) + ' WITA' : 'Akan diumumkan';

function Countdown({ start, end }) {
    const [now, setNow] = useState(null);
    useEffect(() => {
        const tick = () => setNow(Date.now());
        tick();
        const timer = setInterval(tick, 1000);
        return () => clearInterval(timer);
    }, []);
    if (now === null) return <p className="major-countdown-label">Menuju hari acara</p>;
    if (now >= new Date(start).getTime()) return <p className="major-countdown-label">{now > new Date(end).getTime() ? 'Acara telah selesai. Sampai jumpa di event berikutnya!' : 'Acara sedang berlangsung. On-On!'}</p>;
    const remaining = Math.max(0, Math.floor((new Date(start).getTime() - now) / 1000));
    return <div className="major-countdown">{[[Math.floor(remaining / 86400), 'Hari'], [Math.floor(remaining / 3600) % 24, 'Jam'], [Math.floor(remaining / 60) % 60, 'Menit'], [remaining % 60, 'Detik']].map(([value, label]) => <div key={label}><strong>{String(value).padStart(2, '0')}</strong><span>{label}</span></div>)}</div>;
}

export default function MajorEventPage({ params }) {
    const { id } = use(params);
    const [event, setEvent] = useState(null);
    const [error, setError] = useState('');





    const [reload, setReload] = useState(0);
    const [selectedCategory, setSelectedCategory] = useState('');

    useEffect(() => {
        let active = true;
        api.get(`/major-events/${id}`)
            .then(({ data }) => { if (active) setEvent(data.data); })
            .catch((err) => { if (active) setError(err.response?.status === 404 ? 'Major event tidak ditemukan atau belum dipublikasikan.' : 'Informasi event gagal dimuat. Silakan muat ulang halaman.'); });
        return () => { active = false; };
    }, [id, reload]);



    if (error || !event) return <main className="major-site major-loading"><p role={error ? 'alert' : 'status'}>{error || 'Memuat major event...'}</p>{error && <button className="major-btn" onClick={() => { setError(''); setReload(value => value + 1); }}>Coba Lagi</button>}<Link href="/events/major">Kembali ke semua major events</Link></main>;

    const sponsors = event.sponsors || [];
    const schedules = [...(event.schedules || [])].sort((a, b) => a.order_number - b.order_number);
    const map = eventMap(event);
    const sponsorGroups = groupEventSponsors(sponsors);
    const runCategories = event.run_categories || [];

    return <div className="major-site" id="top">
        <MajorEventHeader event={event} />

        <main>
            <section className="major-hero">
                <div className="major-wrap major-hero-grid">
                    <div><p className="major-eyebrow">On-On · Samarinda, Kalimantan Timur</p><h1>{event.title}<br /><em>Berlari, bersama, kembali ke alam.</em></h1><p className="major-lede">Terbuka untuk keluarga besar SH3 dan peserta umum. Bergabunglah dalam pengalaman lari dan kebersamaan di alam terbuka.</p><div className="major-meta"><span>{date(event.start_date)}</span><a href={map.link} target="_blank" rel="noopener noreferrer">{event.location || 'Lokasi akan diumumkan'}</a></div><Countdown start={event.start_date} end={event.end_date} /><div className="major-actions"><a href="#daftar" className="major-btn">Daftar Sekarang</a><a href="#kategori" className="major-btn ghost">Kategori & Harga</a></div></div>
                    <img className="major-poster" src={event.event_logo_url || event.banner_url || event.image_url || '/assets/images/sh3logo.png'} alt={event.title} />
                </div>
            </section>

            <section id="tentang" className="major-section"><div className="major-wrap"><p className="major-eyebrow">Tentang Acara</p><h2>Bukan sekadar lari.</h2><div className="major-two-col"><p className="major-description">{event.description || 'Berlari, bertemu teman, dan merayakan kebersamaan bersama Samarinda Hash House Harriers.'}</p><aside className="major-panel"><h3>On-On, untuk semua.</h3><p>Sudah punya akun SH3? Masuk dan gunakan data peserta yang sudah tersimpan. Peserta umum dapat mengikuti alur pendaftaran di bawah.</p>{Array.isArray(event.key_points) && <ul>{event.key_points.filter(point => typeof point === 'string').map((point, i) => <li key={i}>{point}</li>)}</ul>}</aside></div></div></section>

            <section id="kategori" className="major-section alt"><div className="major-wrap">
                <p className="major-eyebrow">Kategori Lari</p><h2>Pilih langkah dan tantanganmu.</h2>
                <p>Satu biaya registrasi untuk semua kategori. Pilih kategori lari saat mengisi formulir pendaftaran.</p>
                {runCategories.length ? <div className="major-run-grid">{runCategories.map((category, index) => <article className={index === 1 ? 'major-run-card featured' : 'major-run-card'} key={category.id}><h3>{category.name}</h3><strong>{category.subtitle}</strong><ul>{(category.description || '').split('\n').filter(Boolean).map((line, i) => <li key={i}>{line}</li>)}</ul><a href="#daftar" className={index === 1 ? 'major-btn' : 'major-btn ghost'} onClick={() => setSelectedCategory(category.id)}>Pilih {category.name}</a></article>)}</div> : <p>Kategori lari akan diumumkan panitia.</p>}
                <div className="major-price-summary">
                    <div><span>Peserta umum</span><strong>{Number(event.price) > 0 ? rupiah(event.price) : 'Gratis'}</strong></div>
                    <div><span>Peserta SH3 (Membership)</span><strong>{(() => { const mp = event.member_price !== null && event.member_price !== undefined ? Number(event.member_price) : Number(event.price); return mp > 0 ? rupiah(mp) : 'Gratis'; })()}</strong></div>
                    {(event.payment_bank_name || event.payment_account_number) && (
                        <div>
                            <span>Rekening Pembayaran ({event.payment_bank_name || 'Bank Transfer'})</span>
                            <strong>{event.payment_account_number || '-'}{event.payment_account_holder ? ` · a.n. ${event.payment_account_holder}` : ''}</strong>
                        </div>
                    )}
                    <p>Kuota: {event.quota ? event.remaining_quota + ' tempat tersisa' : 'Tanpa batas kuota'}</p>
                </div>
            </div></section>

            <section id="jadwal" className="major-section"><div className="major-wrap"><p className="major-eyebrow">Rundown Acara</p><h2>Susunan hari-H.</h2><p>{date(event.start_date)} - {date(event.end_date)}</p>
                {event.rundown_pdf_url ? <div className="major-panel"><a className="major-btn" href={event.rundown_pdf_url} target="_blank" rel="noopener noreferrer">Lihat Rundown PDF</a><p className="major-muted">Klik tombol untuk melihat rundown di tab baru.</p></div> : schedules.length ? <div className="major-schedule">{schedules.map(schedule => <article key={schedule.id} className="major-panel"><span>{schedule.start_time} - {schedule.end_time}</span><h3>{schedule.title}</h3><p>{schedule.description}</p></article>)}</div> : <p>Rundown terperinci akan diumumkan panitia.</p>}
                {event.participant_notes && <aside className="major-panel major-event-notes"><h3>Catatan Peserta &amp; Panitia</h3><p>{event.participant_notes}</p></aside>}
            </div></section>

            <section id="rute" className="major-section alt"><div className="major-wrap"><p className="major-eyebrow">Rute</p><h2>{event.route_title || event.location || 'Lokasi acara'}</h2><div className="major-panel major-route-grid"><div><p className="major-description">{event.route_description || 'Informasi rute akan diumumkan panitia.'}</p><div className="major-route-stats">
                {event.route_elevation !== null && <div><strong>+{event.route_elevation}m</strong><span>Elevasi gain</span></div>}
                {event.route_water_stations !== null && <div><strong>{event.route_water_stations}</strong><span>Water station</span></div>}
                {event.route_surface && <div><strong>{event.route_surface}</strong><span>Jenis permukaan</span></div>}
                {event.route_gpx_note && <div><strong>GPX</strong><span>{event.route_gpx_note}</span></div>}
                </div><a className="major-btn ghost" href={map.link} target="_blank" rel="noopener noreferrer">Buka di Google Maps</a></div>{map.embed ? <iframe className="major-map" src={map.embed} title={'Peta ' + (event.location || event.title)} loading="lazy" referrerPolicy="no-referrer-when-downgrade" allowFullScreen /> : <p>Titik peta belum ditentukan.</p>}</div></div></section>

            <section id="sponsor" className="major-section"><div className="major-wrap"><p className="major-eyebrow">Bersama Mitra</p><h2>Sponsor &amp; mitra acara.</h2>{sponsorGroups.length ? sponsorGroups.map(group => <div className={'major-sponsor-tier ' + group.key} key={group.key}><h3>{group.title}</h3><div className="major-sponsors">{group.sponsors.map(sponsor => <article className="major-sponsor-logo" key={sponsor.id}>{sponsor.logo_url && <img src={sponsor.logo_url} alt={sponsor.name} />}<h3>{sponsor.name}</h3></article>)}</div></div>) : <p>Sponsor acara akan diumumkan.</p>}<MajorEventSponsorApplication event={event} /></div></section>

            <section id="daftar" className="major-section alt"><div className="major-wrap"><p className="major-eyebrow">Pendaftaran</p><h2>Isi formulir &amp; unggah bukti transfer.</h2><p>Untuk event berbayar, pendaftaran dikonfirmasi panitia setelah bukti transfer diperiksa.</p><MajorEventRegistration selectedCategory={selectedCategory} onCategoryChange={setSelectedCategory} event={event} onRegistered={() => setReload(value => value + 1)} /></div></section>




            <section id="info" className="major-section"><div className="major-wrap"><p className="major-eyebrow">Info Peserta</p><h2>Persiapkan langkahmu.</h2><div className="major-two-col"><div><h3>Waktu pendaftaran</h3><p>{date(event.registration_start_date)} hingga {date(event.registration_end_date)}.</p><p>Pendaftaran mengikuti kuota dan jadwal acara. Pembayaran berbayar menunggu konfirmasi panitia.</p></div><div><h3>Hubungi SH3</h3><p><a href="https://wa.me/62811588338" target="_blank" rel="noopener noreferrer">WhatsApp: 0811 588 338</a></p><p><a href="mailto:hutanhijausamarindahidup@gmail.com">hutanhijausamarindahidup@gmail.com</a></p></div></div></div></section>
        </main>
        <footer className="major-footer"><div className="major-wrap"><strong>Samarinda Hash House Harriers · On-On!</strong><Link href="/events/major">Lihat Semua Major Events</Link></div></footer>
    </div>;
}
