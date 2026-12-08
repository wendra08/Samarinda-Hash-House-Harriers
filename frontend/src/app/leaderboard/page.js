"use client";

import { useEffect, useState } from "react";
import Container from "@/src/components/Container";
import BatikOverlay from "@/src/components/BatikOverlay";
import api from "@/src/services/api";
import {
    TrophyIcon,
    SparklesIcon,
    HeartIcon,
    UserGroupIcon,
    ShieldCheckIcon,
    BuildingOffice2Icon,
    ArrowPathIcon,
    UserIcon,
} from "@heroicons/react/24/solid";

function getLogoUrl(item) {
    if (!item) return null;
    const path = item.logo_url || item.logo;
    if (!path) return null;
    if (path.startsWith("http://") || path.startsWith("https://")) {
        return path;
    }
    const base = process.env.NEXT_PUBLIC_BASE_ASSET_URL || "http://localhost:8000/storage";
    const cleanPath = path.replace(/^\/?(storage\/)?/, "");
    return `${base}/${cleanPath}`;
}

function getInitials(name) {
    if (!name) return "?";
    return name
        .split(" ")
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0].toUpperCase())
        .join("");
}

function LeaderboardAvatar({ item, category, size = "md" }) {
    const [failedLogo, setFailedLogo] = useState(null);
    const rawLogo = getLogoUrl(item);
    const logoSrc = rawLogo && failedLogo !== rawLogo ? rawLogo : null;

    const sizeClasses = size === "lg" 
        ? "w-16 h-16 text-xl" 
        : "w-10 h-10 text-xs";

    const iconClasses = size === "lg"
        ? "w-8 h-8"
        : "w-5 h-5";

    if (item.is_user) {
        return (
            <div className={`${sizeClasses} rounded-full bg-blue-100 text-blue-800 border-2 border-blue-200 flex items-center justify-center font-bold shrink-0 shadow-sm`}>
                <UserIcon className={`${iconClasses} text-blue-700`} />
            </div>
        );
    }

    if (category === "sponsor") {
        if (logoSrc) {
            return (
                <div className={`${sizeClasses} rounded-full bg-white border-2 border-white/80 shadow-md flex items-center justify-center p-1.5 overflow-hidden shrink-0`}>
                    <img
                        src={logoSrc}
                        alt=""
                        className="w-full h-full object-contain"
                        onError={() => setFailedLogo(rawLogo)}
                    />
                </div>
            );
        }

        return (
            <div className={`${sizeClasses} rounded-full bg-amber-100 text-amber-900 border-2 border-amber-200 flex items-center justify-center font-bold shrink-0 shadow-sm`}>
                <BuildingOffice2Icon className={`${iconClasses} text-amber-800`} />
            </div>
        );
    }

    return (
        <div className={`${sizeClasses} rounded-full bg-amber-100 text-amber-900 border-2 border-amber-200 flex items-center justify-center font-bold shrink-0 shadow-sm`}>
            {getInitials(item.name)}
        </div>
    );
}

export default function LeaderboardPage() {
    const [category, setCategory] = useState("member"); // 'member' | 'sponsor'
    const [ranking, setRanking] = useState(null);
    const [loading, setLoading] = useState(true);
    const [page, setPage] = useState(1);
    const [error, setError] = useState("");

    useEffect(() => {
        let active = true;
        api.get("/rewards/rankings", {
            params: { category, page },
        })
            .then((res) => {
                if (active) {
                    setRanking(res.data);
                    setError("");
                    setLoading(false);
                }
            })
            .catch((err) => {
                if (active) {
                    console.error("Gagal memuat leaderboard:", err);
                    setError("Gagal memuat data leaderboard. Silakan periksa koneksi Anda dan coba lagi.");
                    setLoading(false);
                }
            });

        return () => {
            active = false;
        };
    }, [category, page]);

    const handleCategoryChange = (newCat) => {
        if (newCat === category) return;
        setCategory(newCat);
        setPage(1);
        setRanking(null);
    };

    const getTierBadge = (tierName) => {
        const t = (tierName || "bronze").toLowerCase();
        if (t.includes("diamond")) {
            return (
                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-cyan-100 text-cyan-800 border border-cyan-300">
                    <SparklesIcon className="w-3.5 h-3.5 text-cyan-600" />
                    Diamond
                </span>
            );
        }
        if (t.includes("platinum")) {
            return (
                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-200 text-slate-800 border border-slate-300">
                    <SparklesIcon className="w-3.5 h-3.5 text-slate-600" />
                    Platinum
                </span>
            );
        }
        if (t.includes("gold")) {
            return (
                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                    <SparklesIcon className="w-3.5 h-3.5 text-amber-600" />
                    Gold
                </span>
            );
        }
        if (t.includes("silver")) {
            return (
                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    <SparklesIcon className="w-3.5 h-3.5 text-slate-500" />
                    Silver
                </span>
            );
        }
        return (
            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-100 text-orange-800 border border-orange-300">
                <SparklesIcon className="w-3.5 h-3.5 text-orange-600" />
                Bronze
            </span>
        );
    };

    const listData = ranking?.data || [];
    const top3 = listData.slice(0, 3);
    const podiumOrder = top3.length === 3 ? [top3[1], top3[0], top3[2]] : top3;

    return (
        <Container className="flex flex-col w-full">
            <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pb-16">
                <BatikOverlay />
                {/* Header Hero Section */}
                <div className="relative z-1 pt-28 pb-12 px-4 md:px-8 border-b border-primary-normal/20">
                    <div className="max-w-5xl mx-auto text-center">
                    <span className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-primary-darker text-primary-light text-xs font-bold mb-3 tracking-widest uppercase">
                        <TrophyIcon className="w-3.5 h-3.5 text-primary-light" />
                        Peringkat Resmi Komunitas SH3
                    </span>
                    <h1 className="text-4xl md:text-5xl font-bold font-display text-primary-darker text-balance">
                        Leaderboard Komunitas
                    </h1>
                    <p className="mt-3 text-neutral-dark/75 max-w-2xl mx-auto text-sm md:text-base leading-relaxed text-pretty">
                        Apresiasi dedikasi anggota aktif dan para sponsor yang mendukung kelancaran setiap kegiatan Samarinda Hash House Harriers.
                    </p>

                    {/* 2 Tab Switcher */}
                    <div className="mt-8 inline-flex p-1.5 bg-neutral-dark/5 backdrop-blur-sm rounded-xl border border-amber-900/20 shadow-inner">
                        <button
                            type="button"
                            onClick={() => handleCategoryChange("member")}
                            className={`flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold transition-all duration-200 cursor-pointer ${
                                category === "member"
                                    ? "bg-secondary-bg text-white shadow-md shadow-secondary-bg/25 scale-[1.02]"
                                    : "text-neutral-dark/70 hover:text-neutral-dark hover:bg-white/40"
                            }`}
                        >
                            <UserGroupIcon className="w-4 h-4" />
                            <span>Leaderboard Member</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => handleCategoryChange("sponsor")}
                            className={`flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold transition-all duration-200 cursor-pointer ${
                                category === "sponsor"
                                    ? "bg-secondary-bg text-white shadow-md shadow-secondary-bg/25 scale-[1.02]"
                                    : "text-neutral-dark/70 hover:text-neutral-dark hover:bg-white/40"
                            }`}
                        >
                            <HeartIcon className="w-4 h-4" />
                            <span>Leaderboard Sponsor</span>
                        </button>
                    </div>

                    {category === "sponsor" && (
                        <p className="mt-3 text-xs text-neutral-dark/60 italic max-w-lg mx-auto">
                            * Demi menjaga privasi, nama user/member yang berpartisipasi sebagai sponsor ditampilkan dalam format inisial.
                        </p>
                    )}
                </div>
            </div>

            {/* Main Content */}
            <div className="relative z-1 max-w-5xl mx-auto w-full px-4 md:px-8 py-8 space-y-8">
                {/* Error Banner */}
                {error && (
                    <div className="rounded-xl border border-red-300 bg-red-50 p-4 text-red-800 flex items-center justify-between shadow-sm">
                        <div className="flex items-center gap-2">
                            <span className="font-bold">Error:</span> {error}
                        </div>
                        <button
                            type="button"
                            onClick={() => fetchRankings(category, page)}
                            className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-red-100 hover:bg-red-200 text-red-900 transition cursor-pointer"
                        >
                            <ArrowPathIcon className="w-3.5 h-3.5" /> Coba Lagi
                        </button>
                    </div>
                )}

                {/* Loading Skeleton */}
                {loading && (
                    <div className="space-y-4">
                        <div className="h-44 bg-slate-100 rounded-2xl animate-pulse" />
                        <div className="h-96 bg-slate-100 rounded-2xl animate-pulse" />
                    </div>
                )}

                {!loading && !error && listData.length === 0 && (
                    <div className="text-center py-16 px-4 bg-white rounded-2xl border border-amber-900/10 shadow-sm">
                        <TrophyIcon className="w-16 h-16 text-amber-300 mx-auto mb-3" />
                        <h3 className="text-lg font-bold text-slate-800">Belum Ada Data Peringkat</h3>
                        <p className="text-sm text-slate-500 mt-1 max-w-md mx-auto">
                            {category === "member"
                                ? "Belum ada perolehan poin anggota untuk ditampilkan saat ini. Terus ikuti event SH3!"
                                : "Belum ada data kontribusi sponsor yang tercatat. Dukung kegiatan SH3 untuk menjadi sponsor!"}
                        </p>
                    </div>
                )}

                {!loading && !error && listData.length > 0 && (
                    <>
                        {/* 🏆 Top 3 Podium (hanya muncul di halaman 1) */}
                        {page === 1 && top3.length > 0 && (
                            <div className="pt-4 pb-2">
                                <h3 className="text-center text-xs font-bold uppercase tracking-wider text-amber-900/60 mb-6">
                                    Top Kontributor {category === "member" ? "Member" : "Sponsor"}
                                </h3>

                                <div className="grid grid-cols-1 md:grid-cols-3 gap-4 items-end max-w-3xl mx-auto">
                                    {podiumOrder.map((item) => {
                                        const isFirst = item.rank === 1;
                                        const isSecond = item.rank === 2;
                                        const isThird = item.rank === 3;

                                        const rankBg = isFirst
                                            ? "from-amber-500 to-yellow-600 text-white border-amber-400 shadow-amber-500/20"
                                            : isSecond
                                            ? "from-slate-600 to-slate-700 text-white border-slate-400 shadow-slate-500/20"
                                            : "from-amber-800 to-amber-900 text-amber-50 border-amber-700 shadow-amber-900/20";

                                        const badgeColor = isFirst
                                            ? "bg-amber-400 text-amber-950 ring-4 ring-amber-300/40"
                                            : isSecond
                                            ? "bg-slate-300 text-slate-900 ring-4 ring-slate-200/40"
                                            : "bg-amber-700 text-amber-50 ring-4 ring-amber-600/40";

                                        return (
                                            <div
                                                key={item.id}
                                                className={`relative rounded-2xl p-5 border text-center transition-all bg-gradient-to-b shadow-lg ${rankBg} ${
                                                    isFirst ? "md:-translate-y-4 md:py-8 order-1 md:order-2" : isSecond ? "order-2 md:order-1" : "order-3"
                                                }`}
                                            >
                                                {/* Peringkat Badge */}
                                                <div className="absolute -top-4 left-1/2 -translate-x-1/2">
                                                    <span className={`inline-flex items-center justify-center w-8 h-8 rounded-full text-sm font-extrabold shadow-md ${badgeColor}`}>
                                                        #{item.rank}
                                                    </span>
                                                </div>

                                                {/* Avatar / Icon */}
                                                <div className="mt-3 mb-2 flex justify-center">
                                                    <LeaderboardAvatar item={item} category={category} size="lg" />
                                                </div>

                                                {/* Nama */}
                                                <h4 className="font-bold text-base md:text-lg tracking-tight line-clamp-1">
                                                    {item.name}
                                                </h4>

                                                {/* Sub-label */}
                                                <div className="mt-1 flex items-center justify-center gap-1.5 flex-wrap">
                                                    {category === "member" && item.hash_id && (
                                                        <span className="text-xs font-mono opacity-80">
                                                            {item.hash_id}
                                                        </span>
                                                    )}
                                                    {category === "sponsor" && item.is_user && (
                                                        <span className="text-[10px] font-semibold uppercase tracking-wider bg-white/25 px-2 py-0.5 rounded-full">
                                                            Member Sponsor
                                                        </span>
                                                    )}
                                                    {category === "sponsor" && !item.is_user && (
                                                        <span className="text-[10px] font-semibold uppercase tracking-wider bg-white/25 px-2 py-0.5 rounded-full">
                                                            Sponsor
                                                        </span>
                                                    )}
                                                </div>

                                                {/* Poin */}
                                                <div className="mt-4 pt-3 border-t border-white/20">
                                                    <span className="text-2xl font-black tracking-tight">
                                                        {Number(item.points).toLocaleString("id-ID")}
                                                    </span>
                                                    <span className="text-xs ml-1 font-semibold opacity-80">PTS</span>
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>
                        )}

                        {/* 📋 Tabel Ranking Lengkap */}
                        <div className="bg-white rounded-2xl border border-amber-900/15 shadow-sm overflow-hidden">
                            <div className="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h3 className="text-lg font-bold text-slate-900">
                                        Papan Peringkat Lengkap
                                    </h3>
                                    <p className="text-xs text-slate-500">
                                        {category === "member"
                                            ? "Dihitung dari akumulasi poin membership sepanjang waktu"
                                            : "Dihitung dari nilai total kontribusi sponsor yang telah diverifikasi"}
                                    </p>
                                </div>

                                <div className="text-xs font-medium text-slate-500 bg-slate-100 px-3 py-1.5 rounded-lg w-fit">
                                    Total {ranking.total} entri tercatat
                                </div>
                            </div>

                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead>
                                        <tr className="border-b border-slate-200 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                            <th className="py-3.5 px-4 w-20 text-center">Rank</th>
                                            <th className="py-3.5 px-4">
                                                {category === "member" ? "Nama Anggota" : "Nama Sponsor"}
                                            </th>
                                            <th className="py-3.5 px-4 text-center">Kategori / Tier</th>
                                            <th className="py-3.5 px-4 text-right">Total Poin</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {listData.map((row) => {
                                            const isTop1 = row.rank === 1;
                                            const isTop2 = row.rank === 2;
                                            const isTop3 = row.rank === 3;

                                            return (
                                                <tr
                                                    key={row.id}
                                                    className="hover:bg-amber-50/40 transition-colors"
                                                >
                                                    {/* Peringkat */}
                                                    <td className="py-3.5 px-4 text-center">
                                                        <span
                                                            className={`inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold ${
                                                                isTop1
                                                                    ? "bg-amber-400 text-amber-950 font-extrabold shadow-sm"
                                                                    : isTop2
                                                                    ? "bg-slate-300 text-slate-900 font-extrabold shadow-sm"
                                                                    : isTop3
                                                                    ? "bg-amber-700 text-amber-50 font-extrabold shadow-sm"
                                                                    : "text-slate-600 bg-slate-100"
                                                            }`}
                                                        >
                                                            {row.rank}
                                                        </span>
                                                    </td>

                                                    {/* Nama & Avatar */}
                                                    <td className="py-3.5 px-4">
                                                        <div className="flex items-center gap-3">
                                                            <LeaderboardAvatar item={row} category={category} size="md" />
                                                            <div>
                                                                <div className="flex items-center gap-2">
                                                                    <p className="font-semibold text-slate-900">
                                                                        {row.name}
                                                                    </p>
                                                                    {row.is_user && (
                                                                        <span className="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                                                                            Member
                                                                        </span>
                                                                    )}
                                                                </div>
                                                                {category === "member" && row.hash_id && (
                                                                    <p className="text-xs font-mono text-slate-500">
                                                                        Hash ID: {row.hash_id}
                                                                    </p>
                                                                )}
                                                                {category === "sponsor" && row.is_user && (
                                                                    <p className="text-[11px] text-slate-400 italic">
                                                                        Nama disamarkan (inisial)
                                                                    </p>
                                                                )}
                                                            </div>
                                                        </div>
                                                    </td>

                                                    {/* Kategori / Tier */}
                                                    <td className="py-3.5 px-4 text-center">
                                                        {category === "member" ? (
                                                            getTierBadge(row.tier)
                                                        ) : row.is_user ? (
                                                            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                                <HeartIcon className="w-3.5 h-3.5 text-emerald-600" />
                                                                Donatur Member
                                                            </span>
                                                        ) : (
                                                            <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                                <BuildingOffice2Icon className="w-3.5 h-3.5 text-slate-500" />
                                                                Sponsor Eksternal
                                                            </span>
                                                        )}
                                                    </td>

                                                    {/* Poin */}
                                                    <td className="py-3.5 px-4 text-right">
                                                        <span className="font-bold text-base text-amber-950">
                                                            {Number(row.points).toLocaleString("id-ID")}
                                                        </span>
                                                        <span className="text-xs font-semibold text-slate-500 ml-1">
                                                            PTS
                                                        </span>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>

                            {/* Pagination */}
                            {ranking.last_page > 1 && (
                                <div className="p-4 border-t border-slate-100 flex items-center justify-between gap-3 bg-slate-50/50">
                                    <button
                                        type="button"
                                        disabled={page <= 1}
                                        onClick={() => setPage((p) => Math.max(1, p - 1))}
                                        className="px-4 py-2 text-xs font-semibold rounded-lg border border-amber-900/20 bg-white text-slate-700 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                                    >
                                        Sebelumnya
                                    </button>
                                    <span className="text-xs text-slate-600 font-medium">
                                        Halaman {ranking.current_page} dari {ranking.last_page}
                                    </span>
                                    <button
                                        type="button"
                                        disabled={page >= ranking.last_page}
                                        onClick={() => setPage((p) => p + 1)}
                                        className="px-4 py-2 text-xs font-semibold rounded-lg border border-amber-900/20 bg-white text-slate-700 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                                    >
                                        Berikutnya
                                    </button>
                                </div>
                            )}
                        </div>

                        {/* Information / Explanatory Banner */}
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div className="p-5 rounded-2xl bg-amber-50/70 border border-amber-200/80">
                                <div className="flex items-center gap-2 mb-2 text-amber-900 font-bold text-sm">
                                    <ShieldCheckIcon className="w-5 h-5 text-amber-700" />
                                    Bagaimana Poin Member Dihitung?
                                </div>
                                <p className="text-xs text-slate-600 leading-relaxed">
                                    Poin keanggotaan bertambah setiap kali Anda menyelesaikan pembayaran event, serta keikutsertaan aktif dalam agenda lari SH3. Kumpulkan poin untuk menaikkan tier membership Anda!
                                </p>
                            </div>

                            <div className="p-5 rounded-2xl bg-emerald-50/70 border border-emerald-200/80">
                                <div className="flex items-center gap-2 mb-2 text-emerald-900 font-bold text-sm">
                                    <HeartIcon className="w-5 h-5 text-emerald-700" />
                                    Privasi Sponsor User / Member
                                </div>
                                <p className="text-xs text-slate-600 leading-relaxed">
                                    Member yang menjadi sponsor akan menerima pengakuan di Leaderboard Sponsor dengan format nama inisial demi kenyamanan dan perlindungan data pribadi, sementara kontribusi nyata Anda tetap kami hargai sepenuhnya.
                                </p>
                            </div>
                        </div>
                    </>
                )}
            </div>
            </div>
        </Container>
    );
}
