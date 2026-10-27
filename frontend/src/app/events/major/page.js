"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import Container from "@/src/components/Container";
import BatikOverlay from "@/src/components/BatikOverlay";
import BigEventCard from "@/src/components/BigEventCard";
import { eventService } from "@/src/services/eventService";
import { getMajorEvents } from "@/src/lib/majorEvents.mjs";

export default function MajorEventsPage() {
    const [events, setEvents] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(false);
    const [attempt, setAttempt] = useState(0);

    useEffect(() => {
        let active = true;
        eventService.getAll()
            .then(({ data }) => {
                if (active) setEvents(Array.isArray(data.data) ? data.data : []);
            })
            .catch(() => { if (active) setError(true); })
            .finally(() => { if (active) setLoading(false); });
        return () => { active = false; };
    }, [attempt]);

    const majorEvents = getMajorEvents(events);

    return (
        <Container className="relative min-h-screen bg-primary-light pt-28 pb-16 px-6">
            <BatikOverlay />
            <div className="relative max-w-6xl mx-auto">
                <Link href="/" className="text-secondary-dark underline underline-offset-4">Kembali ke Home</Link>
                <h1 className="text-4xl md:text-5xl font-bold text-center mt-8">Major Events</h1>
                <p className="text-center mt-4 mb-10">Seluruh major event yang sedang berlangsung, akan datang, dan sudah selesai.</p>
                {loading ? (
                    <p role="status" className="text-center py-16">Memuat major events...</p>
                ) : error ? (
                    <div role="alert" className="text-center py-16">
                        <p>Major events gagal dimuat. Silakan coba lagi.</p>
                        <button type="button" onClick={() => {
                            setError(false);
                            setLoading(true);
                            setAttempt((value) => value + 1);
                        }} className="mt-4 bg-secondary-bg text-white rounded-md px-6 py-3">Coba Lagi</button>
                    </div>
                ) : majorEvents.length === 0 ? (
                    <p className="text-center py-16">Belum ada major event yang dipublikasikan.</p>
                ) : (
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        {majorEvents.map((event) => (
                            <BigEventCard key={event.id} id={event.id} title={event.title}
                                start_date={event.start_date} end_date={event.end_date}
                                category={event.category?.name} img={event.banner_url || event.image_url}
                                status={event.status} />
                        ))}
                    </div>
                )}
            </div>
        </Container>
    );
}
