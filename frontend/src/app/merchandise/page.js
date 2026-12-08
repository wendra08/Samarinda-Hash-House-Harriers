// src/app/merchandise/page.js
"use client";

import { useState, useEffect } from "react";
import Container from "@/src/components/Container";
import { RevealSection } from "@/src/components/RevealSection";
import { merchandiseService } from "@/src/services/merchandiseService";
import MerchandiseCard from "@/src/components/MerchandiseCard";
import BatikOverlay from "@/src/components/BatikOverlay";
import Pagination from "@/src/components/Pagination";

export default function MerchandisePage() {
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);

    // Pagination state
    const [currentPage, setCurrentPage] = useState(1);
    const itemsPerPage = 8;

    useEffect(() => {
        let active = true;
        merchandiseService
            .getAll()
            .then((res) => {
                if (active) {
                    const data = res.data?.data || [];
                    setItems(Array.isArray(data) ? data : []);
                }
            })
            .catch((err) => console.error(err))
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
        };
    }, []);

    // Pagination logic
    const totalItems = items.length;
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    const startIndex = (currentPage - 1) * itemsPerPage;
    const paginatedItems = items.slice(startIndex, startIndex + itemsPerPage);

    const handlePageChange = (page) => {
        setCurrentPage(page);
        window.scrollTo({ top: 0, behavior: "smooth" });
    };

    return (
        <Container className="flex flex-col w-full">
            <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pb-16">
                <BatikOverlay />
                <div className="max-w-306 mx-auto w-full px-4 md:px-6 relative z-1">
                    <RevealSection direction="up">
                        <div className="flex flex-col items-center text-center pt-28 pb-10">
                            <span className="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold tracking-widest uppercase bg-primary-darker text-primary-light mb-3">
                                Samarinda Hash House Harriers
                            </span>
                            <h1 className="text-4xl md:text-5xl font-bold font-display text-primary-darker text-balance">
                                Merchandise Resmi SH3
                            </h1>
                            <p className="text-sm md:text-base text-neutral-dark/75 max-w-2xl mt-3 text-pretty">
                                Dapatkan merchandise resmi Samarinda Hash House Harriers atau tukarkan poin reward milik Anda.
                            </p>
                        </div>
                    </RevealSection>

                    {/* Grid */}
                    {loading ? (
                        <div className="flex justify-center p-16 text-lg font-display text-primary-darker min-h-screen">Memuat merchandise...</div>
                    ) : items.length === 0 ? (
                        <div className="flex justify-center p-16 text-lg font-display text-neutral-dark/75 min-h-screen">
                            Belum ada merchandise tersedia.
                        </div>
                    ) : (
                        <>
                            <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 my-8">
                                {paginatedItems.map((item) => (
                                    <RevealSection key={item.id} direction="up" delay="100">
                                        <MerchandiseCard
                                            id={item.id}
                                            name={item.name}
                                            price={item.price}
                                            image_url={item.image_url}
                                            stock={item.stock}
                                            sizes={item.sizes}
                                            size_stocks={item.size_stocks}
                                            has_size_stocks={item.has_size_stocks}
                                            points_required={item.points_required}
                                            isPointRedeemable={item.isPointRedeemable}
                                            price_after_points={item.price_after_points}
                                        />
                                    </RevealSection>
                                ))}
                            </div>

                            {/* Pagination */}
                            {totalPages > 1 && (
                                <Pagination
                                    currentPage={currentPage}
                                    totalPages={totalPages}
                                    onPageChange={handlePageChange}
                                />
                            )}
                        </>
                    )}
                </div>
            </div>
        </Container>
    );
}