// components/SponsorList.js
"use client"

import { useSponsor } from "../hooks/useSponsor";

function SponsorCard({ sponsor }) {
    const inner = (
        <div className="flex flex-col items-center justify-center gap-2 p-4 min-w-[120px] shrink-0 cursor-pointer">
            {sponsor.logo_url ? (
                <div className="w-20 h-20 shrink-0 rounded-full">
                <img
                    src={sponsor.logo_url}
                    alt={sponsor.name}
                    className="w-full h-full object-contain object-center"
                    draggable={false}
                />
                </div>
            ) : (
                <img
                    src="/assets/images/placeholder.png"
                    alt={sponsor.name}
                    className="w-20 h-20 rounded-full shrink-0"
                    draggable={false}
                />
                // <div className="flex items-center justify-center bg-neutral-bg text-neutral-dark text-xl font-bold font-young w-20 h-20 rounded-full shrink-0">
                //     {sponsor.name.slice(0, 2).toUpperCase()}
                // </div>
            )}
            <div className="text-sm font-semibold text-center text-neutral-dark whitespace-nowrap">
                {sponsor.name}
            </div>
        </div>
    )

    if (sponsor.website) {
        return (
            <a
                href={sponsor.website}
                target="_blank"
                rel="noopener noreferrer"
                className="no-underline shrink-0"
            >
                {inner}
            </a>
        )
    }

    return <div className="shrink-0">{inner}</div>
}

export function SponsorMarquee() {
    const { sponsors, loading, error } = useSponsor();

    if (loading) {
        return (
            <section className="py-10 px-6" aria-label="Memuat sponsor">
                <div className="overflow-hidden w-full">
                    <div className="flex items-center justify-center gap-8 py-4">
                        {[1, 2, 3, 4, 5, 6].map((n) => (
                            <div key={n} className="flex flex-col items-center gap-2 min-w-[120px] shrink-0 animate-pulse">
                                <div className="w-20 h-20 rounded-full bg-primary-normal/15" />
                                <div className="h-3.5 w-20 rounded bg-primary-normal/15" />
                            </div>
                        ))}
                    </div>
                </div>
            </section>
        );
    }

    if (error) {
        return (
            <section className="py-10 px-6">
                <p className="text-center text-sm font-medium text-neutral-dark/70 py-8">Gagal memuat sponsor.</p>
            </section>
        );
    }

    if (!sponsors) return null;

    const allSponsors = Object.values(sponsors).flat().filter(s => s.is_active);

    if (allSponsors.length === 0) {
        return (
            <section className="py-10 px-6">
                <p className="text-center text-sm font-medium text-neutral-dark/70 py-8">Belum ada Sponsor</p>
            </section>
        );
    }

    // Pastikan track selalu cukup panjang biar animasi mulus meski sponsor cuma sedikit.
    // Ulangi list-nya sampai minimal 12 item per "set", baru digandakan 2 track identik untuk loop seamless.
    const MIN_ITEMS_PER_SET = 12;
    const repeatCount = Math.max(1, Math.ceil(MIN_ITEMS_PER_SET / allSponsors.length));
    const baseSet = Array.from({ length: repeatCount }, () => allSponsors).flat();
    const durationSeconds = Math.max(24, baseSet.length * 3);

    return (
        <section className="py-10 px-6">
            <div className="overflow-hidden w-full [mask-image:linear-gradient(to_right,transparent,black_8%,black_92%,transparent)]">
                <div
                    className="flex w-max animate-marquee hover:[animation-play-state:paused]"
                    style={{ "--marquee-duration": `${durationSeconds}s` }}
                >
                    <div className="flex shrink-0 items-center gap-8 pr-8">
                        {baseSet.map((sponsor, index) => (
                            <SponsorCard key={`track-1-${sponsor.id}-${index}`} sponsor={sponsor} />
                        ))}
                    </div>
                    <div className="flex shrink-0 items-center gap-8 pr-8" aria-hidden="true">
                        {baseSet.map((sponsor, index) => (
                            <SponsorCard key={`track-2-${sponsor.id}-${index}`} sponsor={sponsor} />
                        ))}
                    </div>
                </div>
            </div>
        </section>
    )
}
