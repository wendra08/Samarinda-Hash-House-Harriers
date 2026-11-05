"use client";

import Image from "next/image";
import Link from "next/link";
import Container from "@/src/components/Container";
import SelectInput from "@/src/components/SelectInput";
import InputType from "@/src/components/Inputs";
import ImageUpload from "@/src/components/ImageUpload";
import InvoiceEvent from "@/src/components/InvoiceEvent";
import BatikOverlay from "@/src/components/BatikOverlay";
import { RevealSection } from "@/src/components/RevealSection";
import {
  ArrowLeftIcon,
  CalendarDaysIcon,
  ClockIcon,
  MapPinIcon,
  CheckCircleIcon,
  SparklesIcon,
  QrCodeIcon,
  ArrowDownTrayIcon,
  ClipboardDocumentIcon,
  ClipboardDocumentCheckIcon,
  UserCircleIcon,
  CreditCardIcon,
} from "@heroicons/react/24/outline";
import { useState, useEffect } from "react";
import { useAuth } from "@/src/contexts/AuthContext";
import { eventService } from "@/src/services/eventService";
import { formatRunSchedule, formatRupiah } from "@/src/lib/utils";
import { useRouter } from "next/navigation";
import Swal from "sweetalert2";
import QRCode from "qrcode";

const paymentOptions = [
  {
    value: "Transfer Bank Mandiri",
    label: "Bank Transfer Mandiri",
    NoRek: "1480087846666",
    nama: "An. Perkumpulan Samarinda Hidup Hutan Hijau",
    image: "/assets/icon/mandiri.png",
  },
];

export default function RegisterEvent() {
  const { user, isLoggedIn, loading: authLoading } = useAuth();
  const [event, setEvent] = useState(null);
  const [payOptions, setPayOptions] = useState("Transfer Bank Mandiri");
  const [paymentFile, setPaymentFile] = useState(null);
  const [submitLoading, setSubmitLoading] = useState(false);
  const [orderResult, setOrderResult] = useState(null);
  const [showQR, setShowQR] = useState(false);
  const [qrCode, setQrCode] = useState(null);
  const [attendanceCode, setAttendanceCode] = useState(null);
  const [orderStatus, setOrderStatus] = useState(null);
  const [copiedRek, setCopiedRek] = useState(false);
  const [checkout, setCheckout] = useState(null);

  const selectedBank = paymentOptions.find((p) => p.value === payOptions);
  const router = useRouter();

  // Cek apakah user adalah member aktif & perhitungan checkout
  const isMember = (user?.membership_type && user.membership_type !== "none") || checkout?.is_member;
  const isFreeForMembers = event?.is_free_for_members === true;
  const isEventFree =
    event?.price === 0 || event?.price === "0" || event?.price === null;

  const basePrice = checkout ? checkout.base_price : (Number(event?.price) || 0);
  const discountAmount = checkout ? checkout.discount_amount : 0;
  const discountPct = checkout ? checkout.discount_percentage : 0;
  const walletDeducted = checkout ? checkout.wallet_deducted : 0;
  const cashDue = checkout ? checkout.cash_due : (isEventFree || (isMember && isFreeForMembers) ? 0 : basePrice);
  const isFullyPaidByWallet = checkout ? checkout.is_fully_paid_by_wallet : (cashDue === 0);
  const availableWallet = checkout ? checkout.available_wallet : 0;

  // Fungsi generate QR dari string
  const generateQR = async (qrString) => {
    if (!qrString) return null;
    try {
      return await QRCode.toDataURL(qrString, {
        width: 300,
        margin: 2,
        color: {
          dark: "#000000",
          light: "#ffffff",
        },
      });
    } catch (err) {
      return null;
    }
  };

  // Fungsi set QR dari berbagai sumber
  const setQRFromData = async (data) => {
    const qrImage = data?.qr_code_image || null;
    const qrString = data?.qr_code || data?.ticket_code || null;

    if (qrImage) {
      setQrCode(qrImage);
      setAttendanceCode(qrString);
      return true;
    } else if (qrString) {
      const generatedQR = await generateQR(qrString);
      if (generatedQR) {
        setQrCode(generatedQR);
        setAttendanceCode(qrString);
        return true;
      } else {
        setAttendanceCode(qrString);
        return true;
      }
    }
    return false;
  };

  // ========== AMBIL DATA EVENT + CEK STATUS ORDER ==========
  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const eventId = params.get("id") || 1;
    eventService
      .getById(eventId)
      .then((res) => {
        setEvent(res.data.data);
        const token = localStorage.getItem("token");
        if (token) {
          eventService
            .getCheckoutPreview(eventId)
            .then((cRes) => setCheckout(cRes.data.data))
            .catch(() => {});

          eventService
            .getMyEvents()
            .then(async (res) => {
              const joined = res.data.data.find(
                (e) => e.id === Number(eventId)
              );
              if (joined?.order) {
                setOrderStatus(joined.order.status);
                if (
                  joined.order.status === "paid" ||
                  joined.order.status === "confirmed" ||
                  joined.order.status === "free"
                ) {
                  const attendance = joined.order.attendance || joined.order;
                  await setQRFromData(attendance);
                  setShowQR(true);
                }
              }
            })
            .catch(() => {});
        }
      })
      .catch((err) => console.error(err));
  }, []);

  // ========== POLLING CEK STATUS ORDER ==========
  useEffect(() => {
    let intervalId = null;
    let timeoutId = null;

    if (orderStatus === "pending" && event) {
      timeoutId = setTimeout(() => {
        if (intervalId) clearInterval(intervalId);
        Swal.fire({
          icon: "info",
          title: "Pembayaran Masih Diproses",
          text: "Jika sudah lebih dari 5 menit, silakan hubungi admin.",
          confirmButtonText: "OK",
        });
      }, 300000);

      intervalId = setInterval(async () => {
        try {
          const res = await eventService.getMyEvents();
          const joined = res.data.data.find((e) => e.id === event.id);
          if (joined?.order) {
            const newStatus = joined.order.status;
            if (newStatus !== orderStatus) {
              setOrderStatus(newStatus);
              if (
                newStatus === "paid" ||
                newStatus === "confirmed" ||
                newStatus === "free"
              ) {
                const attendance = joined.order.attendance || joined.order;
                await setQRFromData(attendance);
                setShowQR(true);

                Swal.fire({
                  icon: "success",
                  title: "Pembayaran Dikonfirmasi!",
                  text: "QR Code tiket kamu sudah aktif.",
                });

                if (intervalId) clearInterval(intervalId);
                if (timeoutId) clearTimeout(timeoutId);
              }
            }
          }
        } catch (err) {
          // Silent error
        }
      }, 5000);
    }

    return () => {
      if (intervalId) clearInterval(intervalId);
      if (timeoutId) clearTimeout(timeoutId);
    };
  }, [orderStatus, event]);

  // ========== SUBMIT REGISTER ==========
  async function submitPembayaran(e) {
    e.preventDefault();

    if (!isLoggedIn || !user) {
      Swal.fire({
        icon: "warning",
        title: "Belum Login!",
        text: "Silakan login dulu sebelum mendaftar event.",
        confirmButtonText: "Login Sekarang",
      }).then((result) => {
        if (result.isConfirmed) {
          router.push("/members/detail");
        }
      });
      return;
    }

    // KASUS 1: Lunas dengan Saldo E-Wallet / Gratis -> Langsung daftar tanpa upload bukti
    if (isFullyPaidByWallet) {
      setSubmitLoading(true);
      try {
        const response = await eventService.registerEvent(event.id);
        const data = response.data.data;

        const orderId = data.event_participant_id || data.id;
        const invoiceNumber = data.invoice_number || `INV-${orderId}`;
        const qrString = data.qr_code || data.ticket_code;
        const paymentStatus = data.payment_status || "confirmed";

        await setQRFromData(data);
        setShowQR(true);
        setOrderStatus(paymentStatus);
        setOrderResult({
          order_id: orderId,
          invoice_number: invoiceNumber,
          ticket_code: qrString,
        });

        const successText = (walletDeducted > 0)
          ? `Biaya pendaftaran sebesar Rp ${formatRupiah(walletDeducted)} dipotong dari saldo e-wallet membership kamu (Diskon ${discountPct}%). Tiket QR kamu sudah aktif!`
          : "Pendaftaran berhasil! Tiket dan QR Code kamu sudah aktif.";

        Swal.fire({
          icon: "success",
          title: "Pendaftaran Berhasil!",
          text: successText,
          timer: 3500,
          showConfirmButton: false,
        });
        return;
      } catch (err) {
        if (
          err.response?.status === 422 ||
          err.response?.data?.message?.includes("already registered")
        ) {
          try {
            const myEventsRes = await eventService.getMyEvents();
            const joined = myEventsRes.data.data.find((e) => e.id === event.id);
            if (joined?.order) {
              const attendance = joined.order.attendance || joined.order;
              await setQRFromData(attendance);
              setShowQR(true);
              setOrderStatus(joined.order.status);
              Swal.fire({
                icon: "info",
                title: "Sudah Terdaftar!",
                text: "Kamu sudah pernah mendaftar event ini. QR Code kamu tetap aktif.",
                confirmButtonText: "Lihat QR Code",
              });
              return;
            }
          } catch (e) {}
        }

        Swal.fire({
          icon: "error",
          title: "Gagal!",
          text: err.response?.data?.message || "Terjadi kesalahan, coba lagi.",
        });
        return;
      } finally {
        setSubmitLoading(false);
      }
    }

    // KASUS 2: Ada sisa pembayaran yang harus ditransfer (Non-Member atau E-Wallet Sebagian)
    if (!paymentFile) {
      Swal.fire({
        icon: "warning",
        title: "Upload bukti bayar dulu!",
        text: `Silakan upload bukti transfer sebesar Rp ${formatRupiah(cashDue)} untuk melanjutkan pendaftaran.`,
      });
      return;
    }

    setSubmitLoading(true);
    try {
      const formData = new FormData();
      formData.append("payment_method", "transfer");
      if (paymentFile) {
        formData.append("payment_proof", paymentFile);
      }

      const response = await eventService.registerEvent(event.id, formData);
      const data = response.data.data;

      const orderId = data.event_participant_id || data.id;
      const invoiceNumber = data.invoice_number || `INV-${orderId}`;
      const qrString = data.qr_code || data.ticket_code;
      const paymentStatus = data.payment_status || "pending";

      if (paymentStatus === "confirmed" || paymentStatus === "free") {
        await setQRFromData(data);
        setShowQR(true);
        setOrderStatus(paymentStatus);
        setOrderResult({
          order_id: orderId,
          invoice_number: invoiceNumber,
          ticket_code: qrString,
        });

        Swal.fire({
          icon: "success",
          title: "Pendaftaran Berhasil!",
          text: "Tiket dan QR Code kamu sudah aktif.",
        });
        return;
      }

      if (paymentStatus === "pending") {
        setOrderStatus("pending");
        setOrderResult({
          order_id: orderId,
          invoice_number: invoiceNumber,
          ticket_code: qrString,
        });

        Swal.fire({
          icon: "info",
          title: "Bukti Pembayaran Terkirim!",
          text: "Pendaftaranmu sedang menunggu verifikasi dari admin.",
          confirmButtonText: "OK",
        });
        return;
      }
    } catch (err) {
      // SUDAH TERDAFTAR
      if (
        err.response?.status === 422 ||
        err.response?.data?.message?.includes("already registered")
      ) {
        try {
          const myEventsRes = await eventService.getMyEvents();
          const joined = myEventsRes.data.data.find((e) => e.id === event.id);
          if (joined?.order) {
            const attendance = joined.order.attendance || joined.order;
            await setQRFromData(attendance);
            setShowQR(true);
            setOrderStatus(joined.order.status);
            Swal.fire({
              icon: "info",
              title: "Sudah Terdaftar!",
              text: "Kamu sudah pernah mendaftar event ini. QR Code kamu tetap aktif.",
              confirmButtonText: "Lihat QR Code",
            });
            return;
          }
        } catch (e) {}

        Swal.fire({
          icon: "info",
          title: "Sudah Terdaftar!",
          text: "Kamu sudah pernah mendaftar event ini. Cek di My Events.",
          confirmButtonText: "Lihat My Events",
        }).then(() => {
          router.push("/members/detail");
        });
        return;
      }

      Swal.fire({
        icon: "error",
        title: "Gagal!",
        text: err.response?.data?.message || "Terjadi kesalahan, coba lagi.",
      });
    } finally {
      setSubmitLoading(false);
    }
  }

  function handleDownloadQR() {
    if (!qrCode) return;

    const link = document.createElement("a");
    link.href = qrCode;
    link.download = `tiket-${attendanceCode || "qr"}.png`;
    link.click();
  }

  function handleCopyRekening(noRek) {
    if (!noRek || typeof navigator === "undefined" || !navigator.clipboard)
      return;
    navigator.clipboard.writeText(noRek).then(() => {
      setCopiedRek(true);
      setTimeout(() => setCopiedRek(false), 2000);
    });
  }

  if (!event) {
    return (
      <Container className="flex flex-col w-full">
        <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pt-28 pb-16 px-4">
          <div className="max-w-306 mx-auto space-y-6 animate-pulse">
            <div className="h-8 w-44 bg-tertiary-light-hover rounded-full" />
            <div className="h-36 bg-[#fffdf8] rounded-2xl" />
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-8">
              <div className="lg:col-span-7 h-96 bg-[#fffdf8] rounded-2xl" />
              <div className="lg:col-span-5 h-72 bg-[#fffdf8] rounded-2xl" />
            </div>
          </div>
        </div>
      </Container>
    );
  }

  const isPaid =
    orderStatus === "paid" ||
    orderStatus === "confirmed" ||
    orderStatus === "free";
  const isPending = orderStatus === "pending";
  const showMemberInfo = isMember && isFreeForMembers && !isPaid && !isPending;
  const schedule = formatRunSchedule(event.start_date, event.end_date);
  const numericPrice = Number(event.price) || 0;
  const finalFree = (isMember && isFreeForMembers) || isEventFree;
  const hasLimitedQuota =
    typeof event.remaining_quota === "number" &&
    event.remaining_quota >= 0 &&
    event.quota > 0;

  return (
    <Container className="flex flex-col w-full">
      <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pt-24 pb-20">
        <BatikOverlay />

        <div className="max-w-306 mx-auto px-4 md:px-6 relative z-1">
          {/* Top Navigation */}
          <div className="flex flex-wrap items-center justify-between gap-3 mb-6">
            <Link
              href={`/events/upcoming?id=${event.id}`}
              className="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#fffdf8] border border-primary-normal/30 text-sm font-semibold text-primary-darker hover:bg-primary-normal hover:text-white hover:border-primary-normal transition-colors shadow-xs"
            >
              <ArrowLeftIcon className="w-4 h-4" />
              <span>Kembali ke Detail Run</span>
            </Link>

            <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-primary-darker text-primary-light">
              Registrasi Peserta
            </span>
          </div>

          {/* Compact Event Header Summary Card */}
          <RevealSection direction="up">
            <div className="rounded-2xl bg-[#fffdf8] border border-primary-normal/30 p-4 sm:p-6 shadow-sm mb-8 flex flex-col sm:flex-row items-start sm:items-center gap-5">
              <div className="relative w-full sm:w-44 aspect-16/10 rounded-xl overflow-hidden bg-tertiary-light shrink-0 border border-primary-normal/20">
                <Image
                  src={
                    event.banner_url ||
                    event.image_url ||
                    "/assets/images/placeholder.png"
                  }
                  alt={event.title}
                  width={320}
                  height={200}
                  unoptimized={true}
                  className="w-full h-full object-cover"
                />
              </div>

              <div className="flex-1 min-w-0">
                <div className="flex flex-wrap items-center gap-2 mb-1.5">
                  <span className="text-xs font-bold uppercase tracking-wider text-secondary-dark bg-emerald-100/80 px-2.5 py-0.5 rounded-full">
                    {event.category?.name || "Weekly Run"}
                  </span>
                  {hasLimitedQuota && (
                    <span className="text-xs font-semibold text-amber-900 bg-amber-100 px-2.5 py-0.5 rounded-full lining-nums">
                      Sisa {event.remaining_quota} slot
                    </span>
                  )}
                </div>

                <h1 className="text-2xl sm:text-3xl font-bold font-display text-primary-darker leading-snug text-balance">
                  {event.title}
                </h1>

                <div className="flex flex-wrap items-center gap-x-5 gap-y-1.5 mt-3 text-xs sm:text-sm text-neutral-dark/80">
                  <span className="inline-flex items-center gap-1.5">
                    <CalendarDaysIcon className="w-4 h-4 text-primary-normal shrink-0" />
                    {schedule.fullDate}
                  </span>
                  <span className="inline-flex items-center gap-1.5 lining-nums">
                    <ClockIcon className="w-4 h-4 text-secondary-bg shrink-0" />
                    {schedule.timeRange}
                  </span>
                  <span className="inline-flex items-center gap-1.5">
                    <MapPinIcon className="w-4 h-4 text-primary-dark shrink-0" />
                    {event.location}
                  </span>
                </div>
              </div>
            </div>
          </RevealSection>

          {/* Checkout Form & Summary Grid */}
          <form
            onSubmit={submitPembayaran}
            className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
          >
            {/* LEFT COLUMN: Participant Info + Payment Instructions / Status */}
            <div className="lg:col-span-7 flex flex-col gap-6">
              {/* 1. Informasi Peserta */}
              <section className="rounded-2xl bg-[#fffdf8] border border-primary-normal/25 p-6 md:p-7 shadow-xs">
                <div className="flex items-center gap-2.5 pb-4 mb-5 border-b border-tertiary-light-active/70">
                  <UserCircleIcon className="w-6 h-6 text-primary-normal" />
                  <h2 className="text-xl font-bold font-display text-primary-darker">
                    Informasi Peserta
                  </h2>
                </div>

                {authLoading ? (
                  <div className="py-8 text-center text-sm text-neutral-dark/70">
                    Memuat data akun...
                  </div>
                ) : isLoggedIn && user ? (
                  <div className="flex flex-col gap-4">
                    <div className="flex flex-wrap items-center justify-between gap-2 bg-emerald-50/90 border border-emerald-200 rounded-xl px-4 py-3">
                      <p className="text-sm text-emerald-900">
                        Terhubung sebagai{" "}
                        <span className="font-bold">{user.name}</span>
                      </p>
                      <span
                        className={`text-xs font-bold px-2.5 py-1 rounded-full ${
                          isMember
                            ? "bg-emerald-600 text-white"
                            : "bg-white text-neutral-dark border border-neutral-normal/40"
                        }`}
                      >
                        {isMember ? "Member Aktif SH3" : "Non-Member"}
                      </span>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                      <InputType
                        label="Nama Lengkap"
                        id="name"
                        required
                        type="text"
                        name="fullname"
                        placeholder="Nama Peserta"
                        className="flex flex-col gap-1.5 sm:col-span-2 [&_span]:text-sm [&_span]:font-semibold [&_input]:bg-tertiary-light/40 [&_input]:text-sm"
                        value={user.name || ""}
                        readOnly
                      />
                      <InputType
                        label="Email"
                        id="email"
                        required
                        type="email"
                        name="email"
                        placeholder="you@example.com"
                        className="flex flex-col gap-1.5 [&_span]:text-sm [&_span]:font-semibold [&_input]:bg-tertiary-light/40 [&_input]:text-sm"
                        value={user.email || ""}
                        readOnly
                      />
                      <InputType
                        label="Nomor Telepon / WhatsApp"
                        type="text"
                        id="telpnumber"
                        required
                        name="telpnumber"
                        placeholder="08123456789"
                        className="flex flex-col gap-1.5 [&_span]:text-sm [&_span]:font-semibold [&_input]:bg-tertiary-light/40 [&_input]:text-sm"
                        value={user.phone || "-"}
                        readOnly
                      />
                    </div>
                  </div>
                ) : (
                  <div className="flex flex-col items-center justify-center text-center py-8 px-4 rounded-xl bg-tertiary-light/50 border border-dashed border-primary-normal/40 gap-3">
                    <p className="text-sm font-medium text-primary-darker max-w-sm text-pretty">
                      Silakan login ke akun SH3 terlebih dahulu untuk mendaftar
                      pada sesi lari mingguan ini.
                    </p>
                    <Link
                      href="/members/detail"
                      className="bg-secondary-bg hover:bg-secondary-bg-hover text-white text-sm font-semibold py-2.5 px-6 rounded-xl transition-colors"
                    >
                      Login Sekarang
                    </Link>
                  </div>
                )}
              </section>

              {/* INFO POTONGAN E-WALLET / MEMBER GRATIS */}
              {isMember && walletDeducted > 0 && isFullyPaidByWallet && (
                <section className="rounded-2xl bg-emerald-50 border border-emerald-300 p-6 flex items-start gap-3.5 shadow-2xs">
                  <SparklesIcon className="w-6 h-6 text-emerald-700 shrink-0 mt-0.5" />
                  <div>
                    <h3 className="text-base font-bold font-display text-emerald-900">
                      Benefit Membership: Lunas dari Saldo E-Wallet!
                    </h3>
                    <p className="text-sm text-emerald-800/90 mt-1 text-pretty">
                      Sebagai member aktif SH3, Anda mendapat diskon <strong>{discountPct}%</strong>. Biaya tiket sebesar <strong>Rp {formatRupiah(walletDeducted)}</strong> langsung dipotong dari saldo e-wallet Anda. Sisa saldo e-wallet: <strong>Rp {formatRupiah(Math.max(0, availableWallet - walletDeducted))}</strong>.
                    </p>
                    <p className="text-xs text-emerald-700 font-semibold mt-2">
                      &bull; Anda tidak perlu transfer bank atau upload bukti transfer. Cukup klik tombol di sebelah kanan untuk langsung mendaftar.
                    </p>
                  </div>
                </section>
              )}

              {/* INFO SPLIT PAYMENT E-WALLET */}
              {isMember && walletDeducted > 0 && !isFullyPaidByWallet && cashDue > 0 && (
                <section className="rounded-2xl bg-amber-50 border border-amber-300 p-6 flex items-start gap-3.5 shadow-2xs">
                  <SparklesIcon className="w-6 h-6 text-amber-700 shrink-0 mt-0.5" />
                  <div>
                    <h3 className="text-base font-bold font-display text-amber-900">
                      Pembayaran Sebagian (Split Payment Saldo Member)
                    </h3>
                    <p className="text-sm text-amber-800/90 mt-1 text-pretty">
                      Saldo e-wallet membership Anda sebesar <strong>Rp {formatRupiah(walletDeducted)}</strong> telah dipotong otomatis (setelah diskon member {discountPct}%). Anda hanya perlu membayar sisa tagihan sebesar <strong>Rp {formatRupiah(cashDue)}</strong> melalui transfer di bawah ini.
                    </p>
                  </div>
                </section>
              )}

              {/* PAYMENT PROCESS - HANYA DITAMPILKAN JIKA ADA SISA TAGIHAN (cashDue > 0) */}
              {!isPaid &&
                !isPending &&
                cashDue > 0 && (
                  <section className="rounded-2xl bg-[#fffdf8] border border-primary-normal/25 p-6 md:p-7 shadow-xs flex flex-col gap-6">
                    <div className="flex items-center gap-2.5 pb-4 border-b border-tertiary-light-active/70">
                      <CreditCardIcon className="w-6 h-6 text-primary-normal" />
                      <h2 className="text-xl font-bold font-display text-primary-darker">
                        Metode Pembayaran & Bukti Transfer
                      </h2>
                    </div>

                    <div className="[&_span]:text-sm [&_span]:font-semibold">
                      <SelectInput
                        id="payoptions"
                        name="payOptions"
                        label="Pilih Metode Transfer"
                        options={paymentOptions}
                        value={payOptions}
                        placehold="Pilih Metode Pembayaran..."
                        onChange={(e) => setPayOptions(e.target.value)}
                      />
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch">
                      {/* Rekening Bank Card */}
                      {selectedBank && (
                        <div className="rounded-xl bg-tertiary-light/60 border border-primary-normal/25 p-4 flex flex-col justify-between gap-3">
                          <div>
                            <span className="text-[11px] font-bold uppercase tracking-wider text-primary-dark">
                              Transfer Rekening Resmi
                            </span>
                            <div className="mt-2 bg-white rounded-lg p-2.5 inline-flex items-center justify-center border border-primary-normal/15">
                              <Image
                                src={selectedBank.image}
                                alt={selectedBank.nama}
                                width={110}
                                height={48}
                                className="h-8 w-auto object-contain"
                              />
                            </div>
                            <p className="text-xs text-neutral-dark/75 mt-3">
                              {selectedBank.nama}
                            </p>
                            <p className="text-lg font-mono font-bold text-primary-darker mt-0.5 lining-nums">
                              {selectedBank.NoRek}
                            </p>
                          </div>

                          <button
                            type="button"
                            onClick={() =>
                              handleCopyRekening(selectedBank.NoRek)
                            }
                            className="cursor-pointer inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-[#fffdf8] hover:bg-primary-light border border-primary-normal/30 text-xs font-semibold text-primary-darker transition-colors"
                          >
                            {copiedRek ? (
                              <>
                                <ClipboardDocumentCheckIcon className="w-4 h-4 text-emerald-600" />
                                <span className="text-emerald-700">
                                  Nomor Tersalin!
                                </span>
                              </>
                            ) : (
                              <>
                                <ClipboardDocumentIcon className="w-4 h-4" />
                                <span>Salin Nomor Rekening</span>
                              </>
                            )}
                          </button>
                        </div>
                      )}

                      {/* QRIS Card */}
                      <div className="rounded-xl bg-tertiary-light/60 border border-primary-normal/25 p-4 flex flex-col items-center justify-between text-center">
                        <span className="text-[11px] font-bold uppercase tracking-wider text-primary-dark mb-2">
                          Atau Scan QRIS SH3
                        </span>
                        <Image
                          src="/assets/images/qris.jpeg"
                          alt="QRIS SH3"
                          width={240}
                          height={320}
                          className="w-full max-w-48 rounded-lg border border-primary-normal/20 object-contain bg-white p-1"
                        />
                      </div>
                    </div>

                    {/* Upload Bukti */}
                    <div className="pt-2 border-t border-tertiary-light-active/70 [&_label]:text-sm [&_label]:font-semibold">
                      <ImageUpload
                        id="paymentproof"
                        label="Unggah Bukti Transfer / QRIS (Maks. 5MB)"
                        required
                        onChange={(file) => setPaymentFile(file)}
                      />
                    </div>
                  </section>
                )}

              {/* TAMPILAN QR CODE AKTIF */}
              {isPaid && showQR && (
                <section className="rounded-2xl overflow-hidden bg-[#fffdf8] border-2 border-secondary-bg/40 shadow-md">
                  <div className="bg-secondary-bg text-white px-6 py-4 flex items-center justify-between">
                    <div className="flex items-center gap-2">
                      <QrCodeIcon className="w-6 h-6" />
                      <h3 className="text-lg font-bold font-display">
                        Tiket QR Aktif
                      </h3>
                    </div>
                    <span className="px-2.5 py-0.5 rounded-full text-xs font-bold bg-white/20">
                      TERKONFIRMASI
                    </span>
                  </div>

                  <div className="p-6 flex flex-col sm:flex-row items-center justify-center gap-6">
                    {qrCode ? (
                      <div className="p-3 bg-white rounded-xl border border-neutral-normal/30 shadow-2xs">
                        <img
                          src={qrCode}
                          alt="QR Code Tiket"
                          className="w-44 h-44"
                        />
                      </div>
                    ) : (
                      <div className="bg-tertiary-light p-6 rounded-xl border border-primary-normal/30">
                        <span className="text-lg font-mono font-bold tracking-wider text-primary-darker">
                          {attendanceCode}
                        </span>
                      </div>
                    )}

                    <div className="flex flex-col items-center sm:items-start text-center sm:text-left gap-3">
                      <p className="text-xs text-neutral-dark/75">
                        Tunjukkan QR ini saat check-in di titik kumpul.
                      </p>
                      <div className="text-lg font-mono font-bold px-4 py-2 bg-tertiary-light rounded-xl text-primary-darker border border-primary-normal/25">
                        {attendanceCode}
                      </div>
                      {qrCode && (
                        <button
                          type="button"
                          onClick={handleDownloadQR}
                          className="cursor-pointer inline-flex items-center gap-2 bg-primary-darker hover:bg-primary-dark text-primary-light text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors"
                        >
                          <ArrowDownTrayIcon className="w-4 h-4" />
                          <span>Download QR</span>
                        </button>
                      )}
                    </div>
                  </div>
                </section>
              )}

              {/* MENUNGGU KONFIRMASI */}
              {isPending && (
                <section className="rounded-2xl bg-amber-50 border border-amber-300 p-6 text-center space-y-2">
                  <h3 className="text-xl font-bold font-display text-amber-900">
                    Menunggu Verifikasi Admin
                  </h3>
                  <p className="text-sm text-amber-800/90 max-w-md mx-auto text-pretty">
                    Pembayaranmu sedang diverifikasi oleh admin. Halaman ini
                    memantau status secara otomatis dan akan menampilkan QR Code
                    begitu dikonfirmasi.
                  </p>
                  {orderResult?.invoice_number && (
                    <p className="text-xs text-amber-900/75 pt-1">
                      Nomor Invoice:{" "}
                      <span className="font-mono font-bold">
                        {orderResult.invoice_number}
                      </span>
                    </p>
                  )}
                </section>
              )}
            </div>

            {/* RIGHT COLUMN: Sticky Payment Summary & Submit CTA */}
            <aside className="lg:col-span-5 lg:sticky lg:top-24">
              <div className="rounded-2xl bg-[#fffdf8] border border-primary-normal/35 shadow-md overflow-hidden">
                <div className="bg-primary-darker text-primary-light px-6 py-4">
                  <h2 className="text-lg font-bold font-display">
                    Rincian Pendaftaran
                  </h2>
                  <p className="text-xs text-primary-light/70 mt-0.5">
                    Penyelenggara:{" "}
                    {event.creator?.name || "Samarinda Hash House Harriers"}
                  </p>
                </div>

                <div className="p-6 flex flex-col gap-4">
                  {event.key_points?.length > 0 && (
                    <div className="pb-4 border-b border-tertiary-light-active/70">
                      <p className="text-xs font-bold uppercase tracking-wider text-neutral-dark/60 mb-2">
                        Termasuk dalam Registrasi
                      </p>
                      <ul className="space-y-1.5">
                        {event.key_points.map((point, i) => (
                          <li
                            key={i}
                            className="flex items-start gap-2 text-xs text-neutral-dark/85"
                          >
                            <CheckCircleIcon className="w-4 h-4 text-secondary-bg shrink-0 mt-0.5" />
                            <span>{point}</span>
                          </li>
                        ))}
                      </ul>
                    </div>
                  )}

                  <dl className="space-y-2.5 text-sm">
                    <div className="flex justify-between gap-4">
                      <dt className="text-neutral-dark/70">Nama Run</dt>
                      <dd className="font-semibold text-primary-darker text-right">
                        {event.title}
                      </dd>
                    </div>

                    <div className="flex justify-between gap-4">
                      <dt className="text-neutral-dark/70">Biaya Normal</dt>
                      <dd className="font-semibold text-primary-darker lining-nums">
                        {basePrice === 0
                          ? "GRATIS"
                          : `Rp ${formatRupiah(basePrice)}`}
                      </dd>
                    </div>

                    {discountAmount > 0 && (
                      <div className="flex justify-between gap-4 text-emerald-700">
                        <dt className="font-medium">Diskon Member ({discountPct}%)</dt>
                        <dd className="font-bold lining-nums">
                          -Rp {formatRupiah(discountAmount)}
                        </dd>
                      </div>
                    )}

                    {walletDeducted > 0 && (
                      <div className="flex justify-between gap-4 text-amber-700">
                        <dt className="font-medium">Potong Saldo E-Wallet</dt>
                        <dd className="font-bold lining-nums">
                          -Rp {formatRupiah(walletDeducted)}
                        </dd>
                      </div>
                    )}

                    <div className="pt-3 border-t border-tertiary-light-active flex justify-between items-baseline gap-4">
                      <dt className="text-base font-bold text-primary-darker">
                        Total Bayar
                      </dt>
                      <dd className="text-2xl font-bold font-display text-secondary-dark lining-nums">
                        {cashDue === 0
                          ? (walletDeducted > 0 ? "LUNAS (Saldo Member)" : "GRATIS")
                          : `Rp ${formatRupiah(cashDue)}`}
                      </dd>
                    </div>
                  </dl>

                  {/* Submit Button */}
                  <div className="pt-2 flex flex-col gap-2.5">
                    {!isPaid && !showQR && (
                      <button
                        className={`w-full inline-flex justify-center items-center py-3.5 px-6 rounded-xl font-semibold text-base text-white shadow-sm transition-colors ${
                          submitLoading || !isLoggedIn || isPending
                            ? "bg-neutral-normal cursor-not-allowed"
                            : "cursor-pointer bg-secondary-bg hover:bg-secondary-bg-hover active:bg-secondary-bg-active"
                        }`}
                        type="submit"
                        disabled={submitLoading || !isLoggedIn || isPending}
                      >
                        {submitLoading
                          ? "Memproses..."
                          : isFullyPaidByWallet
                            ? (walletDeducted > 0 ? "Daftar Event (Potong Saldo Membership)" : "Daftar Gratis")
                            : (walletDeducted > 0 ? "Bayar Sisa Tagihan & Konfirmasi" : "Konfirmasi Pembayaran")}
                      </button>
                    )}

                    {!isLoggedIn && (
                      <p className="text-center text-xs text-red-600 font-medium">
                        *Silakan login terlebih dahulu untuk melanjutkan
                        pendaftaran.
                      </p>
                    )}

                    {isPending && (
                      <p className="text-center text-xs text-amber-700 font-medium">
                        *Pembayaran sedang diverifikasi oleh admin, mohon
                        ditunggu.
                      </p>
                    )}

                    {isPaid && showQR && (
                      <Link
                        href="/events"
                        className="w-full inline-flex justify-center items-center py-3 px-5 rounded-xl bg-tertiary-light hover:bg-tertiary-light-hover text-primary-darker text-sm font-semibold border border-primary-normal/25 transition-colors"
                      >
                        Lihat Jadwal Run Lainnya
                      </Link>
                    )}
                  </div>
                </div>
              </div>
            </aside>
          </form>

          {/* INVOICE */}
          {orderResult && (
            <RevealSection direction="up">
              <div className="mt-10">
                <InvoiceEvent
                  name={user?.name || ""}
                  email={user?.email || ""}
                  hash_id={user?.hash_id || ""}
                  invoice_id={orderResult.invoice_number}
                  event_title={event.title}
                  event_price={formatRupiah(finalFree ? 0 : numericPrice)}
                  event_qty="1"
                  status={orderStatus}
                />
              </div>
            </RevealSection>
          )}
        </div>
      </div>
    </Container>
  );
}
