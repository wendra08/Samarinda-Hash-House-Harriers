"use client";

import { useState } from 'react';
import ThemeToggle from "@/src/components/ThemeToggle";

const navigation = [
    ['tentang', 'Tentang'],
    ['kategori', 'Kategori'],
    ['jadwal', 'Jadwal'],
    ['rute', 'Rute'],
    ['sponsor', 'Sponsor'],
    ['entries', 'Entry List'],
    ['info', 'Info']
];

export default function MajorEventHeader({ event }) {
    const [open, setOpen] = useState(false);
    const base = `/major-events/${event.id}`;
    return (
        <header className="major-header">
            <div className="major-navrow">
                <a href={`${base}#top`} className="major-brand">
                    <img src="/assets/images/sh3logo.png" alt="SH3" width="42" height="42" />
                    <span>Samarinda Hash House Harriers<small>{event.title} · On-On!</small></span>
                </a>
                <nav aria-label="Navigasi major event" className={open ? 'major-nav open' : 'major-nav'} id="major-navigation">
                    <ul>
                        {navigation.map(([anchor, label]) => (
                            <li key={anchor}>
                                <a href={anchor === 'entries' ? `${base}/entries` : `${base}#${anchor}`} onClick={() => setOpen(false)}>
                                    {label}
                                </a>
                            </li>
                        ))}
                    </ul>
                </nav>
                <div className="flex items-center gap-2.5 ml-auto md:ml-0">
                    <ThemeToggle variant="major" />
                    <a href={`${base}#daftar`} className="major-btn major-nav-cta">Daftar Sekarang</a>
                </div>
                <button
                    className="major-burger"
                    type="button"
                    aria-label={open ? 'Tutup menu' : 'Buka menu'}
                    aria-expanded={open}
                    aria-controls="major-navigation"
                    onClick={() => setOpen(!open)}
                >
                    {open ? '✕' : '☰'}
                </button>
            </div>
        </header>
    );
}
