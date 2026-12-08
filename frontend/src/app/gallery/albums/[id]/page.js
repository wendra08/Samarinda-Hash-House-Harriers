// src/app/gallery/albums/[id]/page.js
"use client";

import { useState, useEffect, use } from "react";
import Container from "@/src/components/Container";
import BatikOverlay from "@/src/components/BatikOverlay";
import { galleryService } from "@/src/services/galleryService";
import Link from "next/link";

export default function AlbumDetail({ params }) {
    const { id } = use(params);
    
    const [album, setAlbum] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [activePhoto, setActivePhoto] = useState(null);

    useEffect(() => {
        if (!id) return;
        
        galleryService
            .getAlbumDetail(id)
            .then((res) => {
                setAlbum(res.data?.data);
                setError(null);
            })
            .catch((err) => {
                setError(err.response?.data?.message || "Gagal memuat album");
            })
            .finally(() => setLoading(false));
    }, [id]);

    if (loading) {
        return (
            <Container className="flex flex-col w-full">
                <div className="relative bg-linear-to-br from-primary-light via-primary-light-active to-primary-light min-h-screen">
                    <BatikOverlay />
                    <div className="flex justify-center items-center min-h-screen">
                        <div className="text-center">
                            <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-primary mx-auto"></div>
                            <p className="mt-4 text-lg">Memuat album...</p>
                        </div>
                    </div>
                </div>
            </Container>
        );
    }

    if (error || !album) {
        return (
            <Container className="flex flex-col w-full">
                <div className="relative bg-linear-to-br from-primary-light via-primary-light-active to-primary-light min-h-screen">
                    <BatikOverlay />
                    <div className="flex justify-center items-center min-h-screen">
                        <div className="text-center">
                            <p className="text-xl text-red-600">{error || "Album tidak ditemukan"}</p>
                            <Link href="/gallery" className="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-darker px-5 py-2.5 text-sm font-semibold text-primary-light shadow-sm hover:bg-secondary-bg hover:text-white transition-all">
                                <span aria-hidden="true">&larr;</span> Kembali ke Galeri
                            </Link>
                        </div>
                    </div>
                </div>
            </Container>
        );
    }

    return (
        <Container className="flex flex-col w-full">
            <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pb-16">
                <BatikOverlay />
                <div className="relative z-1 max-w-306 mx-auto px-4 md:px-6 py-8 mt-16">
                    {/* Back button */}
                    <Link
                        href="/gallery"
                        className="inline-flex items-center gap-2 rounded-full bg-primary-darker px-5 py-2.5 text-sm font-semibold text-primary-light shadow-sm hover:bg-secondary-bg hover:text-white transition-all mb-6"
                    >
                        <span aria-hidden="true">&larr;</span> Kembali ke Galeri
                    </Link>

                    {/* Album Info */}
                    <div className="bg-tertiary-light rounded-2xl shadow-sm p-6 mb-8 border border-primary-normal/30">
                        <h1 className="text-3xl md:text-4xl font-bold font-display text-primary-darker">{album.title}</h1>
                        {album.description && (
                            <p className="text-neutral-dark/80 mt-2">{album.description}</p>
                        )}
                        <div className="flex items-center gap-3 mt-4 flex-wrap">
                            {album.event && (
                                <span className="inline-flex items-center rounded-full bg-primary-light px-3 py-1 text-xs font-semibold text-primary-darker border border-primary-normal/25">
                                    Event: {album.event.title}
                                </span>
                            )}
                            <span className="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">
                                {album.galleries?.length || album.galleries_count || 0} Foto Sorotan
                            </span>
                        </div>
                    </div>

                    {/* Gallery Grid (5+ Foto Dokumentasi) */}
                    {album.galleries && album.galleries.length > 0 ? (
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                            {album.galleries.map((media, idx) => (
                                <div
                                    key={media.id}
                                    onClick={() => media.type !== "video" && setActivePhoto(media)}
                                    className={`relative overflow-hidden rounded-2xl shadow-sm bg-tertiary-light border border-primary-normal/30 group ${
                                        idx === 0 && album.galleries.length === 5 ? "sm:col-span-2 lg:col-span-2" : ""
                                    } ${media.type !== "video" ? "cursor-pointer" : ""}`}
                                >
                                    {media.type === "video" ? (
                                        <video
                                            src={media.url}
                                            controls
                                            className="w-full h-72 object-contain bg-black"
                                            poster={media.thumb || undefined}
                                        />
                                    ) : (
                                        <img
                                            src={media.url || media.thumb}
                                            alt={media.title || `Dokumentasi ${idx + 1}`}
                                            className="w-full h-72 object-cover transition-transform duration-300 group-hover:scale-105"
                                            onError={(e) => {
                                                e.target.src = "/assets/images/placeholder.png";
                                            }}
                                        />
                                    )}
                                    {media.title && (
                                        <div className="absolute bottom-0 left-0 right-0 bg-linear-to-t from-black/65 to-transparent p-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <p className="text-white text-xs font-medium truncate">{media.title}</p>
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    ) : (
                        <div className="text-center py-16 bg-tertiary-light border border-primary-normal/30 rounded-2xl shadow-sm">
                            <p className="text-neutral-dark/75">Belum ada foto dokumentasi dalam album ini.</p>
                        </div>
                    )}

                    {/* CTA Link Google Drive di Bawah Deretan Foto */}
                    {album.gdrive_folder_url && (
                        <div className="mt-10 rounded-2xl bg-tertiary-light border-2 border-primary-normal/30 shadow-sm p-6 md:p-8 flex flex-col md:flex-row items-center justify-between gap-5">
                            <div className="text-center md:text-left">
                                <h2 className="text-xl md:text-2xl font-bold font-display text-primary-darker">
                                    Lihat Keseluruhan Dokumentasi
                                </h2>
                                <p className="text-sm text-neutral-dark/80 mt-1">
                                    Foto di atas merupakan sorotan acara. Klik tombol di samping untuk melihat dan mengunduh seluruh koleksi foto lengkap di Google Drive.
                                </p>
                            </div>
                            <a
                                href={album.gdrive_folder_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center justify-center gap-2.5 bg-secondary-bg hover:bg-secondary-bg-hover text-white font-semibold px-6 py-3.5 rounded-xl shadow-md transition-colors whitespace-nowrap shrink-0"
                            >
                                <svg className="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M8.25 3.75h7.5l6.75 11.7-3.75 6.3H5.25l-3.75-6.3L8.25 3.75zm1.35 2.25L4.35 15l2.4 4.05h10.5L19.65 15 14.4 6H9.6z" />
                                </svg>
                                Buka Dokumentasi Lengkap di Google Drive
                            </a>
                        </div>
                    )}

                    {/* Lightbox Preview Modal */}
                    {activePhoto && (
                        <div
                            role="dialog"
                            aria-modal="true"
                            onClick={() => setActivePhoto(null)}
                            className="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
                        >
                            <div className="relative max-w-4xl w-full" onClick={(e) => e.stopPropagation()}>
                                <button
                                    type="button"
                                    onClick={() => setActivePhoto(null)}
                                    aria-label="Tutup pratinjau"
                                    className="cursor-pointer absolute -top-11 right-0 rounded-full bg-white/15 px-3.5 py-1.5 text-sm font-semibold text-white hover:bg-white/25"
                                >
                                    Tutup &times;
                                </button>
                                <img
                                    src={activePhoto.url || activePhoto.thumb}
                                    alt={activePhoto.title || album.title}
                                    className="w-full max-h-[82vh] object-contain rounded-xl shadow-2xl bg-black/30"
                                />
                                {activePhoto.title && (
                                    <p className="mt-2 text-center text-sm text-white/90">{activePhoto.title}</p>
                                )}
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </Container>
    );
}