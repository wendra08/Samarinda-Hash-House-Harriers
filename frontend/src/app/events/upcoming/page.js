"use client";

import { useState, useEffect } from "react";
import Container from "@/src/components/Container";
import Link from "next/link";
import {
  ArrowLeftIcon,
  CheckCircleIcon,
  ClockIcon,
  QrCodeIcon,
  ArrowDownTrayIcon,
  UserGroupIcon,
  SparklesIcon,
  ExclamationTriangleIcon,
  ArrowTopRightOnSquareIcon,
} from "@heroicons/react/24/outline";
import { MapPinIcon, CalendarDaysIcon } from "@heroicons/react/24/solid";
import {
  formatRupiah,
  formatRunSchedule,
  parseLocalWITA,
} from "@/src/lib/utils";
import { eventService } from "@/src/services/eventService";
import { galleryService } from "@/src/services/galleryService";
import SponsorSection from "@/src/components/SponsorSection";
import BatikOverlay from "@/src/components/BatikOverlay";
import QRCode from "qrcode";
import Swal from "sweetalert2";
import EventGallery from "@/src/components/EventGallery";
import Pagination from "@/src/components/Pagination";
import { useAuth } from "@/src/contexts/AuthContext";

export default function UpcomingEvents() {
  const { user, isLoggedIn } = useAuth();
  const [event, setEvent] = useState(null);
  const [myOrder, setMyOrder] = useState(null);
  const [qrCode, setQrCode] = useState(null);
  const [showQR, setShowQR] = useState(false);
  const [qrLoading, setQrLoading] = useState(false);
  const [attendanceCode, setAttendanceCode] = useState(null);
  const [albums, setAlbums] = useState([]);

  const [galleryPage, setGalleryPage] = useState(1);
  const itemsPerPage = 6;

  const generateQR = async (qrString) => {
    if (!qrString) return null;
    try {
      return await QRCode.toDataURL(qrString, {
        width: 300,
        margin: 2,
        color: { dark: "#000000", light: "#ffffff" },
      });
    } catch (err) {
      console.error("Gagal generate QR:", err);
      return null;
    }
  };

  const setQRFromData = async (data) => {
    const qrImage =
      data?.attendance?.qr_code_image || data?.qr_code_image || null;
    const qrString =
      data?.attendance?.qr_code || data?.qr_code || data?.ticket_code || null;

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

  const isRegistrationOpen = () => {
    if (!event) return false;
    const now = new Date();
    const regStart = parseLocalWITA(event.registration_start_date);
    const regEnd = parseLocalWITA(event.registration_end_date);
    if (!regStart || !regEnd) return true;
    return now >= regStart && now <= regEnd;
  };

  const isEventCompleted = () => {
    if (!event) return false;
    const now = new Date();
    const endDate = parseLocalWITA(event.end_date);
    return endDate ? now > endDate : false;
  };

  const getRegistrationStatus = () => {
    if (!event) return { text: "Daftar Sekarang", disabled: false };
    const now = new Date();
    const regStart = parseLocalWITA(event.registration_start_date);
    const regEnd = parseLocalWITA(event.registration_end_date);

    if (regStart && now < regStart) {
      return {
        text: `Dibuka ${regStart.toLocaleDateString("id-ID", {
          day: "numeric",
          month: "short",
          year: "numeric",
        })}`,
        disabled: true,
      };
    }
    if (regEnd && now > regEnd) {
      return { text: "Pendaftaran Ditutup", disabled: true };
    }
    if (
      typeof event.remaining_quota === "number" &&
      event.remaining_quota === 0 &&
      event.quota > 0
    ) {
      return { text: "Kuota Penuh", disabled: true };
    }
    return { text: "Daftar Sekarang", disabled: false };
  };

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const id = params.get("id") ?? 1;

    eventService
      .getById(id)
      .then((res) => setEvent(res.data.data))
      .catch(console.error);

    galleryService
      .getAlbums()
      .then((res) => {
        const allAlbums = res.data?.data || [];
        const eventAlbums = allAlbums.filter(
          (album) => album.event_id === Number(id)
        );
        setAlbums(eventAlbums);
      })
      .catch(() => {});

    const token = localStorage.getItem("token");
    if (token) {
      eventService
        .getMyEvents()
        .then(async (res) => {
          const joined = res.data.data.find((e) => e.id === Number(id));
          if (joined) {
            setMyOrder(joined.order);
            if (
              joined.order.status === "paid" ||
              joined.order.status === "confirmed" ||
              joined.order.status === "free"
            ) {
              await setQRFromData(joined.order);
            }
          }
        })
        .catch(() => {});
    }
  }, []);

  async function handleLihatQR() {
    if (qrCode || attendanceCode) {
      setShowQR(!showQR);
      return;
    }
    setQrLoading(true);
    try {
      const res = await eventService.book(event.id);
      const data = res.data.data;
      const success = await setQRFromData(data);
      if (success) setShowQR(true);
    } catch (err) {
      const errorData = err.response?.data?.data;
      if (errorData) {
        const success = await setQRFromData(errorData);
        if (success) setShowQR(true);
      }
    } finally {
      setQrLoading(false);
    }
  }

  function handleDownloadQR() {
    if (!qrCode) return;
    const link = document.createElement("a");
    link.href = qrCode;
    link.download = `tiket-${
      attendanceCode || myOrder?.ticket_code || "qr"
    }.png`;
    link.click();
  }

  const isAddressLink = (address) => {
    if (!address) return false;
    return (
      address.startsWith("http") ||
      address.includes("google.com/maps") ||
      address.includes("iframe") ||
      address.includes("embed")
    );
  };

  const extractEmbedUrl = (address) => {
    if (!address) return null;
    if (address.startsWith("http") && address.includes("embed")) return address;
    const srcMatch = address.match(/src=["']([^"']+)["']/);
    if (srcMatch) return srcMatch[1];
    return null;
  };

  const handleGalleryPageChange = (page) => setGalleryPage(page);

  if (!event) {
    return (
      <Container className="flex flex-col w-full">
        <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pt-28 pb-16 px-4">
          <div className="max-w-306 mx-auto space-y-6 animate-pulse">
            <div className="h-8 w-44 bg-tertiary-light-hover rounded-full" />
            <div className="h-12 w-2/3 bg-tertiary-light-hover rounded-xl" />
            <div className="aspect-21/9 w-full bg-tertiary-light-hover rounded-2xl" />
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-8">
              <div className="lg:col-span-8 h-64 bg-[#fffdf8] rounded-2xl" />
              <div className="lg:col-span-4 h-80 bg-[#fffdf8] rounded-2xl" />
            </div>
          </div>
        </div>
      </Container>
    );
  }

  const isPaid =
    myOrder?.status === "paid" ||
    myOrder?.status === "confirmed" ||
    myOrder?.status === "free";
  const isPending = myOrder?.status === "pending";
  const isCancelled =
    myOrder?.status === "cancelled" || myOrder?.status === "rejected";
  const regStatus = getRegistrationStatus();
  const isRegistrationAvailable =
    isRegistrationOpen() && !isEventCompleted() && !regStatus.disabled;

  const bannerImage =
    event.banner_url || event.image_url || "/assets/images/placeholder.png";
  const detailImage = event.image_url || null;
  const hasSeparateDetailImage =
    detailImage &&
    detailImage !== "/assets/images/placeholder.png" &&
    detailImage !== event.banner_url;

  const addressIsLink = isAddressLink(event.address);
  const embedUrl = extractEmbedUrl(event.address);
  const externalMapUrl =
    addressIsLink && !embedUrl && event.address?.startsWith("http")
      ? event.address
      : null;

  const galleries = event.galleries || [];
  const totalGalleryPages = Math.ceil(galleries.length / itemsPerPage);
  const startIndex = (galleryPage - 1) * itemsPerPage;
  const paginatedGalleries = galleries.slice(
    startIndex,
    startIndex + itemsPerPage
  );

  const isMember = user?.membership_type && user.membership_type !== "none";
  const isMajorEvent = event.category?.name === "Major Events";
  const schedule = formatRunSchedule(event.start_date, event.end_date);

  const numericPrice = Number(event.price) || 0;
  const isEventFree = numericPrice === 0;
  const hasQuota = typeof event.quota === "number" && event.quota > 0;
  const remainingQuota =
    typeof event.remaining_quota === "number" ? event.remaining_quota : -1;
  const usedQuota =
    hasQuota && remainingQuota >= 0
      ? Math.max(0, event.quota - remainingQuota)
      : event.registered_count || 0;
  const quotaPercentage = hasQuota
    ? Math.min(100, Math.round((usedQuota / event.quota) * 100))
    : 0;

  return (
    <Container className="flex flex-col w-full">
      <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pt-24 pb-20">
        <BatikOverlay />

        <div className="max-w-306 mx-auto px-4 md:px-6 relative z-1">
          {/* Top Breadcrumb & Status Pills */}
          <div className="flex flex-wrap items-center justify-between gap-3 mb-6">
            <Link
              href="/events"
              className="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#fffdf8] border border-primary-normal/30 text-sm font-semibold text-primary-darker hover:bg-primary-normal hover:text-white hover:border-primary-normal transition-colors shadow-xs"
            >
              <ArrowLeftIcon className="w-4 h-4" />
              <span>Kembali ke Jadwal Run</span>
            </Link>

            <div className="flex flex-wrap items-center gap-2">
              <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-primary-darker text-primary-light">
                {event.category?.name || "Weekly Run"}
              </span>
              {isPaid ? (
                <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-600 text-white">
                  <CheckCircleIcon className="w-4 h-4" />
                  Terdaftar
                </span>
              ) : isRegistrationAvailable ? (
                <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-900 border border-emerald-600/30">
                  <span className="w-2 h-2 rounded-full bg-emerald-600 animate-pulse" />
                  Pendaftaran Terbuka
                </span>
              ) : (
                <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-900 border border-amber-500/30">
                  {regStatus.text}
                </span>
              )}
            </div>
          </div>

          {/* Hero Title & Quick Info Strip */}
          <header className="mb-6">
            <h1 className="text-3xl sm:text-4xl md:text-5xl font-bold font-display text-primary-darker leading-tight text-balance">
              {event.title}
            </h1>

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mt-5">
              <div className="flex items-center gap-3 p-3.5 rounded-xl bg-[#fffdf8]/90 border border-primary-normal/25 shadow-2xs">
                <div className="w-10 h-10 rounded-lg bg-primary-light flex items-center justify-center text-primary-dark shrink-0">
                  <CalendarDaysIcon className="w-5 h-5" />
                </div>
                <div className="min-w-0">
                  <p className="text-[11px] font-semibold uppercase tracking-wider text-neutral-dark/60">
                    Hari & Tanggal
                  </p>
                  <p className="text-sm font-bold text-primary-darker truncate">
                    {schedule.fullDate}
                  </p>
                </div>
              </div>

              <div className="flex items-center gap-3 p-3.5 rounded-xl bg-[#fffdf8]/90 border border-primary-normal/25 shadow-2xs">
                <div className="w-10 h-10 rounded-lg bg-emerald-50 flex items-center justify-center text-secondary-bg shrink-0">
                  <ClockIcon className="w-5 h-5" />
                </div>
                <div className="min-w-0">
                  <p className="text-[11px] font-semibold uppercase tracking-wider text-neutral-dark/60">
                    Waktu Lari
                  </p>
                  <p className="text-sm font-bold text-primary-darker truncate lining-nums">
                    {schedule.timeRange}
                  </p>
                </div>
              </div>

              <div className="flex items-center gap-3 p-3.5 rounded-xl bg-[#fffdf8]/90 border border-primary-normal/25 shadow-2xs">
                <div className="w-10 h-10 rounded-lg bg-primary-light flex items-center justify-center text-primary-dark shrink-0">
                  <MapPinIcon className="w-5 h-5" />
                </div>
                <div className="min-w-0">
                  <p className="text-[11px] font-semibold uppercase tracking-wider text-neutral-dark/60">
                    Titik Kumpul
                  </p>
                  <p className="text-sm font-bold text-primary-darker truncate">
                    {event.location || "Lokasi menyusul"}
                  </p>
                </div>
              </div>

              <div className="flex items-center gap-3 p-3.5 rounded-xl bg-[#fffdf8]/90 border border-primary-normal/25 shadow-2xs">
                <div className="w-10 h-10 rounded-lg bg-emerald-50 flex items-center justify-center text-secondary-bg shrink-0">
                  <UserGroupIcon className="w-5 h-5" />
                </div>
                <div className="min-w-0">
                  <p className="text-[11px] font-semibold uppercase tracking-wider text-neutral-dark/60">
                    Partisipasi
                  </p>
                  <p className="text-sm font-bold text-primary-darker truncate lining-nums">
                    {hasQuota && remainingQuota >= 0
                      ? `Sisa ${remainingQuota} / ${event.quota} slot`
                      : `${event.registered_count || 0} pelari terdaftar`}
                  </p>
                </div>
              </div>
            </div>
          </header>

          {/* Showcase Banner (No harsh gray bars!) */}
          <div className="relative w-full aspect-video md:aspect-21/9 max-h-120 rounded-2xl overflow-hidden border border-primary-normal/30 shadow-md bg-primary-darker mb-8 flex items-center justify-center">
            <img
              src={bannerImage}
              alt=""
              aria-hidden="true"
              className="absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-45 pointer-events-none"
              onError={(e) => {
                e.target.style.display = "none";
              }}
            />
            <img
              src={bannerImage}
              alt={`${event.title} - Poster`}
              className="relative z-1 max-w-full max-h-full object-contain"
              onError={(e) => {
                e.target.src = "/assets/images/placeholder.png";
              }}
            />
          </div>

          {/* Main 2-Column Content + Sticky Registration Sidebar */}
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {/* LEFT COLUMN: Description, Key Points, Map & Meeting Point, Active QR */}
            <div className="lg:col-span-8 flex flex-col gap-6">
              {/* Tentang Event & Fasilitas */}
              <section className="rounded-2xl bg-[#fffdf8] border border-primary-normal/25 p-6 md:p-8 shadow-xs">
                <h2 className="text-2xl font-bold font-display text-primary-darker mb-4">
                  Tentang Sesi Lari Ini
                </h2>
                <p className="text-sm md:text-base text-neutral-dark/85 leading-relaxed whitespace-pre-line text-pretty">
                  {event.description ||
                    "Mari bergabung pada sesi lari rutin mingguan Samarinda Hash House Harriers."}
                </p>

                {event.participant_notes && (
                  <div className="mt-5 p-4 rounded-xl bg-primary-light/60 border border-primary-normal/30">
                    <h3 className="text-xs font-bold uppercase tracking-wider text-primary-dark mb-1">
                      Catatan Peserta
                    </h3>
                    <p className="text-sm text-primary-darker whitespace-pre-line text-pretty">
                      {event.participant_notes}
                    </p>
                  </div>
                )}

                {event.key_points?.length > 0 && (
                  <div className="mt-6 pt-6 border-t border-tertiary-light-active/70">
                    <h3 className="text-base font-bold font-display text-primary-darker mb-3">
                      Yang Perlu Diketahui / Fasilitas Run
                    </h3>
                    <ul className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                      {event.key_points.map((point, i) => (
                        <li
                          key={i}
                          className="flex items-start gap-2.5 text-sm text-neutral-dark/85 bg-tertiary-light/55 px-3.5 py-2.5 rounded-xl border border-primary-normal/15 text-pretty"
                        >
                          <CheckCircleIcon className="w-5 h-5 text-secondary-bg shrink-0 mt-0.5" />
                          <span>{point}</span>
                        </li>
                      ))}
                    </ul>
                  </div>
                )}
              </section>

              {/* Lokasi & Titik Kumpul */}
              <section className="rounded-2xl bg-[#fffdf8] border border-primary-normal/25 p-6 md:p-8 shadow-xs">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                  <div>
                    <h2 className="text-2xl font-bold font-display text-primary-darker">
                      Lokasi & Titik Kumpul
                    </h2>
                    <p className="text-sm font-medium text-neutral-dark/80 mt-0.5">
                      {event.location}
                    </p>
                    {event.address && !addressIsLink && (
                      <p className="text-xs text-neutral-dark/65 mt-0.5 text-pretty">
                        {event.address}
                      </p>
                    )}
                  </div>

                  {externalMapUrl && (
                    <a
                      href={externalMapUrl}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-secondary-bg text-white text-sm font-semibold hover:bg-secondary-bg-hover transition-colors self-start"
                    >
                      <span>Buka Google Maps</span>
                      <ArrowTopRightOnSquareIcon className="w-4 h-4" />
                    </a>
                  )}
                </div>

                {(embedUrl || hasSeparateDetailImage) && (
                  <div
                    className={`grid grid-cols-1 ${
                      embedUrl && hasSeparateDetailImage ? "md:grid-cols-2" : ""
                    } gap-4 mt-4`}
                  >
                    {embedUrl && (
                      <div className="rounded-xl overflow-hidden border border-primary-normal/25 min-h-65 bg-tertiary-light">
                        <iframe
                          src={embedUrl}
                          style={{ border: 0 }}
                          allowFullScreen
                          loading="lazy"
                          referrerPolicy="no-referrer-when-downgrade"
                          title="Google Maps Titik Kumpul"
                          className="w-full h-full min-h-65"
                        />
                      </div>
                    )}

                    {hasSeparateDetailImage && (
                      <div className="rounded-xl overflow-hidden border border-primary-normal/25 bg-tertiary-light flex flex-col">
                        <div className="relative flex-1 min-h-56 flex items-center justify-center p-2 bg-primary-darker/5">
                          <img
                            src={detailImage}
                            alt="Titik Kumpul"
                            className="max-h-64 w-auto object-contain rounded-lg"
                            onError={(e) => {
                              e.target.src = "/assets/images/placeholder.png";
                            }}
                          />
                        </div>
                        <p className="text-xs text-center font-medium text-neutral-dark/70 py-2 bg-[#fffdf8] border-t border-primary-normal/15">
                          Panduan Titik Kumpul
                        </p>
                      </div>
                    )}
                  </div>
                )}
              </section>

              {/* QR Code Pass Card */}
              {isPaid && showQR && (
                <section className="rounded-2xl overflow-hidden bg-[#fffdf8] border-2 border-secondary-bg/40 shadow-md">
                  <div className="bg-secondary-bg text-white px-6 py-4 flex items-center justify-between">
                    <div className="flex items-center gap-2.5">
                      <QrCodeIcon className="w-6 h-6" />
                      <div>
                        <h3 className="text-lg font-bold font-display leading-none">
                          Tiket Check-In Lari
                        </h3>
                        <p className="text-xs text-emerald-100 mt-1">
                          Tunjukkan QR Code ini kepada panitia saat check-in di
                          lokasi
                        </p>
                      </div>
                    </div>
                    <span className="px-3 py-1 rounded-full text-xs font-bold bg-white/20">
                      AKTIF
                    </span>
                  </div>

                  <div className="p-6 md:p-8 flex flex-col sm:flex-row items-center justify-center gap-6">
                    <div className="p-4 bg-white rounded-2xl border border-neutral-normal/30 shadow-xs shrink-0">
                      {qrCode ? (
                        <img
                          src={qrCode}
                          alt="QR Code Tiket"
                          className="w-48 h-48 md:w-56 md:h-56"
                        />
                      ) : (
                        <div className="w-48 h-48 flex items-center justify-center bg-tertiary-light rounded-xl px-4 text-center">
                          <span className="text-base font-mono font-bold text-primary-darker">
                            {attendanceCode || myOrder?.ticket_code || "QR Code"}
                          </span>
                        </div>
                      )}
                    </div>

                    <div className="flex flex-col items-center sm:items-start text-center sm:text-left gap-3">
                      <div>
                        <span className="text-xs font-semibold uppercase tracking-wider text-neutral-dark/60">
                          Kode Tiket / Presensi
                        </span>
                        <div className="mt-1 text-xl font-mono font-bold px-4 py-2 rounded-xl bg-tertiary-light text-primary-darker border border-primary-normal/25 lining-nums">
                          {attendanceCode ?? myOrder?.ticket_code ?? "-"}
                        </div>
                      </div>

                      {user?.name && (
                        <p className="text-sm text-neutral-dark/80">
                          Peserta:{" "}
                          <span className="font-semibold text-primary-darker">
                            {user.name}
                          </span>
                        </p>
                      )}

                      {qrCode && (
                        <button
                          onClick={handleDownloadQR}
                          className="mt-1 cursor-pointer inline-flex items-center gap-2 bg-primary-darker hover:bg-primary-dark text-primary-light font-semibold text-sm px-5 py-2.5 rounded-xl transition-colors"
                        >
                          <ArrowDownTrayIcon className="w-4 h-4" />
                          <span>Simpan Gambar QR</span>
                        </button>
                      )}
                    </div>
                  </div>
                </section>
              )}
            </div>

            {/* RIGHT COLUMN: Sticky Registration & Fee Card */}
            <aside className="lg:col-span-4 lg:sticky lg:top-24">
              <div className="rounded-2xl bg-[#fffdf8] border border-primary-normal/35 shadow-md overflow-hidden">
                {/* Price Header */}
                <div className="bg-primary-darker text-primary-light px-6 py-5">
                  <span className="text-xs font-semibold uppercase tracking-wider text-primary-light-active">
                    Biaya Registrasi Run
                  </span>
                  <div className="mt-1 flex items-baseline gap-2">
                    {isEventFree ? (
                      <span className="text-3xl font-bold font-display text-emerald-300">
                        GRATIS
                      </span>
                    ) : (
                      <>
                        <span className="text-3xl font-bold font-display text-white lining-nums">
                          Rp {formatRupiah(numericPrice)}
                        </span>
                        <span className="text-xs text-primary-light/75">
                          / peserta
                        </span>
                      </>
                    )}
                  </div>

                  {event.is_free_for_members && !isEventFree && (
                    <div className="mt-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-500/20 border border-emerald-400/35 text-emerald-200 text-xs font-semibold">
                      <SparklesIcon className="w-4 h-4 shrink-0" />
                      <span>Gratis khusus Member Aktif SH3</span>
                    </div>
                  )}
                </div>

                {/* Details & Actions */}
                <div className="p-6 flex flex-col gap-5">
                  {/* Quota Bar */}
                  {hasQuota && remainingQuota >= 0 && (
                    <div>
                      <div className="flex justify-between text-xs font-semibold mb-1.5 lining-nums">
                        <span className="text-neutral-dark/75">
                          Ketersediaan Slot
                        </span>
                        <span
                          className={
                            remainingQuota <= 10
                              ? "text-amber-700 font-bold"
                              : "text-secondary-dark"
                          }
                        >
                          Sisa {remainingQuota} dari {event.quota}
                        </span>
                      </div>
                      <div className="w-full h-2 rounded-full bg-tertiary-light overflow-hidden">
                        <div
                          className={`h-full rounded-full transition-all ${
                            remainingQuota <= 10
                              ? "bg-amber-500"
                              : "bg-secondary-bg"
                          }`}
                          style={{ width: `${quotaPercentage}%` }}
                        />
                      </div>
                    </div>
                  )}

                  {/* Registration Window & Organizer */}
                  <dl className="space-y-2.5 text-xs border-y border-tertiary-light-active/70 py-4">
                    {event.registration_start_date &&
                      event.registration_end_date && (
                        <div className="flex justify-between gap-3">
                          <dt className="text-neutral-dark/65">
                            Batas Pendaftaran
                          </dt>
                          <dd className="font-semibold text-primary-darker text-right lining-nums">
                            {parseLocalWITA(
                              event.registration_end_date
                            )?.toLocaleDateString("id-ID", {
                              day: "numeric",
                              month: "short",
                              year: "numeric",
                            })}
                          </dd>
                        </div>
                      )}
                    <div className="flex justify-between gap-3">
                      <dt className="text-neutral-dark/65">Penyelenggara</dt>
                      <dd className="font-semibold text-primary-darker text-right">
                        {event.creator?.name || "Samarinda Hash House Harriers"}
                      </dd>
                    </div>
                  </dl>

                  {/* Member Reward Callout */}
                  {isLoggedIn && isMember && (
                    <div className="rounded-xl bg-amber-50/90 border border-amber-300/70 p-3.5 flex items-start gap-2.5">
                      <SparklesIcon className="w-5 h-5 text-primary-normal shrink-0 mt-0.5" />
                      <p className="text-xs text-primary-darker leading-relaxed text-pretty">
                        Check-in pada run ini untuk mengumpulkan{" "}
                        <span className="font-bold">poin reward member</span>{" "}
                        yang dapat ditukar merchandise resmi SH3!
                      </p>
                    </div>
                  )}

                  {/* Registration Window Notice when Closed */}
                  {!myOrder && !isRegistrationAvailable && !isMajorEvent && (
                    <div className="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                      <p className="font-bold">{regStatus.text}</p>
                      {event.registration_start_date && (
                        <p className="text-amber-800/80 lining-nums">
                          Dibuka:{" "}
                          {parseLocalWITA(
                            event.registration_start_date
                          )?.toLocaleDateString("id-ID", {
                            day: "numeric",
                            month: "long",
                            year: "numeric",
                            hour: "2-digit",
                            minute: "2-digit",
                          })}
                        </p>
                      )}
                    </div>
                  )}

                  {/* CTA Buttons by Order State */}
                  <div className="flex flex-col gap-3">
                    {!myOrder &&
                      (isMajorEvent ? (
                        <a
                          href={`/major-events/${event.id}#daftar`}
                          target="_blank"
                          rel="noopener noreferrer"
                          className="w-full inline-flex justify-center items-center py-3.5 px-6 rounded-xl font-semibold text-base bg-secondary-bg hover:bg-secondary-bg-hover active:bg-secondary-bg-active text-white shadow-sm transition-colors"
                        >
                          Daftar Sekarang
                        </a>
                      ) : (
                        <Link
                          href={
                            isRegistrationAvailable
                              ? `/events/register?id=${event.id}`
                              : "#"
                          }
                          onClick={(e) => {
                            if (!isRegistrationAvailable) {
                              e.preventDefault();
                              Swal.fire({
                                icon: "info",
                                title: "Pendaftaran Belum Tersedia",
                                text: regStatus.text,
                                confirmButtonText: "OK",
                              });
                            }
                          }}
                          className={`w-full inline-flex justify-center items-center py-3.5 px-6 rounded-xl font-semibold text-base transition-colors shadow-sm ${
                            isRegistrationAvailable
                              ? "bg-secondary-bg hover:bg-secondary-bg-hover active:bg-secondary-bg-active text-white cursor-pointer"
                              : "bg-neutral-normal/60 text-white cursor-not-allowed"
                          }`}
                        >
                          {regStatus.text}
                        </Link>
                      ))}

                    {isPending && (
                      <div className="p-4 rounded-xl bg-amber-50 border border-amber-300 text-center space-y-1">
                        <p className="text-sm font-bold text-amber-900">
                          Menunggu Konfirmasi Admin
                        </p>
                        <p className="text-xs text-amber-800/80 text-pretty">
                          Bukti pembayaranmu sedang diverifikasi. Tiket QR akan
                          aktif otomatis setelah disetujui.
                        </p>
                      </div>
                    )}

                    {isCancelled && (
                      <div className="space-y-3">
                        <div className="p-3.5 rounded-xl bg-red-50 border border-red-200 flex items-start gap-2.5 text-left">
                          <ExclamationTriangleIcon className="w-5 h-5 text-red-600 shrink-0 mt-0.5" />
                          <div className="text-xs text-red-800">
                            <p className="font-bold">Pesanan Dibatalkan</p>
                            <p className="mt-0.5 text-pretty">
                              Pendaftaran sebelumnya dibatalkan. Silakan daftar
                              kembali atau hubungi admin.
                            </p>
                          </div>
                        </div>

                        {isMajorEvent ? (
                          <a
                            href={`/major-events/${event.id}#daftar`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="w-full inline-flex justify-center items-center py-3.5 px-6 rounded-xl font-semibold text-base bg-secondary-bg hover:bg-secondary-bg-hover text-white transition-colors"
                          >
                            Daftar Ulang
                          </a>
                        ) : (
                          <Link
                            href={`/events/register?id=${event.id}`}
                            className="w-full inline-flex justify-center items-center py-3.5 px-6 rounded-xl font-semibold text-base bg-secondary-bg hover:bg-secondary-bg-hover text-white transition-colors"
                          >
                            Daftar Ulang
                          </Link>
                        )}
                      </div>
                    )}

                    {isPaid && (
                      <button
                        onClick={handleLihatQR}
                        disabled={qrLoading}
                        className={`w-full inline-flex justify-center items-center gap-2 py-3.5 px-6 rounded-xl font-semibold text-base text-white shadow-sm transition-colors ${
                          qrLoading
                            ? "bg-neutral-normal cursor-not-allowed"
                            : "cursor-pointer bg-secondary-bg hover:bg-secondary-bg-hover active:bg-secondary-bg-active"
                        }`}
                      >
                        <QrCodeIcon className="w-5 h-5" />
                        <span>
                          {qrLoading
                            ? "Memuat Tiket..."
                            : showQR
                              ? "Sembunyikan Tiket QR"
                              : "Tampilkan Tiket QR"}
                        </span>
                      </button>
                    )}

                    {/* Secondary Link: Daftar Peserta */}
                    <Link
                      href={`/events/members?id=${event.id}`}
                      className="w-full inline-flex justify-center items-center gap-2 py-3 px-5 rounded-xl font-semibold text-sm text-primary-darker bg-tertiary-light hover:bg-tertiary-light-hover border border-primary-normal/25 transition-colors"
                    >
                      <UserGroupIcon className="w-4 h-4 text-primary-dark" />
                      <span>Lihat Daftar Peserta</span>
                    </Link>
                  </div>
                </div>
              </div>
            </aside>
          </div>

          {/* MERCHANDISE SECTION */}
          {event.merchandise?.length > 0 && (
            <section className="mt-12 pt-10 border-t border-primary-normal/25">
              <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
                <div>
                  <span className="text-xs font-bold uppercase tracking-widest text-primary-dark">
                    Official Gear
                  </span>
                  <h2 className="text-2xl md:text-3xl font-bold font-display text-primary-darker">
                    Merchandise Event
                  </h2>
                  <p className="text-sm text-neutral-dark/75 mt-1">
                    {isPaid
                      ? "Nikmati harga spesial khusus peserta terdaftar pada run ini."
                      : "Daftar run ini untuk mendapatkan harga spesial peserta!"}
                  </p>
                </div>
              </div>

              <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
                {event.merchandise.map((item) => {
                  const originalPrice = Number(item.price) || 0;
                  const eventPrice = Number(item.event_price) || 0;
                  const hasDiscount =
                    eventPrice > 0 && eventPrice < originalPrice;
                  const finalPrice =
                    isPaid && hasDiscount ? eventPrice : originalPrice;
                  const discountPercent = hasDiscount
                    ? Math.round((1 - eventPrice / originalPrice) * 100)
                    : 0;

                  let orderUrl = `/merchandise/order?id=${item.id}`;
                  if (isPaid && hasDiscount) {
                    orderUrl += `&event_id=${event.id}&event_price=${finalPrice}&discount_percentage=${discountPercent}`;
                  }

                  return (
                    <div
                      key={item.id}
                      className="flex flex-col bg-[#fffdf8] border border-primary-normal/25 hover:border-secondary-bg rounded-2xl overflow-hidden shadow-xs hover:shadow-md transition-all"
                    >
                      <div className="relative w-full aspect-square overflow-hidden bg-tertiary-light">
                        {item.image_url ? (
                          <img
                            src={item.image_url}
                            alt={item.name}
                            className="w-full h-full object-cover"
                          />
                        ) : (
                          <div className="w-full h-full flex items-center justify-center text-primary-darker text-3xl font-bold font-display">
                            {item.name.slice(0, 2).toUpperCase()}
                          </div>
                        )}
                        {hasDiscount && (
                          <span className="absolute top-2.5 left-2.5 bg-secondary-bg text-white text-xs font-bold px-2.5 py-1 rounded-full">
                            -{discountPercent}%
                          </span>
                        )}
                        {item.stock === 0 && (
                          <div className="absolute inset-0 bg-black/55 flex items-center justify-center">
                            <span className="text-white font-bold text-base">
                              Stok Habis
                            </span>
                          </div>
                        )}
                        {item.stock_status === "limited" && item.stock > 0 && (
                          <span className="absolute top-2.5 right-2.5 bg-amber-500 text-white text-xs font-bold px-2.5 py-1 rounded-full">
                            Sisa {item.stock}
                          </span>
                        )}
                      </div>

                      <div className="p-4 flex flex-col gap-2 flex-1 justify-between">
                        <div>
                          <h3 className="font-semibold text-sm text-primary-darker line-clamp-2">
                            {item.name}
                          </h3>
                          {hasDiscount ? (
                            <div className="mt-1">
                              <span className="text-xs text-neutral-dark/60 line-through block lining-nums">
                                Rp {formatRupiah(originalPrice)}
                              </span>
                              <span className="font-bold text-secondary-dark lining-nums">
                                Rp {formatRupiah(eventPrice)}
                              </span>
                              {!isPaid && (
                                <p className="text-[11px] text-secondary-bg font-medium mt-0.5">
                                  Harga khusus peserta terdaftar
                                </p>
                              )}
                            </div>
                          ) : (
                            <div className="mt-1 font-bold text-primary-darker lining-nums">
                              Rp {formatRupiah(originalPrice)}
                            </div>
                          )}
                          {item.sizes?.length > 0 && (
                            <p className="text-xs text-neutral-dark/70 mt-1">
                              Ukuran: {item.sizes.join(", ")}
                            </p>
                          )}
                        </div>

                        <Link
                          href={orderUrl}
                          className={`mt-2 text-white text-center px-4 py-2.5 text-sm font-semibold rounded-xl transition-colors ${
                            item.stock === 0
                              ? "bg-neutral-normal pointer-events-none opacity-60"
                              : isPaid && hasDiscount
                                ? "bg-secondary-bg hover:bg-secondary-bg-hover"
                                : "bg-primary-bg hover:bg-primary-bg-hover"
                          }`}
                        >
                          {item.stock === 0
                            ? "Habis"
                            : isPaid && hasDiscount
                              ? "Pesan (Harga Peserta)"
                              : "Pesan"}
                        </Link>
                      </div>
                    </div>
                  );
                })}
              </div>
            </section>
          )}

          {/* GALLERY SECTION */}
          {galleries.length > 0 && (
            <section className="mt-12 pt-10 border-t border-primary-normal/25">
              <div className="flex justify-between items-center mb-4">
                <h2 className="text-2xl md:text-3xl font-bold font-display text-primary-darker">
                  Galeri Dokumentasi
                </h2>
                {totalGalleryPages > 1 && (
                  <span className="text-sm text-neutral-dark/75 lining-nums">
                    Halaman {galleryPage} dari {totalGalleryPages}
                  </span>
                )}
              </div>
              <EventGallery images={paginatedGalleries} />
              {totalGalleryPages > 1 && (
                <Pagination
                  currentPage={galleryPage}
                  totalPages={totalGalleryPages}
                  onPageChange={handleGalleryPageChange}
                />
              )}
            </section>
          )}

          {/* ALBUM DRIVE SECTION */}
          {albums.length > 0 && (
            <section className="mt-10 rounded-2xl bg-[#fffdf8] border border-primary-normal/25 shadow-xs p-6 md:p-8">
              <h2 className="text-2xl font-bold font-display text-primary-darker mb-1">
                Album Foto & Video Lengkap
              </h2>
              <p className="text-sm text-neutral-dark/70 mb-5">
                Akses dokumentasi resolusi penuh dari sesi lari ini melalui
                Google Drive resmi SH3.
              </p>
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                {albums.map((album) => (
                  <div
                    key={album.id}
                    className="flex items-center justify-between gap-3 bg-tertiary-light/65 rounded-xl px-4 py-3.5 border border-primary-normal/20"
                  >
                    <div className="min-w-0">
                      <p className="font-semibold text-sm text-primary-darker truncate">
                        {album.title}
                      </p>
                      <p className="text-xs text-neutral-dark/65 lining-nums">
                        {album.galleries_count || 0} media
                      </p>
                    </div>
                    {album.gdrive_folder_url && (
                      <a
                        href={album.gdrive_folder_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-secondary-bg text-white hover:bg-secondary-bg-hover text-xs font-semibold transition-colors"
                      >
                        <span>Buka Drive</span>
                        <ArrowTopRightOnSquareIcon className="w-3.5 h-3.5" />
                      </a>
                    )}
                  </div>
                ))}
              </div>
            </section>
          )}

          {/* Sponsors */}
          {event.sponsors && <SponsorSection sponsors={event.sponsors} />}
        </div>
      </div>
    </Container>
  );
}
