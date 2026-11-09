"use client";
import Container from "@/src/components/Container";
import { RevealSection } from "@/src/components/RevealSection";
import BatikOverlay from "@/src/components/BatikOverlay";
import { useState, useEffect } from "react";
import { organisationService } from "@/src/services/organisationService";

export default function About() {
  const [tree, setTree] = useState([]);
  const [years, setYears] = useState([]);
  const [selectedYear, setSelectedYear] = useState(new Date().getFullYear());
  const [loading, setLoading] = useState(true);

  function OrgNode({ node }) {
    const hasChildren = node.children && node.children.length > 0;

    const positionName = node.position_name || node.position || "Jabatan";
    const holders = (node.holders && node.holders.length > 0)
      ? node.holders
      : (node.name ? [{
          name: node.name,
          photo: node.photo || node.avatar,
          avatar: node.avatar || node.photo,
          role_description: node.role_description,
          period_text: node.period_text || ''
        }] : []);

    // Jangan tampilkan node jika tidak ada pemegang jabatan di admin
    if (holders.length === 0 && !hasChildren) {
      return null;
    }

    return (
      <div className="flex flex-col items-center">
        {/* Card jabatan - HANYA tampil jika ada data anggota dari admin */}
        {holders.length > 0 && (
          <div className="flex flex-wrap justify-center gap-3">
            {holders.map((holder, i) => (
              <div
                key={i}
                className="flex flex-col items-center bg-primary-light border-2 border-neutral-normal p-4 min-w-44 max-w-52 text-center rounded-xl shadow-md transition-all hover:scale-105"
              >
                {holder.photo || holder.avatar ? (
                  <img
                    src={holder.photo || holder.avatar}
                    alt={holder.name}
                    className="w-14 h-14 rounded-full object-cover border-2 border-neutral-normal mb-2 shadow"
                  />
                ) : (
                  <div className="w-14 h-14 rounded-full bg-secondary-bg flex items-center justify-center text-white font-bold text-base mb-2 shadow-inner">
                    {holder.name?.charAt(0).toUpperCase() || "?"}
                  </div>
                )}
                <div className="font-bold font-young text-sm text-neutral-normal leading-tight">
                  {positionName}
                </div>
                <div className="text-xs text-neutral-dark mt-1 font-semibold">
                  {holder.name}
                </div>
                {holder.role_description && (
                  <div className="text-[11px] text-neutral-dark/80 mt-1 italic">
                    {holder.role_description}
                  </div>
                )}
                {holder.period_text && (
                  <div className="text-[10px] text-neutral-dark mt-1 opacity-60 font-mono">
                    {holder.period_text}
                  </div>
                )}
              </div>
            ))}
          </div>
        )}

        {/* Garis penghubung ke children */}
        {hasChildren && (
          <>
            <div className="w-0.5 h-6 bg-neutral-normal" />
            <div className="flex flex-row items-start gap-4 md:gap-8">
              {node.children.map((child, i) => (
                <div key={i} className="flex flex-col items-center">
                  {/* Garis horizontal */}
                  {node.children.length > 1 && (
                    <div className="w-full h-0.5 bg-neutral-normal" />
                  )}
                  <div className="w-0.5 h-6 bg-neutral-normal" />
                  <OrgNode node={child} />
                </div>
              ))}
            </div>
          </>
        )}
      </div>
    );
  }

  function OrgTree({ nodes }) {
    // Pisahkan Dewan Penasihat agar tampil rapi di atas/samping bagan
    const penasihatList = nodes.filter(
      (n) => n.position === "Penasihat" || n.name?.toLowerCase().includes("penasihat")
    );
    const mainNodes = nodes.filter(
      (n) => n.position !== "Penasihat" && !n.name?.toLowerCase().includes("penasihat")
    );

    return (
      <div className="overflow-x-auto pb-8 w-full">
        {/* Dewan Penasihat (Hanya tampil jika ada data di admin) */}
        {penasihatList.length > 0 && (
          <div className="mb-10 p-6 bg-primary-light/60 border-2 border-neutral-normal rounded-2xl max-w-4xl mx-auto shadow-sm">
            <h3 className="text-xl font-bold font-young text-primary-darker text-center mb-4">
              Dewan Penasihat
            </h3>
            <div className="flex flex-wrap justify-center gap-4">
              {penasihatList.map((advisor, idx) => (
                <div
                  key={idx}
                  className="flex items-center gap-3 bg-white border border-neutral-normal/40 px-4 py-2.5 rounded-xl shadow-xs"
                >
                  {advisor.avatar || advisor.photo ? (
                    <img
                      src={advisor.avatar || advisor.photo}
                      alt={advisor.name}
                      className="w-10 h-10 rounded-full object-cover border border-neutral-normal"
                    />
                  ) : (
                    <div className="w-10 h-10 rounded-full bg-secondary-bg text-white font-bold flex items-center justify-center text-sm">
                      {advisor.name?.charAt(0).toUpperCase() || "?"}
                    </div>
                  )}
                  <div className="text-left">
                    <p className="font-bold text-sm text-neutral-dark">{advisor.name}</p>
                    <p className="text-xs text-neutral-normal font-medium">Penasihat</p>
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}

        {/* Bagan Pohon Struktur Utama (Hash Master -> Wakil -> Ketua Seksi) */}
        <div className="flex flex-col items-center min-w-max mx-auto">
          {mainNodes.map((node, i) => (
            <OrgNode key={i} node={node} />
          ))}
        </div>
      </div>
    );
  }

  useEffect(() => {
    // Ambil available years
    organisationService
      .getYears()
      .then((res) => setYears(res.data.data))
      .catch((err) => console.error(err));
  }, []);

  useEffect(() => {
    setLoading(true);
    organisationService
      .getTree(selectedYear)
      .then((res) => {
        const payload = res.data?.data;
        const treeData = Array.isArray(payload?.tree) ? payload.tree : (Array.isArray(payload) ? payload : []);
        setTree(treeData);
      })
      .catch((err) => console.error("Error:", err)) // ← tambah ini
      .finally(() => setLoading(false));
  }, [selectedYear]);

  return (
    <Container className="flex flex-col">
      <div className="relative bg-linear-to-b from-primary-light to-primary-light-hover">
        <BatikOverlay />

        {/* Header */}
        <div className="flex flex-col flex-1 items-center justify-center text-primary-dark-active p-8 mt-16">
          <h1 className="text-5xl font-bold font-young">Struktur Organisasi</h1>
        </div>

        {/* Struktur Organisasi dari API */}
        {/* Struktur Organisasi dari API */}
        <RevealSection direction="up">
          <div className="p-8">
            <div className="flex flex-col max-w-306 mx-auto w-full gap-8">
              <div className="flex flex-col md:flex-row justify-between items-center">
                <div className="font-bold text-4xl font-young md:p-4 text-primary-dark-active">
                  Struktur Tahun
                </div>
                {years.length > 0 && (
                  <select
                    value={selectedYear}
                    onChange={(e) => setSelectedYear(e.target.value)}
                    className="border-2 border-neutral-normal bg-primary-light px-4 py-2 font-young text-lg"
                  >
                    {years.map((year) => (
                      <option key={year} value={year}>{year}</option>
                    ))}
                  </select>
                )}
              </div>

              {loading ? (
                <div className="flex justify-center p-8 text-xl">Loading...</div>
              ) : tree.length === 0 ? (
                <div className="flex justify-center p-8 text-xl text-neutral-dark h-screen">
                  Tidak ada data struktur organisasi.
                </div>
              ) : (
                <OrgTree nodes={tree} />
              )}
            </div>
          </div>
        </RevealSection>
      </div>
    </Container>
  );
}
