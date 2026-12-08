"use client"
import { useState, useEffect } from "react"
import Image from "next/image"
import Container from "@/src/components/Container"
import SelectInput from "@/src/components/SelectInput"
import InputType from "@/src/components/Inputs"
import InvoiceMerch from "@/src/components/InvoiceMerch"
import { RevealSection } from "@/src/components/RevealSection"
import { ChevronUpIcon } from "@heroicons/react/24/solid"
import { merchandiseService } from "@/src/services/merchandiseService"
import { formatRupiah } from "@/src/lib/utils"
import { useRouter } from "next/navigation"
import ImageUpload from "@/src/components/ImageUpload"
import Swal from "sweetalert2"
import api from "@/src/services/api"
import BatikOverlay from "@/src/components/BatikOverlay"

export default function MerchandiseOrderPage() {
    const paymentMethodOptions = [
        { value: "transfer", label: "Bank Transfer" },
        { value: "qris", label: "QRIS" },
    ]

    const [usePoints, setUsePoints] = useState(false)
    const [rewards, setRewards] = useState(null)
    const [createdOrder, setCreatedOrder] = useState(null)
    const [item, setItem] = useState(null)
    const [qty, setQty] = useState(1)
    const [selectedSize, setSelectedSize] = useState("")
    const [submitLoading, setSubmitLoading] = useState(false)
    const [orderResult, setOrderResult] = useState(null)
    const [userData, setUserData] = useState(() => {
        if (typeof window !== "undefined") {
            const user = localStorage.getItem("user")
            return user ? JSON.parse(user) : null
        }
        return null
    })
    const [paymentFile, setPaymentFile] = useState(null)
    const [paymentMethod, setPaymentMethod] = useState("")
    const [confirmOrder, setConfirmedOrder] = useState(null)

    const [eventId] = useState(() => typeof window !== "undefined" ? new URLSearchParams(window.location.search).get("event_id") : null)
    const [eventPrice] = useState(() => typeof window !== "undefined" ? Number(new URLSearchParams(window.location.search).get("event_price")) || null : null)
    const [discountPercentage] = useState(() => typeof window !== "undefined" ? Number(new URLSearchParams(window.location.search).get("discount_percentage")) || null : null)

    const router = useRouter()

    useEffect(() => {
        const token = localStorage.getItem("token")
        if (!token) {
            Swal.fire({
                icon: "warning",
                title: "Belum login!",
                text: "Kamu harus login dulu untuk memesan merchandise.",
                confirmButtonText: "Login Sekarang",
            }).then(() => router.push("/members/detail"))
            return
        }

        api.get("/rewards").then(({data}) => setRewards(data.data)).catch(() => setRewards(null))

        const params = new URLSearchParams(window.location.search)
        const id = params.get("id")
        if (!id) return

        merchandiseService.getById(id)
            .then(res => setItem(res.data.data))
            .catch(err => console.error(err))
    }, [router])

    const activePrice = Number(item?.price ?? 0)
    const unitPoints = Number(item?.points_required) > 0
        ? Number(item.points_required)
        : (activePrice > 0 ? Math.ceil(activePrice / 1000) : 0)
    const unitAfterPoints = item?.price_after_points !== null && item?.price_after_points !== undefined
        ? Number(item.price_after_points)
        : 0
    const pointsNeeded = usePoints ? unitPoints * qty : 0
    const totalPrice = createdOrder ? Number(createdOrder.total_price) : (usePoints ? unitAfterPoints : activePrice) * qty
    const hasSizeStocks = Boolean(item?.has_size_stocks && item?.size_stocks && Object.keys(item.size_stocks).length > 0)
    const activeSizeStock = hasSizeStocks
        ? (selectedSize ? Number(item.size_stocks[selectedSize] ?? 0) : Number(item?.stock ?? 0))
        : Number(item?.stock ?? 0)

    async function submitOrder(e) {
        e.preventDefault()

        // ========== VALIDASI ==========
        if (!userData) {
            Swal.fire({ icon: "warning", title: "Belum login!", text: "Kamu harus login terlebih dahulu." })
            return
        }

        if (!userData.name) {
            Swal.fire({
                icon: "warning",
                title: "Data tidak lengkap!",
                text: "Nama kamu tidak ditemukan. Update profil dulu."
            })
            return
        }

        if (!userData.phone) {
            Swal.fire({
                icon: "warning",
                title: "Data tidak lengkap!",
                text: "Nomor telepon tidak ditemukan. Update profil dulu."
            })
            return
        }

        // ✅ Cek size hanya jika item punya size_options
        const hasSizeOptions = item.sizes && item.sizes.length > 0
        if (hasSizeOptions && !selectedSize) {
            Swal.fire({ icon: "warning", title: "Pilih ukuran dulu!" })
            return
        }

        if (qty < 1) {
            Swal.fire({ icon: "warning", title: "Minimal 1 item!" })
            return
        }

        if (qty > activeSizeStock) {
            Swal.fire({
                icon: "warning",
                title: "Stok tidak mencukupi!",
                text: hasSizeStocks && selectedSize
                    ? `Stok ukuran ${selectedSize} tersisa ${activeSizeStock}`
                    : `Stok tersisa ${activeSizeStock}`
            })
            return
        }

        if (totalPrice > 0 && !paymentFile) {
            Swal.fire({ icon: "warning", title: "Upload bukti pembayaran dulu!" })
            return
        }

        if (totalPrice > 0 && !paymentMethod) {
            Swal.fire({ icon: "warning", title: "Pilih metode pembayaran dulu!" })
            return
        }

        setSubmitLoading(true)

        try {
            const orderPayload = {
                merchandise_id: item.id,
                customer_name: userData.name,
                customer_contact: userData.phone,
                quantity: qty,
                use_points: usePoints,
                size: selectedSize || "One Size",
            }

            if (hasSizeOptions && selectedSize) {
                orderPayload.size = selectedSize
            }


            // ✅ PAKAI method "order" (bukan "createOrder")
            const order = createdOrder || (await merchandiseService.order(orderPayload)).data.data
            setCreatedOrder(order)

            // Upload payment
            const formData = new FormData()
            formData.append("payment_proof", paymentFile)

            formData.append("payment_method", paymentMethod)
            if (Number(order.total_price) > 0) await merchandiseService.uploadPayment(order.id, formData)

            setOrderResult({
                order_id: order.id,
                invoice_number: order.payment?.invoice_number || order.invoice_number || `INV-${order.id}`,
            })
            setConfirmedOrder(true)

            Swal.fire({
                icon: "success",
                title: "Order Berhasil!",
                text: Number(order.total_price) === 0 ? "Penukaran poin berhasil. Pesanan sudah dibayar." : "Pesananmu sudah dibuat. Tunggu konfirmasi dari admin.",
                timer: 3000,
                showConfirmButton: false,
            })

            setTimeout(() => {
                document.getElementById("invoice-section")?.scrollIntoView({ behavior: "smooth" })
            }, 300)

        } catch (err) {

            let errorMessage = "Terjadi kesalahan, coba lagi."

            if (err.response?.data?.message) {
                errorMessage = err.response.data.message
            } else if (err.response?.data?.errors) {
                const errors = err.response.data.errors
                const firstError = Object.values(errors)[0]
                errorMessage = Array.isArray(firstError) ? firstError[0] : firstError
            } else if (err.message) {
                errorMessage = err.message
            }

            Swal.fire({
                icon: "error",
                title: "Gagal!",
                text: errorMessage,
            })

            setConfirmedOrder(false)
        } finally {
            setSubmitLoading(false)
        }
    }

    if (!item) return <div className="flex justify-center p-16 text-2xl">Loading...</div>

    const sizeOptions = item.sizes?.map(s => ({ value: s, label: s })) ?? []
    const originalPrice = Number(item?.price) || 0;
    const hasDiscount = false; // Harga pembayaran mengikuti harga yang diverifikasi server.

    return (
        <Container className="flex flex-col gap-y-4 w-full px-4 md:px-0 ">
            <div className="relative bg-linear-to-br from-primary-light via-primary-light-active to-primary-light p-8">
                <BatikOverlay />
                <div className="max-w-306 mx-auto">
                    <RevealSection direction="up">
                        <div className="flex flex-col gap-y-4 mt-24 mb-4">
                            <div className="flex items-center justify-center w-full">
                                <h1 className="text-4xl font-bold font-young text-primary-darker text-center">{item.name}</h1>
                            </div>
                        </div>
                    </RevealSection>

                    <RevealSection direction="up">
                        {item.image_url ? (
                            <div className="w-full h-80 md:h-96 bg-tertiary-light/70 border border-primary-normal/25 rounded-xl flex items-center justify-center p-4 mt-4">
                                <img src={item.image_url} alt={item.name} className="max-h-full max-w-full object-contain" />
                            </div>
                        ) : (
                            <div className="h-80 w-full bg-neutral-bg flex items-center justify-center text-5xl font-bold font-young border-1">
                                {item.name.slice(0, 2).toUpperCase()}
                            </div>
                        )}
                    </RevealSection>

                    <RevealSection direction="up">
                        <div className="flex justify-center gap-8 flex-col md:flex-row">
                            <div className="flex flex-col items-center justify-center my-4 bg-primary-light border-neutral-normal border-2 p-4 w-full rounded-md" >
                                <div className="font-bold text-2xl">
                                    {hasSizeStocks && selectedSize ? `Stok Ukuran ${selectedSize}` : "Stok Tersisa"}
                                </div>
                                <div className={`font-bold text-3xl font-young ${activeSizeStock === 0 ? "text-red-500" : ""}`}>
                                    {activeSizeStock === 0 ? "Habis" : activeSizeStock}
                                </div>
                                {hasSizeStocks && (
                                    <div className="mt-2 flex flex-wrap justify-center gap-1.5">
                                        {Object.entries(item.size_stocks).map(([sz, st]) => (
                                            <span key={sz} className={`text-xs px-2 py-0.5 rounded font-semibold ${Number(st) === 0 ? "bg-red-100 text-red-600 line-through" : "bg-white text-neutral-dark border border-neutral-normal/40"}`}>
                                                {sz}: {Number(st)}
                                            </span>
                                        ))}
                                    </div>
                                )}
                            </div>
                            <div className="bg-primary-light border-2 border-neutral-normal my-4 p-4 w-full rounded-md">
                                <h3 className="text-4xl font-bold font-young mb-2">{item.name}</h3>
                                <div className="text-sm text-neutral-dark mb-4">{item.description}</div>

                                <div className="text-lg font-bold text-secondary-bg flex flex-wrap items-baseline gap-1.5">
                                    <span>Rp {formatRupiah(originalPrice)}</span>
                                    {unitPoints > 0 && (
                                        <>
                                            <span className="text-neutral-dark font-normal">/</span>
                                            <span className="text-amber-600">{unitPoints.toLocaleString("id-ID")} Poin</span>
                                        </>
                                    )}
                                    <span className="text-xs font-normal text-neutral-dark">/ pcs</span>
                                </div>
                                {unitPoints > 0 && (
                                    <div className="text-xs text-neutral-dark mt-1">
                                        Bisa dibeli menggunakan poin (1 poin = Rp 1.000)
                                    </div>
                                )}

                                {item.category && (
                                    <div className="text-sm mt-1">Kategori: <span className="font-medium">{item.category}</span></div>
                                )}
                            </div>
                        </div>
                    </RevealSection>

                    {item.stock === 0 ? (
                        <div className="flex justify-center items-center h-32 bg-neutral-bg text-white font-bold text-2xl font-young">
                            Stok Habis
                        </div>
                    ) : (
                        <form onSubmit={submitOrder} className="flex flex-col gap-8">
                            {createdOrder && !confirmOrder && <p role="status">Pesanan #{createdOrder.id} sudah dibuat. Jika unggah bukti gagal, kirim ulang di formulir ini; pesanan tidak dibuat dua kali.</p>}
                            <RevealSection direction="up">
                                <div className="flex flex-col bg-primary-light p-4 gap-4 border-neutral-normal border-2 rounded-md">
                                    <div className="flex justify-between">
                                        <div className="text-2xl font-bold font-young">Detail Order</div>
                                        <ChevronUpIcon className="w-4 h-4 md:w-8 md:h-8" />
                                    </div>
                                    <hr className="border-t-2 border-text-colors" />

                                    {/* Data Pemesan */}
                                    <div className="bg-green-50 border border-green-200 rounded-md p-4">
                                        <p className="font-medium text-green-700">Data Pemesan</p>
                                        <p className="text-sm mt-1">Nama: <span className="font-semibold">{userData?.name || "-"}</span></p>
                                        <p className="text-sm">Kontak: <span className="font-semibold">{userData?.phone || "-"}</span></p>
                                        <p className="text-sm">Email: <span className="font-semibold">{userData?.email || "-"}</span></p>
                                    </div>

                                    <div className="flex flex-col gap-2">
                                        <label className="font-medium text-xl">
                                            Jumlah <span className="text-red-500">*</span>
                                        </label>
                                        <div className="flex items-center gap-4">
                                            <button disabled={!!createdOrder} type="button" onClick={() => setQty(q => Math.max(1, q - 1))}
                                                className="cursor-pointer w-10 h-10 bg-neutral-normal text-white font-bold text-xl hover:bg-neutral-dark transition-colors">−</button>
                                            <span className="text-2xl font-bold w-8 text-center">{qty}</span>
                                            <button disabled={!!createdOrder || activeSizeStock <= 0} type="button" onClick={() => setQty(q => Math.min(Math.max(1, activeSizeStock), q + 1))}
                                                className="cursor-pointer w-10 h-10 bg-secondary-bg text-white font-bold text-xl hover:bg-secondary-bg-hover transition-colors">+</button>
                                        </div>
                                    </div>

                                    {hasSizeStocks ? (
                                        <div className="flex flex-col gap-2">
                                            <label className="font-medium text-xl">
                                                Pilih Ukuran <span className="text-red-500">*</span>
                                            </label>
                                            <div className="flex flex-wrap gap-2">
                                                {Object.entries(item.size_stocks).map(([sz, st]) => {
                                                    const stockNum = Number(st)
                                                    const isSelected = selectedSize === sz
                                                    const disabled = !!createdOrder || stockNum <= 0
                                                    return (
                                                        <button
                                                            key={sz}
                                                            type="button"
                                                            disabled={disabled}
                                                            onClick={() => {
                                                                setSelectedSize(sz)
                                                                setQty(q => Math.min(q, Math.max(1, stockNum)))
                                                            }}
                                                            className={`px-4 py-2 rounded-md border-2 text-sm font-bold transition-colors ${
                                                                disabled
                                                                    ? "border-neutral-normal/30 bg-neutral-light text-neutral-dark/40 cursor-not-allowed line-through"
                                                                    : isSelected
                                                                        ? "border-secondary-bg bg-secondary-bg text-white"
                                                                        : "border-neutral-normal bg-white text-primary-darker hover:border-secondary-bg cursor-pointer"
                                                            }`}
                                                        >
                                                            {sz} ({stockNum <= 0 ? "Habis" : `Stok: ${stockNum}`})
                                                        </button>
                                                    )
                                                })}
                                            </div>
                                        </div>
                                    ) : sizeOptions.length > 0 && (
                                        <SelectInput
                                            id="size"
                                            name="size"
                                            label="Ukuran"
                                            required
                                            placehold="Pilih ukuran..."
                                            options={sizeOptions}
                                            value={selectedSize}
                                            onChange={e => { if (!createdOrder) setSelectedSize(e.target.value) }}
                                        />
                                    )}
                                </div>
                            </RevealSection>

                            <RevealSection direction="up">
                                <div className="flex flex-col bg-primary-light border-neutral-normal border-2 p-4 gap-4 rounded-md">
                                    <div className="flex justify-between">
                                        <div className="text-2xl font-bold font-young">Payment Details</div>
                                        <ChevronUpIcon className="w-4 h-4 md:w-8 md:h-8" />
                                    </div>
                                    <hr className="border-t-2 border-text-colors" />

                                    <div className="flex justify-between">
                                        <div className="text-xl font-medium">Merchandise</div>
                                        <div className="text-xl font-medium">{item.name}</div>
                                    </div>
                                    <div className="flex justify-between">
                                        <div className="text-xl font-medium">Harga Satuan</div>
                                        <div className="flex flex-col items-end">
                                            {hasDiscount && (
                                                <div className="text-sm text-neutral-dark line-through">
                                                    Rp. {formatRupiah(item.price)}
                                                </div>
                                            )}
                                            <div className="text-xl font-medium">
                                                Rp. {formatRupiah(activePrice)}
                                            </div>
                                        </div>
                                    </div>
                                    <div className="flex justify-between">
                                        <div className="text-xl font-medium">Jumlah</div>
                                        <div className="text-xl font-medium">{qty} pcs</div>
                                    </div>
                                    <hr className="border-t border-neutral-normal" />
                                    <div className="flex justify-between">
                                        <div className="text-xl font-bold">Total</div>
                                        <div className="text-2xl font-bold">Rp. {formatRupiah(totalPrice)}</div>
                                    </div>

                                    {unitPoints > 0 && <div className="rounded-md border border-amber-700 bg-amber-50/50 p-4">
                                        <label className="flex items-center gap-3 cursor-pointer font-semibold">
                                            <input
                                                type="checkbox"
                                                checked={usePoints}
                                                disabled={!!createdOrder || !rewards || rewards.balance < unitPoints * qty || rewards.debt > 0}
                                                onChange={e => setUsePoints(e.target.checked)}
                                            />
                                            {unitAfterPoints > 0
                                                ? `Bayar dengan ${(unitPoints * qty).toLocaleString("id-ID")} poin + Rp ${formatRupiah(unitAfterPoints * qty)}`
                                                : `Bayar penuh dengan ${(unitPoints * qty).toLocaleString("id-ID")} poin (1 poin = Rp 1.000)`}
                                        </label>
                                        <p className="text-sm mt-1">Saldo poin kamu: <strong>{rewards ? Number(rewards.balance).toLocaleString("id-ID") : 'belum tersedia'} poin</strong>. Tier tidak turun setelah penukaran.</p>
                                        {usePoints && <p className="text-sm font-semibold text-amber-800 mt-1">Poin yang digunakan: {pointsNeeded.toLocaleString("id-ID")} poin</p>}
                                    </div>}
                                    {totalPrice > 0 ? <>
                                    <SelectInput
                                        id="paymentmethod"
                                        name="paymentmethod"
                                        label="Metode Pembayaran"
                                        required
                                        placehold="Pilih metode pembayaran..."
                                        options={paymentMethodOptions}
                                        value={paymentMethod}
                                        onChange={e => setPaymentMethod(e.target.value)}
                                    />

                                    <div className="bg-primary-light-active border border-neutral-normal p-4 text-sm text-neutral-dark">
                                        <div className="flex flex-col items-center">
                                            <div className="font-bold mb-1">Cara Pembayaran:</div>
                                            <div>Setelah order dikonfirmasi, silakan transfer ke rekening berikut:</div>
                                            <div className="mt-2 font-semibold text-xl">Mandiri 1480087846666</div>
                                            <div className="mt-2 font-semibold">An. Samarinda Hidup Hutan Hijau</div>
                                            <div className="mt-1">Atau scan QRIS di bawah ini:</div>
                                            <Image src="/assets/images/qris.jpeg" alt="QRIS" width={300} height={300} className="mt-2 object-contain" />
                                        </div>
                                    </div>

                                    <div className="flex flex-col gap-2 mt-4">
                                        <div className="font-bold text-xl">Upload Bukti Pembayaran</div>
                                        <ImageUpload
                                            id="paymentproof"
                                            label="Bukti Transfer (max 5MB)"
                                            required
                                            onChange={file => setPaymentFile(file)}
                                        />
                                    </div>
                                    </> : <p className="font-semibold">Dibayar sepenuhnya dengan poin. Tidak perlu transfer atau unggah bukti.</p>}
                                </div>
                            </RevealSection>

                            <RevealSection direction="up">
                                <button
                                    className={`flex justify-center font-young items-center rounded-md my-8 ${submitLoading ? "bg-primary-bg disabled" : "bg-secondary-bg hover:bg-secondary-bg-hover active:bg-secondary-bg-active"} h-16 font-bold text-xl text-white md:text-3xl w-full ${confirmOrder ? "hidden" : ""}`}
                                    type="submit"
                                    disabled={submitLoading}
                                >
                                    {submitLoading ? "Memproses..." : "Confirm Order"}
                                </button>
                            </RevealSection>
                        </form>
                    )}

                    {orderResult && userData && (
                        <RevealSection direction="up">
                            <div id="invoice-section">
                                <InvoiceMerch
                                    name={userData.name}
                                    email={userData.email}
                                    hash_id={userData.hash_id || userData.id}
                                    invoice_id={orderResult.invoice_number}
                                    merch_name={item.name}
                                    merch_price={formatRupiah(activePrice)}
                                    merch_qty={qty}
                                    merch_size={selectedSize}
                                    total_price={formatRupiah(totalPrice)}
                                    points_used={usePoints ? unitPoints * qty : 0}
                                />
                            </div>
                        </RevealSection>
                    )}
                </div>
            </div>
        </Container>
    )
}