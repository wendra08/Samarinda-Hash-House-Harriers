"use client";

import { use, useEffect, useRef, useState } from 'react';
import Link from 'next/link';
import api from '@/src/services/api';
import MajorEventHeader from '@/src/components/MajorEventHeader';
import '../../major-event.css';

export default function MajorEventEntries({ params }) {
    const { id } = use(params);
    const [event, setEvent] = useState(null);
    const [error, setError] = useState('');
    const [attempt, setAttempt] = useState(0);
    const [height, setHeight] = useState(900);
    const frame = useRef(null);
    useEffect(() => {
        let active = true;
        api.get(`/major-events/${id}`).then(({ data }) => { if (active) setEvent(data.data); })
            .catch(() => { if (active) setError('Event tidak ditemukan atau belum dipublikasikan.'); });
        return () => { active = false; };
    }, [id, attempt]);
    useEffect(() => {
        const resize = message => {
            if (message.origin !== window.location.origin || message.source !== frame.current?.contentWindow || message.data?.type !== 'sh3-entry-height') return;
            const nextHeight = Number(message.data.height);
            if (Number.isFinite(nextHeight)) setHeight(Math.min(20000, Math.max(400, nextHeight + 4)));
        };
        window.addEventListener('message', resize);
        return () => window.removeEventListener('message', resize);
    }, []);
    return <div className="major-site">
        {event && <MajorEventHeader event={event} />}
        <main className="major-entry-page">
            <div className="major-entry-shell major-entry-topbar"><Link href={`/major-events/${id}`} className="major-btn ghost major-account-toggle"><span aria-hidden="true">&larr;</span> Kembali ke halaman acara</Link></div>
            {error ? <div className="major-wrap major-error" role="alert"><p>{error}</p><button className="major-btn" onClick={() => { setError(''); setAttempt(value => value + 1); }}>Coba Lagi</button></div> : !event ? <p className="major-wrap" role="status">Memuat Entry List...</p> : <>
                <iframe ref={frame} src={`/event-entry/${id}`} title={`Entry List ${event.title}`} style={{ width: '100%', height, border: 0, display: 'block' }} />
                <div className="major-entry-shell"><nav className="major-entry-bottom-actions" aria-label="Tindakan Entry List"><Link href={`/major-events/${id}#daftar`} className="major-btn">Daftar Event Ini</Link><a className="major-btn ghost major-account-toggle" href={`/event-entry/${id}`} target="_blank" rel="noopener noreferrer">Buka daftar di tab baru <span aria-hidden="true">&nearr;</span></a></nav></div>
            </>}
        </main>
    </div>;
}
