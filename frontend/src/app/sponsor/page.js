// app/sponsors/page.js
"use client";

import { useState, useEffect } from "react";
import Container from "@/src/components/Container";
import { SponsorList } from "../../components/SponsorList";
import BatikOverlay from "@/src/components/BatikOverlay";
import { useSponsor } from "../../hooks/useSponsor";

// 🔥 TIER INFO CONFIG
const tierInfo = {
    platinum: {
        label: "⭐ Platinum",
        color: "bg-gradient-to-r from-purple-600 to-purple-800",
        textColor: "text-purple-700",
        borderColor: "border-purple-400",
        bgLight: "bg-purple-50",
        icon: "👑",
        benefits: [
            "Logo terbesar di semua materi promosi",
            "Posisi utama di banner event",
            "Sosialisasi khusus di semua platform media sosial",
            "Panggung khusus untuk sambutan",
            "Ucapan terima kasih di pembukaan acara",
        ],
    },
    gold: {
        label: "🥇 Gold",
        color: "bg-gradient-to-r from-yellow-500 to-yellow-700",
        textColor: "text-yellow-700",
        borderColor: "border-yellow-400",
        bgLight: "bg-yellow-50",
        icon: "🌟",
        benefits: [
            "Logo di banner event",
            "Sosialisasi di media sosial",
            "Ucapan terima kasih di acara",
            "Pencantuman nama di merchandise event",
        ],
    },
    silver: {
        label: "🥈 Silver",
        color: "bg-gradient-to-r from-gray-400 to-gray-600",
        textColor: "text-gray-600",
        borderColor: "border-gray-300",
        bgLight: "bg-gray-50",
        icon: "✨",
        benefits: [
            "Logo di banner event (ukuran sedang)",
            "Sosialisasi di media sosial",
            "Ucapan terima kasih di acara",
        ],
    },
    bronze: {
        label: "🥉 Bronze",
        color: "bg-gradient-to-r from-orange-500 to-orange-700",
        textColor: "text-orange-700",
        borderColor: "border-orange-400",
        bgLight: "bg-orange-50",
        icon: "🎯",
        benefits: [
            "Logo di banner event",
            "Ucapan terima kasih di acara",
        ],
    },
    "media_partner": {
        label: "📢 Media Partner",
        color: "bg-gradient-to-r from-blue-500 to-blue-700",
        textColor: "text-blue-700",
        borderColor: "border-blue-400",
        bgLight: "bg-blue-50",
        icon: "📰",
        benefits: [
            "Publikasi event di platform media",
            "Liputan khusus acara",
            "Pencantuman logo sebagai media partner",
        ],
    },
};

export default function SponsorsPage() {
    const [selectedYear, setSelectedYear] = useState("all");
    const { sponsors, loading } = useSponsor();

    // 🔥 Ambil tahun yang tersedia dari data sponsor
    const allSponsors = sponsors ? Object.values(sponsors).flat().filter(s => s.is_active) : [];
    const years = [...new Set(allSponsors.map(s => s.year).filter(y => y !== null && y !== undefined && y !== ""))];
    const availableYears = years.sort((a, b) => b - a);

    return (
        <Container className="flex flex-col w-full">
            <div className="bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover relative min-h-screen pb-16">
                <BatikOverlay />
                <div className="max-w-306 mx-auto relative z-1 px-4 md:px-6">
                    <div className="flex flex-col items-center text-center pt-28 pb-10">
                        <span className="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold tracking-widest uppercase bg-primary-darker text-primary-light mb-3">
                            Samarinda Hash House Harriers
                        </span>
                        <h1 className="text-4xl md:text-5xl font-bold font-display text-primary-darker text-balance">
                            Sponsorship &amp; Mitra SH3
                        </h1>
                        <p className="text-sm md:text-base text-neutral-dark/75 max-w-2xl mt-3 text-pretty">
                            Kenali tingkatan kemitraan serta para sponsor yang mendukung kegiatan komunitas Samarinda Hash House Harriers.
                        </p>
                    </div>

                    <div className="text-center mt-2">
                        <span className="text-xs font-bold tracking-widest uppercase text-primary-dark">
                            Kategori Kemitraan
                        </span>
                        <h2 className="text-2xl md:text-3xl font-bold font-display text-primary-darker mt-1">
                            Informasi Sponsor
                        </h2>
                    </div>

                    {/* 🔥 TIER INFO CARDS */}
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mt-8">
                        {Object.entries(tierInfo).map(([key, tier]) => (
                            <div
                                key={key}
                                className={`${tier.bgLight} border-2 ${tier.borderColor} rounded-2xl p-5 shadow-sm hover:shadow-md transition-shadow`}
                            >
                                <div className="flex items-center gap-2 mb-2">
                                    <h3 className={`text-lg font-bold font-display ${tier.textColor}`}>
                                        {tier.label}
                                    </h3>
                                </div>
                                <ul className="text-sm text-neutral-dark/80 space-y-1">
                                    {tier.benefits.map((benefit, idx) => (
                                        <li key={idx} className="flex items-start gap-2">
                                            <span className="text-green-600">✓</span>
                                            <span>{benefit}</span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>

                    <div className="text-center mt-14">
                        <span className="text-xs font-bold tracking-widest uppercase text-primary-dark">
                            Mitra Aktif
                        </span>
                        <h2 className="text-2xl md:text-3xl font-bold font-display text-primary-darker mt-1">
                            Sponsor Komunitas Kami!
                        </h2>
                    </div>

                    {/* 🔥 FILTER TAHUN */}
                    {availableYears.length > 0 && (
                        <div className="flex flex-wrap justify-center items-center gap-4 mt-6">
                            <label className="font-semibold text-base text-primary-darker">Filter Tahun:</label>
                            <select
                                value={selectedYear}
                                onChange={(e) => setSelectedYear(e.target.value)}
                                className="border border-primary-normal/40 bg-tertiary-light text-primary-darker px-4 py-2 font-display text-base font-semibold rounded-xl focus:outline-none focus:border-secondary-bg"
                            >
                                <option value="all">Semua Tahun</option>
                                {availableYears.map((year) => (
                                    <option key={year} value={year}>
                                        {year}
                                    </option>
                                ))}
                                <option value="Lainnya">Lainnya</option>
                            </select>

                            <span className="text-sm font-semibold text-primary-darker bg-tertiary-light px-3.5 py-1.5 rounded-full border border-primary-normal/30">
                                {availableYears.length} tahun
                            </span>
                        </div>
                    )}

                    <SponsorList selectedYear={selectedYear} />
                </div>
            </div>
        </Container>
    );
}