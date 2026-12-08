// src/app/gallery/page.js
"use client";

import { useState, useEffect } from "react";
import Container from "@/src/components/Container";
import { galleryService } from "@/src/services/galleryService";
import BatikOverlay from "@/src/components/BatikOverlay";
import Link from "next/link";
import AlbumCard from "@/src/components/AlbumCard";

export default function Gallery() {
    const [albums, setAlbums] = useState([]);
    const [loadingAlbums, setLoadingAlbums] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        let active = true;
        galleryService
            .getAlbums()
            .then((res) => {
                if (!active) return;
                const albumData = res.data?.data || [];
                setAlbums(Array.isArray(albumData) ? albumData : []);
                setError(null);
            })
            .catch((err) => {
                if (!active) return;
                setError(err.response?.data?.message || "Gagal memuat album galeri.");
                setAlbums([]);
            })
            .finally(() => {
                if (active) setLoadingAlbums(false);
            });

        return () => {
            active = false;
        };
    }, []);

    if (loadingAlbums) {
        return (
            <Container className="flex flex-col w-full">
                <div className="relative bg-linear-to-br from-primary-light via-primary-light-active to-primary-light min-h-screen">
                    <BatikOverlay />
                    <div className="flex justify-center items-center min-h-screen">
                        <div className="text-center">
                            <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-primary mx-auto"></div>
                            <p className="mt-4 text-lg">Memuat galeri...</p>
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
                <div className="relative z-1 max-w-306 mx-auto px-4 md:px-6">
                    <div className="flex flex-col items-center text-center pt-28 pb-10">
                        <span className="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold tracking-widest uppercase bg-primary-darker text-primary-light mb-3">
                            Samarinda Hash House Harriers
                        </span>
                        <h1 className="text-4xl md:text-5xl font-bold font-display text-primary-darker text-balance">
                            Cerita Kami saat Berlari!
                        </h1>
                        <p className="text-sm md:text-base text-neutral-dark/75 max-w-2xl mt-3 text-pretty">
                            Dokumentasi momen kebersamaan, rute lintas alam, dan perayaan komunitas SH3 di setiap acara.
                        </p>
                    </div>

                    {error && (
                        <div className="bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl mb-6">
                            <p>{error}</p>
                        </div>
                    )}

                    <div className="mb-12">
                        <div className="flex flex-wrap items-center justify-between gap-3 mb-6">
                            <div>
                                <span className="text-xs font-bold tracking-widest uppercase text-primary-dark">
                                    Dokumentasi Event
                                </span>
                                <h2 className="text-2xl md:text-3xl font-bold font-display text-primary-darker">
                                    Album Galeri
                                </h2>
                            </div>
                            {albums.length > 0 && (
                                <Link
                                    href="/gallery/albums"
                                    className="inline-flex items-center gap-1.5 rounded-full bg-primary-darker px-5 py-2.5 text-sm font-semibold text-primary-light shadow-sm hover:bg-secondary-bg hover:text-white transition-all"
                                >
                                    Lihat Semua <span aria-hidden="true">&rarr;</span>
                                </Link>
                            )}
                        </div>

                        {albums.length === 0 && !error ? (
                            <div className="rounded-2xl bg-tertiary-light border border-primary-normal/30 py-16 px-6 text-center shadow-sm">
                                <p className="text-lg font-bold font-display text-primary-darker">Belum ada album galeri.</p>
                                <p className="text-sm text-neutral-dark/75 mt-1">Dokumentasi event terbaru akan tampil di sini.</p>
                            </div>
                        ) : (
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                                {albums.map((album) => (
                                    <AlbumCard key={album.id} album={album} />
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </Container>
    );
}
