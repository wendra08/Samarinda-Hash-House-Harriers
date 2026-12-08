// src/app/gallery/albums/page.js
"use client";

import Container from "@/src/components/Container";
import AlbumCard from "@/src/components/AlbumCard";
import BatikOverlay from "@/src/components/BatikOverlay";
import { galleryService } from "@/src/services/galleryService";
import { useState, useEffect, useMemo } from "react";
import Link from "next/link";
import { useSearchParams, useRouter } from "next/navigation";

import Pagination from "@/src/components/Pagination";

const ITEMS_PER_PAGE = 6;

export default function GalleryAlbums() {
    const searchParams = useSearchParams();
    const router = useRouter();
    const currentPage = parseInt(searchParams.get("page") || "1", 10);
    
    const [allAlbums, setAllAlbums] = useState([]); // Simpan semua album
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    const totalPages = Math.max(1, Math.ceil(allAlbums.length / ITEMS_PER_PAGE));

    // Handle page change
    const handlePageChange = (page) => {
        if (page >= 1 && page <= totalPages) {
            router.push(`/gallery/albums?page=${page}`);
        }
    };

    // 🔥 Fetch semua album (tanpa pagination dari backend)
    useEffect(() => {
        galleryService
            .getAlbums() // 🔥 Tidak kirim page/per_page
            .then((res) => {
                const data = res.data?.data || [];
                setAllAlbums(data);
                setError(null);
            })
            .catch((err) => {
                console.error("Error fetching albums:", err);
                setError(err.response?.data?.message || "Gagal memuat album");
                setAllAlbums([]);
            })
            .finally(() => setLoading(false));
    }, []);

    useEffect(() => {
        if (!loading && currentPage > totalPages) {
            router.replace(`/gallery/albums?page=${totalPages}`);
        }
    }, [loading, currentPage, totalPages, router]);

    // 🔥 Client-side pagination: potong data berdasarkan halaman
    const paginatedAlbums = useMemo(() => {
        const start = (currentPage - 1) * ITEMS_PER_PAGE;
        const end = start + ITEMS_PER_PAGE;
        return allAlbums.slice(start, end);
    }, [allAlbums, currentPage]);

    const totalItems = allAlbums.length;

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

    return (
        <Container className="flex flex-col w-full">
            <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pb-16">
                <BatikOverlay />
                <div className="relative z-1 max-w-306 mx-auto px-4 md:px-6 py-8">
                    {/* Header */}
                    <div className="flex flex-wrap items-end justify-between gap-4 mb-8 mt-16">
                        <div>
                            <Link
                                href="/gallery"
                                className="inline-flex items-center gap-2 rounded-full bg-primary-darker px-5 py-2.5 text-sm font-semibold text-primary-light shadow-sm hover:bg-secondary-bg hover:text-white transition-all mb-5"
                            >
                                <span aria-hidden="true">&larr;</span> Kembali ke Galeri
                            </Link>
                            <h1 className="text-4xl md:text-5xl font-bold font-display text-primary-darker">
                                Album Galeri
                            </h1>
                            <p className="text-sm md:text-base text-neutral-dark/75 mt-2">
                                Kumpulan foto dan video dari setiap event SH3
                            </p>
                        </div>
                        <span className="text-sm font-semibold bg-tertiary-light text-primary-darker px-3.5 py-1.5 rounded-full border border-primary-normal/30">
                            {totalItems} album
                        </span>
                    </div>

                    {/* Error */}
                    {error && (
                        <div className="bg-red-50 border border-red-200 text-red-700 p-4 rounded-md mx-4 mb-6">
                            <p>{error}</p>
                        </div>
                    )}

                    {/* Album Grid */}
                    {paginatedAlbums.length === 0 && !error ? (
                        <div className="text-center py-16">
                            <p className="text-2xl text-neutral-dark">
                                Belum ada album galeri.
                            </p>
                        </div>
                    ) : (
                        <>
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6 px-4">
                                {paginatedAlbums.map((album) => (
                                    <AlbumCard key={album.id} album={album} />
                                ))} 
                            </div>

                            {/* 🔥 Pagination - maksimal 2 halaman */}
                            {totalPages > 1 && (
                                <div className="mt-8 px-4">
                                    <Pagination
                                        currentPage={currentPage}
                                        totalPages={totalPages}
                                        onPageChange={handlePageChange}
                                    />
                                </div>
                            )}
                        </>
                    )}
                </div>
            </div>
        </Container>
    );
}