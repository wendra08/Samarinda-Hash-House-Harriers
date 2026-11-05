"use client";

import { useState, useEffect } from "react";
import { useRouter } from "next/navigation";
import Container from "@/src/components/Container";
import { RevealSection } from "@/src/components/RevealSection";
import BatikOverlay from "@/src/components/BatikOverlay";
import { membershipService } from "@/src/services/membershipService";
import { useAuth } from "@/src/contexts/AuthContext";
import Swal from "sweetalert2";
import { formatRupiah, dateConverted } from "@/src/lib/utils";
import ImageUpload from "@/src/components/ImageUpload";
import SelectInput from "@/src/components/SelectInput";
import Link from "next/link";
import { StarIcon } from "@heroicons/react/24/solid";

export default function MembershipPage() {
    const { user, isLoggedIn, loading: authLoading } = useAuth();
    const router = useRouter();
    const [loading, setLoading] = useState(true);
    const [status, setStatus] = useState(null);
    const [walletData, setWalletData] = useState(null);
    const [history, setHistory] = useState([]);
    const [plans, setPlans] = useState([]);
    const [selectedPlan, setSelectedPlan] = useState("");
    const [paymentMethod, setPaymentMethod] = useState("transfer");
    const [paymentProof, setPaymentProof] = useState(null);
    const [submitting, setSubmitting] = useState(false);

    // Ambil data membership & wallet
    useEffect(() => {
        if (authLoading) return;
        if (!isLoggedIn) {
            router.push("/members/detail");
            return;
        }

        const fetchData = async () => {
            setLoading(true);
            try {
                const [statusRes, historyRes, plansRes, walletRes] = await Promise.all([
                    membershipService.getStatus(),
                    membershipService.getHistory(),
                    membershipService.getPlans(),
                    membershipService.getWallet().catch(() => ({ data: { data: null } })),
                ]);

                const plansData = plansRes.data?.data || [];
                setPlans(Array.isArray(plansData) ? plansData : []);
                
                setStatus(statusRes.data?.data || null);
                setHistory(historyRes.data?.data || []);
                setWalletData(walletRes.data?.data || null);
            } catch (err) {
                setPlans([]);
                Swal.fire({
                    icon: "error",
                    title: "Gagal Memuat Data",
                    text: err.response?.data?.message || "Terjadi kesalahan",
                });
            } finally {
                setLoading(false);
            }
        };

        fetchData();
    }, [isLoggedIn, router, authLoading]);

    // Handle subscribe
    const handleSubscribe = async (e) => {
        e.preventDefault();

        if (!selectedPlan) {
            Swal.fire({ icon: "warning", title: "Pilih paket membership!" });
            return;
        }

        if (!paymentMethod) {
            Swal.fire({ icon: "warning", title: "Pilih metode pembayaran!" });
            return;
        }

        const selectedPlanData = plans.find(p => {
            return p.key === selectedPlan || 
                   p.id === selectedPlan || 
                   p.type === selectedPlan ||
                   String(p.id) === String(selectedPlan);
        });

        if (!selectedPlanData) {
            Swal.fire({ 
                icon: "error", 
                title: "Paket tidak ditemukan!",
                text: "Silakan pilih ulang paket membership."
            });
            return;
        }

        const isPaidPlan = selectedPlanData.price > 0;

        if (isPaidPlan && !paymentProof) {
            Swal.fire({ 
                icon: "warning", 
                title: "Upload bukti pembayaran!",
                text: "Silakan upload bukti transfer untuk paket berbayar."
            });
            return;
        }

        setSubmitting(true);

        try {
            const formData = new FormData();
            const membershipType = selectedPlanData.key || selectedPlanData.type || String(selectedPlanData.id);
            formData.append("membership_type", membershipType);
            formData.append("payment_method", paymentMethod);
            
            if (paymentProof) {
                if (paymentProof instanceof File) {
                    formData.append("payment_proof", paymentProof);
                } else if (typeof paymentProof === 'string') {
                    try {
                        const response = await fetch(paymentProof);
                        const blob = await response.blob();
                        const file = new File([blob], "payment-proof.jpg", { type: blob.type || "image/jpeg" });
                        formData.append("payment_proof", file);
                    } catch (err) {
                        formData.append("payment_proof", paymentProof);
                    }
                } else {
                    console.warn("Unexpected paymentProof type:", typeof paymentProof);
                }
            }

            const response = await membershipService.subscribe(formData);
            
            Swal.fire({
                icon: "success",
                title: "Berhasil!",
                text: response.data?.message || "Permintaan membership berhasil dikirim. Tunggu konfirmasi admin.",
                confirmButtonText: "OK",
            }).then(() => {
                window.location.reload();
            });
        } catch (err) {
            const errorData = err.response?.data;
            let errorMessage = "Terjadi kesalahan";
            
            if (errorData?.message) {
                errorMessage = errorData.message;
            }
            
            if (errorData?.errors) {
                const errors = errorData.errors;
                const errorDetails = Object.keys(errors).map(key => {
                    return `${key}: ${errors[key].join(", ")}`;
                }).join("\n");
                errorMessage = errorDetails || errorMessage;
            }
            
            Swal.fire({
                icon: "error",
                title: "Gagal!",
                text: errorMessage,
            });
        } finally {
            setSubmitting(false);
        }
    };

    // Handle cancel membership
    const handleCancel = async () => {
        const confirm = await Swal.fire({
            title: "Batalkan Membership?",
            text: "Kamu yakin ingin membatalkan membership?",
            icon: "question",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Ya, Batalkan!",
            cancelButtonText: "Batal",
        });

        if (!confirm.isConfirmed) return;

        try {
            await membershipService.cancel();
            Swal.fire({
                icon: "success",
                title: "Membership Dibatalkan!",
                text: "Membership kamu sudah dibatalkan.",
                timer: 2000,
                showConfirmButton: false,
            }).then(() => {
                window.location.reload();
            });
        } catch (err) {
            Swal.fire({
                icon: "error",
                title: "Gagal!",
                text: err.response?.data?.message || "Terjadi kesalahan",
            });
        }
    };

    // Handle file change
    const handleFileChange = (file) => {
        if (file && file instanceof File) {
            setPaymentProof(file);
        } else if (file && typeof file === 'string') {
            setPaymentProof(file);
        } else {
            setPaymentProof(null);
        }
    };

    if (loading) {
        return (
            <Container className="flex flex-col w-full">
                <div className="relative bg-linear-to-br from-primary-light via-primary-light-active to-primary-light min-h-screen">
                    <BatikOverlay />
                    <div className="flex justify-center items-center min-h-screen">
                        <div className="text-center">
                            <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-primary mx-auto"></div>
                            <p className="mt-4 text-lg">Memuat data membership...</p>
                        </div>
                    </div>
                </div>
            </Container>
        );
    }

    const isMemberActive = status?.is_membership_active || false;
    const membershipType = status?.membership_type || "none";
    const currentWalletBalance = walletData?.wallet_balance ?? status?.wallet_balance ?? 0;
    const eventHistory = walletData?.event_history || [];

    return (
        <Container className="flex flex-col w-full">
            <div className="relative bg-linear-to-br from-primary-light via-primary-light-active to-primary-light min-h-screen">
                <BatikOverlay />
                <div className="px-4 md:px-0 max-w-306 mx-auto py-8">
                    
                    {/* Header */}
                    <RevealSection direction="up">
                        <div className="flex flex-col items-center justify-center mt-16 mb-8">
                            <h1 className="text-4xl font-bold font-young text-primary-darker">
                                Membership
                            </h1>
                            <p className="text-neutral-dark mt-2 text-center">
                                Kelola membership & saldo e-wallet kamu di SH3 Running Club
                            </p>
                        </div>
                    </RevealSection>

                    {/* Status Membership & Saldo E-Wallet */}
                    <RevealSection direction="up">
                        <div className="max-w-3xl mx-auto bg-primary-light border-2 border-neutral-normal rounded-xl p-6 md:p-8 shadow-lg mb-6">
                            <h2 className="text-2xl font-bold font-young mb-4">Status Membership</h2>
                            
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <span className="font-semibold text-neutral-dark">Status: </span>
                                    <span className={`font-bold ${isMemberActive ? "text-emerald-700" : "text-rose-600"}`}>
                                        {isMemberActive ? "Aktif" : "Tidak Aktif"}
                                    </span>
                                </div>
                                <div>
                                    <span className="font-semibold text-neutral-dark">Tipe: </span>
                                    <span className="font-bold text-primary-darker">
                                        {membershipType === "tahunan" ? "1 Tahun (Diskon 10%)" :
                                         membershipType === "setengah_tahun" ? "6 Bulan (Diskon 5%)" :
                                         membershipType !== "none" ? membershipType : "Non Member"}
                                    </span>
                                </div>
                                {isMemberActive && (
                                    <>
                                        <div>
                                            <span className="font-semibold text-neutral-dark">Mulai: </span>
                                            <span className="text-slate-700">{status?.membership_start_date ? dateConverted(status.membership_start_date) : "-"}</span>
                                        </div>
                                        <div>
                                            <span className="font-semibold text-neutral-dark">Berakhir: </span>
                                            <span className="text-rose-600 font-bold">
                                                {status?.membership_end_date ? dateConverted(status.membership_end_date) : "-"}
                                            </span>
                                        </div>
                                    </>
                                )}

                                {/* Saldo E-Wallet Card */}
                                {isMemberActive && (
                                    <div className="md:col-span-2 mt-2 pt-4 border-t border-neutral-normal/30 flex flex-col sm:flex-row sm:items-center justify-between bg-amber-50/80 p-4 rounded-xl border border-amber-200 gap-3">
                                        <div>
                                            <span className="text-xs font-bold uppercase tracking-wider text-amber-800">
                                                Saldo E-Wallet Membership
                                            </span>
                                            <p className="text-2xl font-extrabold text-amber-900 mt-0.5">
                                                Rp {formatRupiah(currentWalletBalance)}
                                            </p>
                                            <p className="text-xs text-amber-800/80 mt-1">
                                                Otomatis dipotong saat mendaftar event mingguan dengan diskon membership. Saldo Anda tidak hangus saat tutup buku 31 Desember setiap tahunnya selama masa membership masih aktif.
                                            </p>
                                        </div>
                                    </div>
                                )}
                            </div>

                            {isMemberActive && (
                                <button
                                    onClick={handleCancel}
                                    className="mt-5 px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs rounded-lg transition-colors"
                                >
                                    Batalkan Membership
                                </button>
                            )}
                        </div>
                    </RevealSection>

                    {/* Riwayat Event & Pemotongan Saldo Member */}
                    {eventHistory.length > 0 && (
                        <RevealSection direction="up">
                            <div className="max-w-3xl mx-auto bg-primary-light border-2 border-neutral-normal rounded-xl p-6 md:p-8 shadow-lg mb-6">
                                <h2 className="text-2xl font-bold font-young mb-1">Riwayat Event & Pemotongan Saldo</h2>
                                <p className="text-xs text-neutral-dark mb-4">
                                    Catatan event mingguan yang kamu ikuti dengan pemotongan saldo membership
                                </p>

                                <div className="overflow-x-auto">
                                    <table className="w-full border-collapse text-left">
                                        <thead>
                                            <tr className="bg-primary-light-active text-xs">
                                                <th className="px-4 py-2.5 font-bold">Nama Event</th>
                                                <th className="px-4 py-2.5 font-bold">Tanggal</th>
                                                <th className="px-4 py-2.5 font-bold text-right">Biaya Normal</th>
                                                <th className="px-4 py-2.5 font-bold text-right">Potong Saldo</th>
                                                <th className="px-4 py-2.5 font-bold text-right">Bayar Tunai</th>
                                                <th className="px-4 py-2.5 font-bold text-center">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-neutral-light text-xs">
                                            {eventHistory.map((ev) => (
                                                <tr key={ev.id} className="hover:bg-primary-light/60">
                                                    <td className="px-4 py-2.5 font-semibold text-primary-darker">{ev.event_title}</td>
                                                    <td className="px-4 py-2.5 text-neutral-dark">{ev.event_date ? dateConverted(ev.event_date) : "-"}</td>
                                                    <td className="px-4 py-2.5 text-right font-medium">Rp {formatRupiah(ev.base_price)}</td>
                                                    <td className="px-4 py-2.5 text-right font-bold text-emerald-700">
                                                        {ev.wallet_deducted > 0 ? `-Rp ${formatRupiah(ev.wallet_deducted)}` : "-"}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right text-neutral-dark">
                                                        {ev.cash_paid > 0 ? `Rp ${formatRupiah(ev.cash_paid)}` : "Lunas (Saldo)"}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-center">
                                                        <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-green-100 text-green-700">
                                                            {ev.payment_status}
                                                        </span>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                        <tfoot>
                                            <tr className="bg-amber-50/90 border-t-2 border-amber-300">
                                                <td colSpan={3} className="px-4 py-3 text-sm font-bold text-amber-950">
                                                    Sisa Saldo Membership:
                                                </td>
                                                <td colSpan={3} className="px-4 py-3 text-right text-base font-extrabold text-amber-900">
                                                    Rp {formatRupiah(currentWalletBalance)}
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </RevealSection>
                    )}

                    {/* Daftar Paket Membership */}
                    <RevealSection direction="up">
                        <div className="max-w-3xl mx-auto bg-primary-light border-2 border-neutral-normal rounded-xl p-6 md:p-8 shadow-lg mb-6">
                            <h2 className="text-2xl font-bold font-young mb-2">Beli / Perpanjang Membership</h2>
                            <p className="text-xs text-neutral-dark mb-4">
                                Nikmati diskon pendaftaran event mingguan (10% untuk 1 Tahun / 5% untuk 6 Bulan) dan saldo e-wallet otomatis senilai harga paket.
                            </p>
                            
                            {!plans || plans.length === 0 ? (
                                <p className="text-neutral-dark">Belum ada paket membership tersedia.</p>
                            ) : (
                                <form onSubmit={handleSubscribe} className="flex flex-col gap-4">
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        {plans.map((plan, index) => {
                                            const planKey = plan.key || plan.type || String(plan.id || index);
                                            const isSelected = selectedPlan === planKey || selectedPlan === plan.id;
                                            
                                            return (
                                                <label
                                                    key={planKey}
                                                    className={`border-2 rounded-xl p-4 cursor-pointer transition-all ${
                                                        isSelected
                                                            ? "border-secondary-bg bg-secondary-bg/10 ring-2 ring-secondary-bg"
                                                            : "border-neutral-normal hover:border-secondary-bg/50 hover:bg-primary-light/50"
                                                    }`}
                                                    onClick={() => {
                                                        setSelectedPlan(planKey);
                                                    }}
                                                >
                                                    <div className="flex items-start gap-3">
                                                        <input
                                                            type="radio"
                                                            name="membership_plan"
                                                            value={planKey}
                                                            checked={isSelected}
                                                            onChange={() => {}}
                                                            className="mt-1 w-4 h-4 accent-secondary-bg cursor-pointer"
                                                        />
                                                        <div className="flex-1">
                                                            <div className="flex items-center justify-between">
                                                                <h3 className="font-bold text-base text-primary-darker">{plan.name || "Paket"}</h3>
                                                                {plan.discount_percentage > 0 && (
                                                                    <span className="px-2 py-0.5 bg-emerald-100 text-emerald-800 text-[10px] font-bold rounded-full">
                                                                        Diskon {plan.discount_percentage}%
                                                                    </span>
                                                                )}
                                                            </div>
                                                            <p className="text-xs text-neutral-dark mt-1">{plan.description || "-"}</p>
                                                            <p className="text-xl font-extrabold text-secondary-bg mt-2">
                                                                Rp {formatRupiah(plan.price || 0)}
                                                            </p>
                                                            <p className="text-[11px] text-neutral-dark/80 mt-0.5">
                                                                Masa Aktif: {plan.duration || 0} {plan.duration_unit || "bulan"} &bull; E-Wallet: Rp {formatRupiah(plan.price || 0)}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </label>
                                            );
                                        })}
                                    </div>

                                    {selectedPlan && (
                                        <div className="bg-emerald-50 border border-emerald-200 rounded-lg p-3 text-emerald-800 text-xs">
                                            Paket terpilih: <span className="font-bold">
                                                {plans.find(p => (p.key || p.type || String(p.id)) === selectedPlan)?.name || selectedPlan}
                                            </span>
                                        </div>
                                    )}

                                    <SelectInput
                                        id="payment_method"
                                        name="payment_method"
                                        label="Metode Pembayaran"
                                        placehold="Pilih metode pembayaran..."
                                        options={[
                                            { value: "transfer", label: "Transfer Bank Mandiri" },
                                            { value: "qris", label: "QRIS SH3" },
                                            { value: "cash", label: "Tunai" },
                                        ]}
                                        value={paymentMethod}
                                        onChange={(e) => setPaymentMethod(e.target.value)}
                                        required
                                    />

                                    <ImageUpload
                                        id="payment_proof"
                                        label="Upload Bukti Pembayaran (Maks 5MB)"
                                        onChange={handleFileChange}
                                    />

                                    <button
                                        type="submit"
                                        disabled={submitting || !selectedPlan}
                                        className={`py-3 rounded-xl font-bold text-white transition ${
                                            submitting || !selectedPlan
                                                ? "bg-neutral-normal cursor-not-allowed"
                                                : "bg-secondary-bg hover:bg-secondary-bg-hover cursor-pointer"
                                        }`}
                                    >
                                        {submitting ? "Memproses..." : "Konfirmasi Pembelian Membership"}
                                    </button>
                                </form>
                            )}
                        </div>
                    </RevealSection>

                    {/* Riwayat Langganan Membership */}
                    <RevealSection direction="up">
                        <div className="max-w-3xl mx-auto bg-primary-light border-2 border-neutral-normal rounded-xl p-6 md:p-8 shadow-lg">
                            <h2 className="text-2xl font-bold font-young mb-4">Riwayat Langganan Membership</h2>
                            
                            {history.length === 0 ? (
                                <p className="text-neutral-dark text-sm">Belum ada riwayat pembelian membership.</p>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="w-full border-collapse text-left">
                                        <thead>
                                            <tr className="bg-primary-light-active text-xs">
                                                <th className="px-4 py-2 font-bold">Tipe</th>
                                                <th className="px-4 py-2 font-bold">Status</th>
                                                <th className="px-4 py-2 font-bold">Mulai</th>
                                                <th className="px-4 py-2 font-bold">Berakhir</th>
                                                <th className="px-4 py-2 font-bold text-right">Harga</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-neutral-light text-xs">
                                            {history.map((item) => (
                                                <tr key={item.id} className="hover:bg-primary-light/50">
                                                    <td className="px-4 py-2.5 font-semibold text-primary-darker">
                                                        {item.membership_type === 'tahunan' ? 'Tahunan' :
                                                         item.membership_type === 'setengah_tahun' ? '6 Bulan' : item.membership_type}
                                                    </td>
                                                    <td className="px-4 py-2.5">
                                                        <span className={`px-2 py-0.5 rounded-full text-[10px] font-bold ${
                                                            item.status === "active" ? "bg-emerald-100 text-emerald-800" :
                                                            item.status === "pending" ? "bg-amber-100 text-amber-800" :
                                                            item.status === "expired" ? "bg-slate-100 text-slate-700" :
                                                            "bg-rose-100 text-rose-800"
                                                        }`}>
                                                            {item.status}
                                                        </span>
                                                    </td>
                                                    <td className="px-4 py-2.5 text-neutral-dark">{dateConverted(item.start_date)}</td>
                                                    <td className="px-4 py-2.5 text-neutral-dark">{dateConverted(item.end_date)}</td>
                                                    <td className="px-4 py-2.5 text-right font-bold text-primary-darker">Rp {formatRupiah(item.price || 0)}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    </RevealSection>

                </div>
            </div>
        </Container>
    );
}
