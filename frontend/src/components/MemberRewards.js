"use client";
import { useEffect, useState } from 'react';
import api from '@/src/services/api';
import {
    SparklesIcon,
    TrophyIcon,
    CheckCircleIcon,
    ArrowTrendingUpIcon,
    ShoppingBagIcon,
    UserIcon,
    HandThumbUpIcon
} from '@heroicons/react/24/solid';

export default function MemberRewards() {
    const [data, setData] = useState(null);
    const [history, setHistory] = useState(null);
    const [ranking, setRanking] = useState(null);
    const [category, setCategory] = useState('member');
    const [page, setPage] = useState(1);
    const [rankPage, setRankPage] = useState(1);
    const [error, setError] = useState('');
    const [revision, setRevision] = useState(0);

    useEffect(() => {
        let active = true;
        api.get('/rewards', { params: { page } }).then(({ data: response }) => {
            if (active) { setData(response.data); setHistory(response.history); setError(''); }
        }).catch(() => { if (active) setError('Poin belum dapat dimuat.'); });
        return () => { active = false; };
    }, [page, revision]);

    useEffect(() => {
        let active = true;
        api.get('/rewards/rankings', { params: { category, page: rankPage } }).then(({ data }) => {
            if (active) setRanking(data);
        }).catch(() => { if (active) setError('Ranking belum dapat dimuat.'); });
        return () => { active = false; };
    }, [category, rankPage, revision]);

    const button = 'rounded-lg border border-amber-800/40 px-4 py-2 text-sm font-medium cursor-pointer transition hover:bg-amber-100 disabled:opacity-40 disabled:cursor-not-allowed';

    // Tier Progress Calculations (ala MyTelkomsel / Tiket.com Elite Rewards)
    let currentTierIndex = 0;
    let currentTier = null;
    let nextTier = null;
    let pointsNeeded = 0;
    let progressPercent = 0;
    const tiers = data?.tiers || [];
    const tierPoints = data?.tier_points || 0;

    if (tiers.length > 0) {
        currentTierIndex = tiers.reduce((acc, t, idx) => (tierPoints >= t.minimum ? idx : acc), 0);
        currentTier = tiers[currentTierIndex];
        nextTier = tiers[currentTierIndex + 1] || null;

        if (nextTier) {
            pointsNeeded = Math.max(0, nextTier.minimum - tierPoints);
            const range = nextTier.minimum - currentTier.minimum;
            const gained = Math.max(0, tierPoints - currentTier.minimum);
            progressPercent = range > 0 ? Math.min(100, Math.max(0, Math.round((gained / range) * 100))) : 100;
        } else {
            progressPercent = 100;
            pointsNeeded = 0;
        }
    }

    const tierName = (data?.tier || 'Bronze').toLowerCase();
    const isDiamond = tierName.includes('diamond');
    const isPlatinum = tierName.includes('platinum');
    const isGold = tierName.includes('gold');
    const isSilver = tierName.includes('silver');

    const cardGradient = isDiamond
        ? 'from-cyan-600 via-sky-600 to-blue-900 text-white shadow-cyan-950/30'
        : isPlatinum
        ? 'from-slate-600 via-zinc-500 to-slate-800 text-white shadow-slate-900/25'
        : isGold 
        ? 'from-amber-600 via-yellow-600 to-amber-800 text-white shadow-amber-900/20' 
        : isSilver 
        ? 'from-slate-700 via-zinc-700 to-slate-900 text-white shadow-slate-900/20' 
        : 'from-amber-800 via-amber-900 to-stone-900 text-amber-50 shadow-amber-950/20';

    const progressFill = isDiamond
        ? 'bg-gradient-to-r from-cyan-300 via-sky-200 to-white'
        : isPlatinum
        ? 'bg-gradient-to-r from-slate-200 via-zinc-100 to-slate-300'
        : isGold
        ? 'bg-gradient-to-r from-yellow-300 via-amber-200 to-yellow-100'
        : isSilver
        ? 'bg-gradient-to-r from-slate-200 via-zinc-100 to-slate-300'
        : 'bg-gradient-to-r from-amber-400 via-orange-300 to-amber-200';

    return (
        <section className="w-full my-8 space-y-6">
            <div className="flex items-center justify-between">
                <div>
                    <h2 className="text-2xl font-bold text-slate-900 tracking-tight">Poin &amp; Tier Membership</h2>
                    <p className="text-sm text-slate-600">Pantau progres level, saldo reward, dan pencapaian komunitas Anda</p>
                </div>
            </div>

            {error && (
                <div className="rounded-xl border border-red-300 bg-red-50 p-4 text-red-800 flex items-center justify-between">
                    <p role="alert">{error}</p>
                    <button type="button" className={button} onClick={() => setRevision(x => x + 1)}>Coba Lagi</button>
                </div>
            )}

            {!data && !error && (
                <div className="rounded-2xl border border-amber-200 bg-amber-50/60 p-8 text-center text-slate-600 animate-pulse">
                    Memuat data poin dan tier member...
                </div>
            )}

            {data && (
                <>
                    {/* TIER LOYALTY CARD (MyTelkomsel / Tiket.com style) */}
                    <div className={`relative overflow-hidden rounded-3xl bg-gradient-to-br ${cardGradient} p-6 sm:p-8 shadow-xl border border-white/10`}>
                        {/* Background Decorative Circles */}
                        <div className="absolute -right-12 -top-12 h-56 w-56 rounded-full bg-white/10 blur-2xl pointer-events-none" />
                        <div className="absolute -left-12 -bottom-12 h-56 w-56 rounded-full bg-black/20 blur-2xl pointer-events-none" />

                        <div className="relative z-10 flex flex-col gap-6">
                            {/* Card Header: Current Tier & Points */}
                            <div className="flex flex-wrap items-center justify-between gap-4">
                                <div className="space-y-1">
                                    <div className="flex items-center gap-2">
                                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white/20 backdrop-blur-md px-3.5 py-1 text-xs font-semibold uppercase tracking-wider text-white">
                                            <SparklesIcon className="h-3.5 w-3.5" />
                                            Member Tier
                                        </span>
                                    </div>
                                    <h3 className="text-3xl sm:text-4xl font-extrabold tracking-tight">
                                        {data.tier}
                                    </h3>
                                </div>

                                <div className="text-right">
                                    <p className="text-xs uppercase tracking-wider text-white/80 font-medium">Akumulasi Poin</p>
                                    <div className="flex items-baseline justify-end gap-1">
                                        <span className="text-3xl sm:text-4xl font-extrabold tracking-tight">{data.tier_points}</span>
                                        <span className="text-sm font-medium text-white/80">PTS</span>
                                    </div>
                                </div>
                            </div>

                            {/* Motivation / Next Tier Banner */}
                            <div className="rounded-2xl bg-black/20 backdrop-blur-md p-4 sm:p-5 border border-white/10">
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                                    {nextTier ? (
                                        <p className="text-sm sm:text-base font-medium text-white/95 flex items-center gap-2">
                                            <ArrowTrendingUpIcon className="h-5 w-5 text-amber-300 shrink-0" />
                                            <span>
                                                Kumpulkan <strong className="text-amber-200 font-bold underline decoration-amber-300 decoration-2 underline-offset-2">{pointsNeeded} poin lagi</strong> untuk naik ke tier <strong className="text-amber-200">{nextTier.name}</strong>!
                                            </span>
                                        </p>
                                    ) : (
                                        <p className="text-sm sm:text-base font-medium text-white/95 flex items-center gap-2">
                                            <TrophyIcon className="h-5 w-5 text-yellow-300 shrink-0" />
                                            <span>Hebat! Anda telah berada di <strong>Tier Tertinggi ({data.tier})</strong>. Terus berkontribusi!</span>
                                        </p>
                                    )}

                                    <span className="text-xs font-semibold bg-white/15 px-2.5 py-1 rounded-full text-white/90 self-start sm:self-auto">
                                        {progressPercent}% Menuju {nextTier ? nextTier.name : 'Maksimal'}
                                    </span>
                                </div>

                                {/* Multi-step Tier Milestones Progress Bar */}
                                <div className="space-y-2 mt-4">
                                    {/* Progress Track */}
                                    <div className="relative h-3 w-full overflow-hidden rounded-full bg-white/20 backdrop-blur-sm">
                                        <div
                                            className={`h-full ${progressFill} transition-all duration-700 ease-out shadow-sm`}
                                            style={{ width: `${progressPercent}%` }}
                                        />
                                    </div>

                                    {/* Milestones / Checkpoints */}
                                    <div className="grid grid-cols-5 gap-1 pt-2 text-center">
                                        {tiers.map((t, idx) => {
                                            const isAchieved = tierPoints >= t.minimum;
                                            const isCurrent = t.name.toLowerCase() === tierName;

                                            return (
                                                <div key={t.name} className="flex flex-col items-center gap-1">
                                                    <div className="flex items-center gap-1">
                                                        {isAchieved ? (
                                                            <CheckCircleIcon className="h-3.5 w-3.5 sm:h-4 sm:w-4 text-emerald-300" />
                                                        ) : (
                                                            <div className="h-3 w-3 sm:h-3.5 sm:w-3.5 rounded-full border-2 border-white/40 bg-transparent" />
                                                        )}
                                                        <span className={`text-[10px] sm:text-xs font-bold ${isCurrent ? 'text-white' : isAchieved ? 'text-white/90' : 'text-white/60'}`}>
                                                            {t.name}
                                                        </span>
                                                    </div>
                                                    <span className="text-[9px] sm:text-[11px] text-white/70">
                                                        {t.minimum} Pts
                                                    </span>
                                                </div>
                                            );
                                        })}
                                    </div>
                                </div>
                            </div>

                            {/* Footer helper notes */}
                            <div className="flex flex-wrap items-center justify-between text-xs text-white/75 gap-2 pt-1 border-t border-white/10">
                                <span>*Tier dihitung dari akumulasi seumur hidup ({data.tier_points} poin) &amp; tidak akan turun saat belanja merchandise.</span>
                                <span>Rp{Number(data.rupiah_per_point).toLocaleString('id-ID')} = 1 poin</span>
                            </div>
                        </div>
                    </div>

                    {/* STATS TILES (Saldo Belanja, Poin Member, Poin Sponsor) */}
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        {/* Saldo Belanja */}
                        <div className="rounded-2xl border border-amber-800/20 bg-amber-50/70 p-5 shadow-sm transition hover:shadow-md">
                            <div className="flex items-center gap-3 mb-2">
                                <div className="p-2 rounded-xl bg-amber-100 text-amber-900">
                                    <ShoppingBagIcon className="h-5 w-5" />
                                </div>
                                <div>
                                    <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">Saldo Belanja</p>
                                    <h4 className="text-2xl font-bold text-slate-900">{data.balance} <span className="text-sm font-normal text-slate-500">Poin</span></h4>
                                </div>
                            </div>
                            <p className="text-xs text-slate-600 mt-2">Dapat ditukarkan langsung pada produk merchandise SH3.</p>
                        </div>

                        {/* Poin Member */}
                        <div className="rounded-2xl border border-amber-800/20 bg-amber-50/70 p-5 shadow-sm transition hover:shadow-md">
                            <div className="flex items-center gap-3 mb-2">
                                <div className="p-2 rounded-xl bg-amber-100 text-amber-900">
                                    <UserIcon className="h-5 w-5" />
                                </div>
                                <div>
                                    <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">Poin Member</p>
                                    <h4 className="text-2xl font-bold text-slate-900">{data.member_points} <span className="text-sm font-normal text-slate-500">Poin</span></h4>
                                </div>
                            </div>
                            <p className="text-xs text-slate-600 mt-2">
                                Dari pembayaran event &amp; registrasi.
                            </p>
                        </div>

                        {/* Poin Sponsor */}
                        <div className="rounded-2xl border border-amber-800/20 bg-amber-50/70 p-5 shadow-sm transition hover:shadow-md">
                            <div className="flex items-center gap-3 mb-2">
                                <div className="p-2 rounded-xl bg-amber-100 text-amber-900">
                                    <HandThumbUpIcon className="h-5 w-5" />
                                </div>
                                <div>
                                    <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">Poin Sponsor</p>
                                    <h4 className="text-2xl font-bold text-slate-900">{data.sponsor_points} <span className="text-sm font-normal text-slate-500">Poin</span></h4>
                                </div>
                            </div>
                            <p className="text-xs text-slate-600 mt-2">
                                Dari kontribusi sponsor kegiatan.
                            </p>
                        </div>
                    </div>

                    {data.debt > 0 && (
                        <div className="rounded-xl border border-amber-300 bg-amber-100/60 p-4 text-xs text-amber-900">
                            Ada koreksi <strong>{data.debt} poin</strong> dari transaksi yang dibatalkan. Perolehan poin berikutnya akan dialokasikan untuk menutup koreksi ini terlebih dahulu.
                        </div>
                    )}
                </>
            )}

            {/* TABEL RIWAYAT POIN */}
            <div className="rounded-2xl border border-amber-800/20 bg-white p-6 shadow-sm">
                <div className="flex items-center justify-between mb-4">
                    <h3 className="text-lg font-bold text-slate-900">Riwayat Poin</h3>
                </div>
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                                <th className="py-3 px-2">Tanggal</th>
                                <th className="py-3 px-2">Keterangan</th>
                                <th className="py-3 px-2 text-right">Poin</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {history?.data.map(row => (
                                <tr key={row.id} className="hover:bg-slate-50/80 transition">
                                    <td className="py-3 px-2 text-slate-600 whitespace-nowrap">
                                        {new Date(row.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })}
                                    </td>
                                    <td className="py-3 px-2 text-slate-800 font-medium">{row.note}</td>
                                    <td className={`py-3 px-2 text-right font-bold whitespace-nowrap ${row.amount > 0 ? 'text-emerald-600' : 'text-red-600'}`}>
                                        {row.amount > 0 ? `+${row.amount}` : row.amount}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {history?.data.length === 0 && (
                    <p className="text-center py-6 text-sm text-slate-500">Belum ada riwayat transaksi poin.</p>
                )}

                {history?.last_page > 1 && (
                    <div className="flex items-center justify-between gap-3 mt-4 pt-4 border-t border-slate-100">
                        <button className={button} disabled={page === 1} onClick={() => setPage(p => p - 1)}>Sebelumnya</button>
                        <span className="text-xs font-medium text-slate-600">Halaman {page} dari {history.last_page}</span>
                        <button className={button} disabled={page >= history.last_page} onClick={() => setPage(p => p + 1)}>Berikutnya</button>
                    </div>
                )}
            </div>

            {/* TABEL RANKING SEPANJANG WAKTU */}
            <div className="rounded-2xl border border-amber-800/20 bg-white p-6 shadow-sm">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                    <h3 className="text-lg font-bold text-slate-900">Leaderboard &amp; Ranking</h3>
                    <div className="flex gap-2">
                        {['member', 'sponsor'].map(value => (
                            <button
                                type="button"
                                key={value}
                                className={`rounded-lg px-3 py-1.5 text-xs font-semibold cursor-pointer transition ${
                                    category === value 
                                        ? 'bg-amber-800 text-white shadow-sm' 
                                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                }`}
                                aria-pressed={category === value}
                                onClick={() => { setCategory(value); setRankPage(1); setRanking(null); }}
                            >
                                Ranking {value === 'member' ? 'Member' : 'Sponsor'}
                            </button>
                        ))}
                    </div>
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                                <th className="py-3 px-2 w-16">Peringkat</th>
                                <th className="py-3 px-2">Nama</th>
                                <th className="py-3 px-2 text-right">Total Poin</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {ranking?.data.map(row => (
                                <tr key={row.id} className="hover:bg-slate-50/80 transition">
                                    <td className="py-3 px-2 font-bold">
                                        <span className={`inline-flex items-center justify-center w-7 h-7 rounded-full text-xs ${
                                            row.rank === 1 ? 'bg-amber-400 text-amber-950 font-extrabold' :
                                            row.rank === 2 ? 'bg-slate-300 text-slate-900 font-extrabold' :
                                            row.rank === 3 ? 'bg-amber-700 text-amber-50 font-extrabold' :
                                            'text-slate-600'
                                        }`}>
                                            {row.rank}
                                        </span>
                                    </td>
                                    <td className="py-3 px-2 text-slate-800 font-medium">{row.name}</td>
                                    <td className="py-3 px-2 text-right font-bold text-amber-900">{row.points} PTS</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {ranking?.data.length === 0 && (
                    <p className="text-center py-6 text-sm text-slate-500">Belum ada perolehan poin pada kategori ini.</p>
                )}

                {ranking?.last_page > 1 && (
                    <div className="flex items-center justify-between gap-3 mt-4 pt-4 border-t border-slate-100">
                        <button className={button} disabled={rankPage === 1} onClick={() => setRankPage(p => p - 1)}>Sebelumnya</button>
                        <span className="text-xs font-medium text-slate-600">Halaman {rankPage} dari {ranking.last_page}</span>
                        <button className={button} disabled={rankPage >= ranking.last_page} onClick={() => setRankPage(p => p + 1)}>Berikutnya</button>
                    </div>
                )}
            </div>
        </section>
    );
}
