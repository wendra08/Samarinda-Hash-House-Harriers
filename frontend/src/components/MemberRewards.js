"use client";
import { useEffect, useState } from 'react';
import api from '@/src/services/api';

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
        api.get('/rewards', { params: { page } }).then(({data: response}) => {
            if (active) { setData(response.data); setHistory(response.history); setError(''); }
        }).catch(() => { if (active) setError('Poin belum dapat dimuat.'); });
        return () => { active = false; };
    }, [page, revision]);
    useEffect(() => {
        let active = true;
        api.get('/rewards/rankings', { params: { category, page: rankPage } }).then(({data}) => {
            if (active) setRanking(data);
        }).catch(() => { if (active) setError('Ranking belum dapat dimuat.'); });
        return () => { active = false; };
    }, [category, rankPage, revision]);
    const button = 'rounded-md border border-amber-800 px-4 py-2 cursor-pointer hover:bg-amber-100 disabled:opacity-40 disabled:cursor-default';
    return <section className="w-full my-8 rounded-xl border border-amber-800/30 bg-amber-50 p-6 text-slate-900">
        <h2 className="text-2xl font-bold mb-4">Poin & Tier Member</h2>
        {error && <p role="alert">{error} <button type="button" className={button} onClick={() => setRevision(x=>x+1)}>Coba lagi</button></p>}
        {!data && !error && <p role="status">Memuat poin...</p>}
        {data && <><div className="grid grid-cols-2 md:grid-cols-4 gap-4">
            {[['Saldo belanja', data.balance], ['Poin member', data.member_points], ['Poin sponsor', data.sponsor_points], ['Tier', data.tier]].map(([label,value]) => <div key={label}><p>{label}</p><strong className="text-2xl">{value}</strong></div>)}
        </div><p className="mt-4">Rp{Number(data.rupiah_per_point).toLocaleString('id-ID')} = 1 poin. Saldo dapat ditukar di merchandise yang mendukung poin.</p>
        <p>Tier berdasarkan pencapaian {data.tier_points} poin dan tidak turun saat belanja.</p>
        <p className="text-sm mt-2">{data.tiers.map((t,i)=>`${t.name}: ${t.minimum}${data.tiers[i+1] ? '?'+(data.tiers[i+1].minimum-1) : '+'}`).join(' ? ')}</p>
        <p className="text-sm mt-2">Sisa nominal member: Rp{Number(data.member_remainder).toLocaleString('id-ID')} ? Sponsor: Rp{Number(data.sponsor_remainder).toLocaleString('id-ID')}</p>
        {data.debt > 0 && <p role="status">Ada koreksi {data.debt} poin dari transaksi yang dibatalkan. Poin berikutnya akan menutup koreksi ini terlebih dahulu.</p>}
        </>}
        <h3 className="text-xl font-bold mt-6 mb-3">Riwayat poin</h3>
        <div className="overflow-x-auto"><table className="w-full text-left"><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Poin</th></tr></thead><tbody>{history?.data.map(row=><tr key={row.id} className="border-t border-amber-800/20"><td className="py-3">{new Date(row.created_at).toLocaleDateString('id-ID')}</td><td>{row.note}</td><td>{row.amount>0?'+':''}{row.amount}</td></tr>)}</tbody></table></div>
        {history?.data.length===0 && <p>Belum ada transaksi poin.</p>}
        {history?.last_page>1 && <div className="flex gap-3 mt-3"><button className={button} disabled={page===1} onClick={()=>setPage(p=>p-1)}>Sebelumnya</button><span>{page} / {history.last_page}</span><button className={button} disabled={page>=history.last_page} onClick={()=>setPage(p=>p+1)}>Berikutnya</button></div>}
        <h3 className="text-xl font-bold mt-6 mb-3">Ranking sepanjang waktu</h3>
        <div className="flex gap-3 mb-4">{['member','sponsor'].map(value=><button type="button" key={value} className={button + (category===value?' bg-amber-200 font-bold':'')} aria-pressed={category===value} onClick={()=>{setCategory(value);setRankPage(1);setRanking(null);}}>Ranking {value}</button>)}</div>
        <div className="overflow-x-auto"><table className="w-full text-left"><thead><tr><th>Peringkat</th><th>Nama</th><th>Total poin</th></tr></thead><tbody>{ranking?.data.map(row=><tr key={row.id} className="border-t border-amber-800/20"><td className="py-3">{row.rank}</td><td>{row.name}</td><td>{row.points}</td></tr>)}</tbody></table></div>
        {ranking?.data.length===0 && <p>Belum ada perolehan poin.</p>}
        {ranking?.last_page>1 && <div className="flex gap-3 mt-3"><button className={button} disabled={rankPage===1} onClick={()=>setRankPage(p=>p-1)}>Sebelumnya</button><span>{rankPage} / {ranking.last_page}</span><button className={button} disabled={rankPage>=ranking.last_page} onClick={()=>setRankPage(p=>p+1)}>Berikutnya</button></div>}
    </section>;
}
