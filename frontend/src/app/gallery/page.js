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
            <div className="relative bg-linear-to-br from-primary-light via-primary-light-active to-primary-light min-h-screen pb-16">
                <BatikOverlay />
                <div className="relative gap-y-4 max-w-306 mx-auto px-4 md:px-0">
                    <h1 className="text-5xl font-bold text-center p-8 font-young mt-16">
                        Cerita Kami saat Berlari!
                    </h1>

                    {error && (
                        <div className="bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl mx-4 mb-6">
                            <p>{error}</p>
                        </div>
                    )}

                    <div className="mb-12">
                        <div className="flex items-center justify-between mb-6 px-4">
                            <h2 className="text-2xl font-bold text-primary-darker">Album Galeri</h2>
                            {albums.length > 0 && (
                                <Link
                                    href="/gallery/albums"
                                    className="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-4 py-2 text-sm font-semibold text-primary-darker border border-primary-normal/25 shadow-sm hover:bg-white hover:border-secondary-bg hover:text-secondary-bg transition-all"
                                >
                                    Lihat Semua <span aria-hidden="true">&rarr;</span>
                                </Link>
                            )}
                        </div>

                        {albums.length === 0 && !error ? (
                            <div className="mx-4 rounded-2xl bg-white/85 border border-primary-normal/20 py-16 px-6 text-center shadow-sm">
                                <p className="text-lg font-semibold text-primary-darker">Belum ada album galeri.</p>
                                <p className="text-sm text-neutral-dark mt-1">Dokumentasi event terbaru akan tampil di sini.</p>
                            </div>
                        ) : (
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 px-4 md:px-0">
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
