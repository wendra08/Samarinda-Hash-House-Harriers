"use client";

import { Suspense, useState, useEffect } from "react";
import { useSearchParams } from "next/navigation";
import Container from "@/src/components/Container";
import Link from "next/link";
import {
  ArrowLeftIcon,
  ClockIcon,
  ArrowTopRightOnSquareIcon,
  CheckCircleIcon,
} from "@heroicons/react/24/outline";
import {
  MapPinIcon,
  CalendarDaysIcon,
  UserGroupIcon,
  TagIcon,
} from "@heroicons/react/24/solid";
import { formatRunSchedule } from "@/src/lib/utils";
import { eventService } from "@/src/services/eventService";
import { galleryService } from "@/src/services/galleryService";
import { RevealSection } from "@/src/components/RevealSection";
import SponsorSection from "@/src/components/SponsorSection";
import EventGallery from "@/src/components/EventGallery";
import Pagination from "@/src/components/Pagination";
import BatikOverlay from "@/src/components/BatikOverlay";

function PastEventContent() {
  const searchParams = useSearchParams();
  const eventId = searchParams.get("id");

  const [event, setEvent] = useState(null);
  const [loading, setLoading] = useState(Boolean(eventId));
  const [error, setError] = useState(eventId ? null : "Event tidak ditemukan");
  const [albums, setAlbums] = useState([]);

  // Pagination untuk gallery
  const [galleryPage, setGalleryPage] = useState(1);
  const itemsPerPage = 6;

  useEffect(() => {
    if (!eventId) return;

    // Fetch event detail
    eventService
      .getById(eventId)
      .then((res) => {
        setEvent(res.data?.data);
        setError(null);
      })
      .catch((err) => {
        setError(err.response?.data?.message || "Gagal memuat event");
      })
      .finally(() => setLoading(false));

    // Fetch albums untuk link Google Drive
    galleryService
      .getAlbums()
      .then((res) => {
        const allAlbums = res.data?.data || [];
        const eventAlbums = allAlbums.filter(
          (album) => album.event_id === parseInt(eventId, 10)
        );
        setAlbums(eventAlbums);
      })
      .catch(() => {
        // Silent fail
      });
  }, [eventId]);

  const handleGalleryPageChange = (page) => {
    setGalleryPage(page);
  };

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
    if (address.startsWith("http") && address.includes("embed")) {
      return address;
    }
    let match = address.match(/src=["']([^"']+)["']/);
    if (match) return match[1];
    match = address.match(/src=([^\s"']+)/);
    if (match) return match[1];
    return null;
  };

  if (loading) {
    return (
      <Container className="flex flex-col w-full">
        <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pt-28 pb-16 px-4">
          <div className="max-w-306 mx-auto space-y-6 animate-pulse">
            <div className="h-8 w-44 bg-tertiary-light-hover rounded-full" />
            <div className="h-12 w-2/3 bg-tertiary-light-hover rounded-xl" />
            <div className="aspect-21/9 w-full bg-tertiary-light-hover rounded-2xl" />
            <div className="h-48 w-full bg-[#fffdf8] rounded-2xl" />
          </div>
        </div>
      </Container>
    );
  }

  if (error || !event) {
    return (
      <Container className="flex flex-col w-full">
        <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen flex items-center justify-center px-4">
          <div className="bg-[#fffdf8] border border-primary-normal/30 rounded-2xl p-8 text-center max-w-md shadow-sm">
            <p className="text-lg font-bold font-display text-red-700">
              {error || "Event tidak ditemukan"}
            </p>
            <Link
              href="/events"
              className="mt-4 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-secondary-bg text-white text-sm font-semibold hover:bg-secondary-bg-hover transition-colors"
            >
              <ArrowLeftIcon className="w-4 h-4" />
              <span>Kembali ke Daftar Event</span>
            </Link>
          </div>
        </div>
      </Container>
    );
  }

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
    addressIsLink && !embedUrl
      ? event.address.match(/(https?:\/\/[^\s"']+)/)?.[1] || event.address
      : null;

  const schedule = formatRunSchedule(event.start_date, event.end_date);

  // Gallery data
  const galleries = event.galleries || [];
  const totalGalleryPages = Math.ceil(galleries.length / itemsPerPage);
  const startIndex = (galleryPage - 1) * itemsPerPage;
  const paginatedGalleries = galleries.slice(
    startIndex,
    startIndex + itemsPerPage
  );

  return (
    <Container className="flex flex-col w-full">
      <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pt-24 pb-20">
        <BatikOverlay />

        <div className="max-w-306 mx-auto px-4 md:px-6 relative z-1">
          {/* Top Navigation & Badges */}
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
              <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-neutral-dark/85 text-primary-light">
                Run Selesai
              </span>
            </div>
          </div>

          {/* Title & Recap Stats Bar */}
          <header className="mb-6">
            <h1 className="text-3xl sm:text-4xl md:text-5xl font-bold font-display text-primary-darker leading-tight text-balance">
              {event.title}
            </h1>

            <div className="mt-5 rounded-2xl bg-primary-darker text-primary-light p-5 md:p-6 shadow-md border border-primary-normal/30">
              <div className="grid grid-cols-2 lg:grid-cols-4 gap-5 items-center">
                <div className="flex items-center gap-3.5">
                  <div className="w-11 h-11 rounded-xl bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center text-emerald-300 shrink-0">
                    <UserGroupIcon className="w-6 h-6" />
                  </div>
                  <div>
                    <p className="text-[11px] uppercase tracking-wider text-primary-light/65">
                      Pelari Bergabung
                    </p>
                    <p className="text-xl font-bold font-display text-white lining-nums">
                      {event.registered_count || 0} Peserta
                    </p>
                  </div>
                </div>

                <div className="flex items-center gap-3.5">
                  <div className="w-11 h-11 rounded-xl bg-primary-normal/25 border border-primary-normal/40 flex items-center justify-center text-primary-light-active shrink-0">
                    <TagIcon className="w-6 h-6" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-[11px] uppercase tracking-wider text-primary-light/65">
                      Kategori
                    </p>
                    <p className="text-base font-bold font-display text-white truncate">
                      {event.category?.name || "Regular Run"}
                    </p>
                  </div>
                </div>

                <div className="flex items-center gap-3.5">
                  <div className="w-11 h-11 rounded-xl bg-primary-normal/25 border border-primary-normal/40 flex items-center justify-center text-primary-light-active shrink-0">
                    <CalendarDaysIcon className="w-6 h-6" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-[11px] uppercase tracking-wider text-primary-light/65">
                      Pelaksanaan
                    </p>
                    <p className="text-sm font-semibold text-white truncate">
                      {schedule.shortDate}
                    </p>
                    <p className="text-xs text-primary-light/70 lining-nums">
                      {schedule.timeRange}
                    </p>
                  </div>
                </div>

                <div className="flex items-center justify-between gap-3 col-span-2 lg:col-span-1 pt-3 lg:pt-0 border-t lg:border-t-0 border-primary-light/15">
                  <div className="flex items-center gap-3 min-w-0">
                    <MapPinIcon className="w-5 h-5 text-emerald-300 shrink-0" />
                    <span className="text-sm font-medium text-white truncate">
                      {event.location || "Samarinda"}
                    </span>
                  </div>
                  <Link
                    href={`/events/members?id=${event.id}`}
                    className="shrink-0 inline-flex items-center px-3.5 py-2 rounded-xl bg-secondary-bg hover:bg-secondary-bg-hover text-white text-xs font-semibold transition-colors"
                  >
                    Daftar Peserta
                  </Link>
                </div>
              </div>
            </div>
          </header>

          {/* Showcase Banner */}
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
              alt={`${event.title} - Banner`}
              className="relative z-1 max-w-full max-h-full object-contain"
              onError={(e) => {
                e.target.src = "/assets/images/placeholder.png";
              }}
            />
          </div>

          {/* Content Grid: Description + Location */}
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <RevealSection direction="up" delay="50" className="lg:col-span-7">
              <section className="rounded-2xl bg-[#fffdf8] border border-primary-normal/25 p-6 md:p-8 shadow-xs h-full">
                <h2 className="text-2xl font-bold font-display text-primary-darker mb-4">
                  Rekapan & Tentang Run
                </h2>
                <p className="text-sm md:text-base text-neutral-dark/85 leading-relaxed whitespace-pre-line text-pretty">
                  {event.description ||
                    "Dokumentasi sesi lari mingguan Samarinda Hash House Harriers."}
                </p>

                {event.key_points?.length > 0 && (
                  <div className="mt-6 pt-6 border-t border-tertiary-light-active/70">
                    <h3 className="text-sm font-bold uppercase tracking-wider text-primary-dark mb-3">
                      Highlight Sesi Ini
                    </h3>
                    <ul className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                      {event.key_points.map((point, i) => (
                        <li
                          key={i}
                          className="flex items-start gap-2 text-sm text-neutral-dark/85 bg-tertiary-light/55 px-3 py-2 rounded-xl text-pretty"
                        >
                          <CheckCircleIcon className="w-4 h-4 text-secondary-bg shrink-0 mt-0.5" />
                          <span>{point}</span>
                        </li>
                      ))}
                    </ul>
                  </div>
                )}
              </section>
            </RevealSection>

            <RevealSection direction="up" delay="100" className="lg:col-span-5">
              <section className="rounded-2xl bg-[#fffdf8] border border-primary-normal/25 p-6 shadow-xs">
                <div className="flex items-start justify-between gap-3 mb-3">
                  <div className="flex items-start gap-2.5">
                    <MapPinIcon className="w-5 h-5 text-secondary-bg shrink-0 mt-0.5" />
                    <div>
                      <h2 className="text-lg font-bold font-display text-primary-darker">
                        Lokasi Trail
                      </h2>
                      <p className="text-sm font-medium text-neutral-dark/85">
                        {event.location || "Lokasi"}
                      </p>
                      {event.address && !addressIsLink && (
                        <p className="text-xs text-neutral-dark/65 mt-0.5 text-pretty">
                          {event.address}
                        </p>
                      )}
                    </div>
                  </div>

                  {externalMapUrl && (
                    <a
                      href={externalMapUrl}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="shrink-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-tertiary-light hover:bg-tertiary-light-hover text-xs font-semibold text-primary-darker transition-colors"
                    >
                      <span>Maps</span>
                      <ArrowTopRightOnSquareIcon className="w-3.5 h-3.5" />
                    </a>
                  )}
                </div>

                {embedUrl && (
                  <div className="mt-3 rounded-xl overflow-hidden border border-primary-normal/25 w-full">
                    <iframe
                      src={embedUrl}
                      width="100%"
                      height="240"
                      style={{ border: 0 }}
                      allowFullScreen
                      loading="lazy"
                      referrerPolicy="no-referrer-when-downgrade"
                      title="Google Maps"
                      className="w-full"
                    />
                  </div>
                )}

                {hasSeparateDetailImage && (
                  <div className="mt-3 rounded-xl overflow-hidden border border-primary-normal/25 bg-tertiary-light">
                    <img
                      src={detailImage}
                      alt="Titik Kumpul"
                      className="w-full max-h-56 object-contain"
                      onError={(e) => {
                        e.target.src = "/assets/images/placeholder.png";
                      }}
                    />
                  </div>
                )}

                <div className="mt-4 pt-3 border-t border-tertiary-light-active/60 flex items-center gap-2 text-xs text-neutral-dark/70">
                  <ClockIcon className="w-4 h-4 text-primary-normal shrink-0" />
                  <span className="lining-nums">
                    {schedule.fullDate} · {schedule.timeRange}
                  </span>
                </div>
              </section>
            </RevealSection>
          </div>

          {/* Gallery Section */}
          {galleries.length > 0 && (
            <RevealSection direction="up" delay="100">
              <section className="mt-12 pt-10 border-t border-primary-normal/25">
                <div className="flex justify-between items-center mb-4">
                  <div>
                    <span className="text-xs font-bold uppercase tracking-widest text-primary-dark">
                      Trail Memories
                    </span>
                    <h2 className="text-2xl md:text-3xl font-bold font-display text-primary-darker">
                      Galeri Dokumentasi Run
                    </h2>
                  </div>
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
            </RevealSection>
          )}

          {/* Google Drive Album Link */}
          {albums.length > 0 && (
            <RevealSection direction="up" delay="100">
              <section className="mt-10 rounded-2xl bg-[#fffdf8] border border-primary-normal/25 shadow-xs p-6 md:p-8">
                <h2 className="text-2xl font-bold font-display text-primary-darker mb-1">
                  Album Lengkap Google Drive
                </h2>
                <p className="text-sm text-neutral-dark/70 mb-5">
                  Unduh foto dan video resolusi penuh dari sesi lari ini.
                </p>
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                  {albums.map((album) => (
                    <div
                      key={album.id}
                      className="flex items-center justify-between gap-3 bg-tertiary-light/65 rounded-xl px-4 py-3.5 border border-primary-normal/20"
                    >
                      <span className="font-semibold text-sm text-primary-darker truncate">
                        {album.title}
                      </span>
                      {album.gdrive_folder_url && (
                        <a
                          href={album.gdrive_folder_url}
                          target="_blank"
                          rel="noopener noreferrer"
                          className="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-secondary-bg hover:bg-secondary-bg-hover text-white text-xs font-semibold transition-colors"
                        >
                          <span>Buka Drive</span>
                          <ArrowTopRightOnSquareIcon className="w-3.5 h-3.5" />
                        </a>
                      )}
                    </div>
                  ))}
                </div>
              </section>
            </RevealSection>
          )}

          {/* Sponsors */}
          {event.sponsors && event.sponsors.length > 0 && (
            <RevealSection direction="up" delay="100">
              <div className="w-full pt-8">
                <SponsorSection sponsors={event.sponsors} />
              </div>
            </RevealSection>
          )}
        </div>
      </div>
    </Container>
  );
}

export default function PastEvents() {
  return (
    <Suspense
      fallback={
        <Container className="flex flex-col w-full">
          <div className="min-h-screen bg-primary-light flex items-center justify-center">
            <p className="text-primary-darker font-semibold">Memuat event...</p>
          </div>
        </Container>
      }
    >
      <PastEventContent />
    </Suspense>
  );
}
