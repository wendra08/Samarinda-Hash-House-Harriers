// src/components/MerchandiseCard.jsx
import Link from "next/link";
import { formatRupiah } from "@/src/lib/utils";

export default function MerchandiseCard({
    id,
    name,
    price,
    image_url,
    stock,
    sizes,
    size_stocks = null,
    has_size_stocks = false,
    points_required = 0,
    isPointRedeemable = true,
    price_after_points = null,
}) {
    const numericPrice = Number(price || 0);
    const effectivePoints = Number(points_required) > 0
        ? Number(points_required)
        : (numericPrice > 0 ? Math.ceil(numericPrice / 1000) : 0);
    const isRedeemable = Boolean(isPointRedeemable && effectivePoints > 0);

    // 🔥 Helper: normalisasi sizes ke array
    const normalizeSizes = (sizes) => {
        if (!sizes) return [];
        
        // Jika sudah array
        if (Array.isArray(sizes)) return sizes;
        
        // Jika string, coba parse JSON atau split koma
        if (typeof sizes === "string") {
            try {
                const parsed = JSON.parse(sizes);
                if (Array.isArray(parsed)) return parsed;
            } catch {
                // Bukan JSON, split by comma
                return sizes.split(",").map(s => s.trim()).filter(Boolean);
            }
        }
        
        return [];
    };

    const sizeList = normalizeSizes(sizes);
    const sizeStockEntries = has_size_stocks && size_stocks && typeof size_stocks === "object"
        ? Object.entries(size_stocks)
        : [];

    return (
        <div className="flex flex-col h-full bg-white border-2 border-neutral-normal hover:border-secondary-bg transition-colors rounded-md shadow-sm hover:shadow-md">
            {/* Gambar */}
            <div className="relative w-full h-64 overflow-hidden bg-tertiary-light/60 rounded-t-md flex items-center justify-center p-3">
                {image_url ? (
                    <img
                        src={image_url}
                        alt={name}
                        className="w-full h-full object-contain"
                        onError={(e) => {
                            e.target.src = "/assets/images/placeholder.png";
                        }}
                    />
                ) : (
                    <img
                        src="/assets/images/placeholder.png"
                        alt={name}
                        className="w-full h-full object-contain"
                    />
                )}

                {/* Badge Stok Menipis */}
                {stock <= 10 && stock > 0 && (
                    <div className="absolute top-2 right-2 bg-yellow-500 text-white text-xs font-bold px-2 py-1 rounded-md">
                        Sisa {stock}
                    </div>
                )}

                {/* Badge Stok Habis */}
                {stock === 0 && (
                    <div className="absolute inset-0 bg-black/50 flex items-center justify-center">
                        <span className="text-white font-bold text-lg">Habis</span>
                    </div>
                )}

                {/* Badge "Tukar Poin" */}
                {isRedeemable && stock > 0 && (
                    <div className="absolute top-2 left-2 bg-amber-500 text-white text-xs font-bold px-2 py-1 rounded-md flex items-center gap-1 shadow-md">
                        {effectivePoints.toLocaleString("id-ID")} Poin
                    </div>
                )}
            </div>

            {/* Info */}
            <div className="p-3 flex flex-col gap-1 flex-1">
                <div className="flex flex-col gap-1 flex-1">
                    <div className="font-semibold text-sm line-clamp-2 group-hover:text-secondary-bg transition-colors">
                        {name}
                    </div>

                    {/* Harga / Poin */}
                    <div className="font-bold text-secondary-bg flex flex-wrap items-baseline gap-1">
                        <span>Rp {formatRupiah(numericPrice)}</span>
                        {isRedeemable && (
                            <>
                                <span className="text-neutral-dark font-normal">/</span>
                                <span className="text-amber-600">{effectivePoints.toLocaleString("id-ID")} Poin</span>
                            </>
                        )}
                    </div>
                    {isRedeemable && price_after_points !== null && Number(price_after_points) > 0 && Number(price_after_points) < numericPrice && (
                        <div className="text-[11px] text-neutral-dark">
                            Atau {effectivePoints.toLocaleString("id-ID")} poin + Rp {formatRupiah(price_after_points)}
                        </div>
                    )}

                    {/* Size & Stok per Size */}
                    {sizeStockEntries.length > 0 ? (
                        <div className="mt-1 flex flex-wrap gap-1">
                            {sizeStockEntries.map(([sz, qty]) => (
                                <span
                                    key={sz}
                                    className={`text-[11px] px-1.5 py-0.5 rounded font-medium ${
                                        Number(qty) <= 0
                                            ? "bg-red-50 text-red-500 line-through"
                                            : "bg-neutral-light text-neutral-dark"
                                    }`}
                                >
                                    {sz}: {Number(qty)}
                                </span>
                            ))}
                        </div>
                    ) : sizeList.length > 0 && (
                        <div className="text-xs text-neutral-dark">
                            Size: {sizeList.join(", ")}
                        </div>
                    )}
                </div>

                {/* Button */}
                <Link
                    href={`/merchandise/order?id=${id}`}
                    className={`mt-2 text-white text-center px-5 py-2.5 text-sm font-medium transition-colors font-young shadow-md rounded-md
                        ${
                            stock === 0
                                ? "bg-neutral-normal pointer-events-none opacity-60"
                                : "bg-primary-bg hover:bg-primary-bg-hover active:bg-primary-bg-active"
                        }`}
                >
                    {stock === 0 ? "Habis" : "Pesan Sekarang"}
                </Link>
            </div>
        </div>
    );
}