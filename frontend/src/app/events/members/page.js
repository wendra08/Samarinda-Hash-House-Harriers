"use client";
import { useState, useEffect } from "react";

import Container from "@/src/components/Container";
import Link from "next/link";
import {
  ArrowLeftIcon,
  MagnifyingGlassIcon,
  XMarkIcon,
} from "@heroicons/react/24/outline";
import {
  CalendarDaysIcon,
  UserGroupIcon,
  MapPinIcon,
} from "@heroicons/react/24/solid";
import { eventService } from "@/src/services/eventService";
import Pagination from "@/src/components/Pagination";
import BatikOverlay from "@/src/components/BatikOverlay";
import { formatRunSchedule, parseLocalWITA } from "@/src/lib/utils";

export default function EventMembers() {
  const [participants, setParticipants] = useState([]);
  const [event, setEvent] = useState(null);
  const [search, setSearch] = useState("");
  const [eventId, setEventId] = useState(null);
  const [loading, setLoading] = useState(true);

  // 🔥 Pagination state
  const [currentPage, setCurrentPage] = useState(1);
  const itemsPerPage = 10;

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const id = params.get("id") ?? 1;
    Promise.all([eventService.getById(id), eventService.getParticipants(id)])
      .then(([eventRes, participantsRes]) => {
        const eventData = eventRes.data.data;
        setEventId(id);
        setEvent(eventData);
        setParticipants(participantsRes.data.data || []);
      })
      .catch((err) => {
        console.error("Error fetching data:", err);
      })
      .finally(() => setLoading(false));
  }, []);

  // 🔥 Filter berdasarkan pencarian
  const filtered = participants.filter((p) => {
    const name = p.participant?.name || "";
    const email = p.participant?.email || "";
    const hashId = p.participant?.hash_id || "";
    const query = search.toLowerCase();
    return (
      name.toLowerCase().includes(query) ||
      email.toLowerCase().includes(query) ||
      hashId.toLowerCase().includes(query)
    );
  });

  // 🔥 Pagination logic
  const totalItems = filtered.length;
  const totalPages = Math.ceil(totalItems / itemsPerPage);
  const startIndex = (currentPage - 1) * itemsPerPage;
  const endIndex = startIndex + itemsPerPage;
  const currentItems = filtered.slice(startIndex, endIndex);

  const handleSearchChange = (val) => {
    setSearch(val);
    setCurrentPage(1);
  };

  // 🔥 Page navigation
  const handlePageChange = (page) => {
    setCurrentPage(page);
    window.scrollTo({ top: 0, behavior: "smooth" });
  };

  const getPaymentBadge = (status) => {
    if (status === "confirmed" || status === "paid") {
      return "bg-emerald-100 text-emerald-800 border border-emerald-200";
    } else if (status === "pending") {
      return "bg-amber-100 text-amber-800 border border-amber-200";
    } else if (status === "free") {
      return "bg-sky-100 text-sky-800 border border-sky-200";
    }
    return "bg-gray-100 text-gray-700 border border-gray-200";
  };

  const getPaymentLabel = (status) => {
    if (status === "confirmed" || status === "paid") return "Lunas";
    if (status === "pending") return "Menunggu";
    if (status === "free") return "Gratis";
    return status || "-";
  };

  if (loading) {
    return (
      <Container className="flex flex-col w-full">
        <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pt-28 pb-16 px-4">
          <div className="max-w-306 mx-auto space-y-6 animate-pulse">
            <div className="h-8 w-44 bg-tertiary-light-hover rounded-full" />
            <div className="h-28 bg-[#fffdf8] rounded-2xl" />
            <div className="h-80 bg-[#fffdf8] rounded-2xl" />
          </div>
        </div>
      </Container>
    );
  }

  const endDate = parseLocalWITA(event?.end_date);
  const isFinished =
    event?.status === "completed" ||
    event?.status === "cancelled" ||
    (endDate !== null && endDate < new Date());
  const backHref = isFinished
    ? `/events/finished?id=${eventId}`
    : `/events/upcoming?id=${eventId}`;

  const schedule = formatRunSchedule(event?.start_date, event?.end_date);
  const memberCount = participants.filter(
    (p) =>
      p.participant?.membership_type && p.participant.membership_type !== "none"
  ).length;

  return (
    <Container className="flex flex-col w-full">
      <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pt-24 pb-20">
        <BatikOverlay />

        <div className="max-w-306 mx-auto relative z-1 px-4 md:px-6">
          {/* Top Navigation */}
          <div className="flex flex-wrap items-center justify-between gap-3 mb-6">
            <Link
              href={backHref}
              className="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#fffdf8] border border-primary-normal/30 text-sm font-semibold text-primary-darker hover:bg-primary-normal hover:text-white hover:border-primary-normal transition-colors shadow-xs"
            >
              <ArrowLeftIcon className="w-4 h-4" />
              <span>Kembali ke Detail Run</span>
            </Link>

            <span className="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-secondary-bg text-white lining-nums">
              <UserGroupIcon className="w-4 h-4" />
              {participants.length} Pelari Terdaftar
            </span>
          </div>

          {/* Header Summary + Search Card */}
          <header className="rounded-2xl bg-[#fffdf8] border border-primary-normal/30 p-6 md:p-8 shadow-sm mb-8">
            <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
              <div>
                <span className="text-xs font-bold uppercase tracking-widest text-primary-dark">
                  Daftar Pelari & Hasher
                </span>
                <h1 className="text-2xl sm:text-3xl md:text-4xl font-bold font-display text-primary-darker mt-1 text-balance">
                  {event?.title || "Event Run SH3"}
                </h1>
                <div className="flex flex-wrap items-center gap-x-5 gap-y-1.5 mt-3 text-xs sm:text-sm text-neutral-dark/75">
                  <span className="inline-flex items-center gap-1.5">
                    <CalendarDaysIcon className="w-4 h-4 text-primary-normal" />
                    {schedule.fullDate}
                  </span>
                  {event?.location && (
                    <span className="inline-flex items-center gap-1.5">
                      <MapPinIcon className="w-4 h-4 text-secondary-bg" />
                      {event.location}
                    </span>
                  )}
                </div>
              </div>

              {/* Quick Stats Pills */}
              <div className="flex flex-wrap items-center gap-2.5 text-xs font-semibold lining-nums">
                <span className="px-3.5 py-2 rounded-xl bg-tertiary-light text-primary-darker border border-primary-normal/20">
                  Membership: <strong className="ml-1">{memberCount}</strong>
                </span>
                <span className="px-3.5 py-2 rounded-xl bg-tertiary-light text-primary-darker border border-primary-normal/20">
                  Member:{" "}
                  <strong className="ml-1">
                    {Math.max(0, participants.length - memberCount)}
                  </strong>
                </span>
              </div>
            </div>

            {/* Search Input */}
            <div className="mt-6 pt-5 border-t border-tertiary-light-active/70">
              <label
                htmlFor="participant-search"
                className="block text-xs font-bold uppercase tracking-wider text-neutral-dark/70 mb-2"
              >
                Cari Rekan Pelari
              </label>
              <div className="relative">
                <MagnifyingGlassIcon className="w-5 h-5 text-neutral-dark/50 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                  id="participant-search"
                  type="text"
                  placeholder="Ketik nama pelari, Hash ID, atau email..."
                  value={search}
                  onChange={(e) => handleSearchChange(e.target.value)}
                  className="w-full pl-11 pr-10 py-3 rounded-xl bg-tertiary-light/45 border border-primary-normal/30 text-sm text-primary-darker placeholder:text-neutral-dark/45 focus:outline-none focus:ring-2 focus:ring-secondary-bg focus:bg-white transition"
                />
                {search && (
                  <button
                    type="button"
                    onClick={() => handleSearchChange("")}
                    aria-label="Hapus pencarian"
                    className="cursor-pointer absolute right-3 top-1/2 -translate-y-1/2 p-1 rounded-full text-neutral-dark/60 hover:text-primary-darker hover:bg-tertiary-light"
                  >
                    <XMarkIcon className="w-4 h-4" />
                  </button>
                )}
              </div>
            </div>
          </header>

          {/* 🔥 RESPONSIVE PARTICIPANTS TABLE */}
          {currentItems.length === 0 ? (
            <div className="rounded-2xl bg-[#fffdf8]/90 border border-dashed border-primary-normal/40 py-16 px-6 text-center">
              <UserGroupIcon className="w-10 h-10 text-primary-normal/70 mx-auto mb-3" />
              <p className="text-base font-bold font-display text-primary-darker">
                {search
                  ? "Peserta Tidak Ditemukan"
                  : "Belum Ada Peserta Terdaftar"}
              </p>
              <p className="text-sm text-neutral-dark/70 mt-1">
                {search
                  ? `Tidak ada peserta yang cocok dengan kata kunci "${search}".`
                  : "Jadilah yang pertama mendaftar pada sesi lari mingguan ini!"}
              </p>
            </div>
          ) : (
            <>
              <div
                tabIndex={0}
                role="region"
                aria-labelledby="participants-table-caption"
                className="@container overflow-auto max-w-full rounded-2xl bg-[#fffdf8] border border-primary-normal/25 shadow-sm focus-visible:outline-2 focus-visible:outline-secondary-bg"
              >
                <table
                  style={{
                    "--label-no": '"No"',
                    "--label-hash": '"Hash ID"',
                    "--label-status": '"Status"',
                    "--label-member": '"Membership"',
                    "--label-jersey": '"Ukuran Jersey"',
                  }}
                  className="w-full border-separate border-spacing-0 @max-[640px]:block"
                >
                  <caption
                    id="participants-table-caption"
                    className="sr-only"
                  >
                    Daftar peserta terdaftar untuk {event?.title || "event ini"}
                  </caption>
                  <thead className="sticky top-0 z-10 bg-primary-darker text-primary-light @max-[640px]:hidden">
                    <tr>
                      <th
                        scope="col"
                        className="sticky start-0 z-20 bg-primary-darker px-5 py-3.5 text-left font-bold text-xs uppercase tracking-wider"
                      >
                        Pelari
                      </th>
                      <th
                        scope="col"
                        className="px-4 py-3.5 text-left font-bold text-xs uppercase tracking-wider"
                      >
                        No
                      </th>
                      <th
                        scope="col"
                        className="px-4 py-3.5 text-left font-bold text-xs uppercase tracking-wider"
                      >
                        Hash ID
                      </th>
                      <th
                        scope="col"
                        className="px-4 py-3.5 text-left font-bold text-xs uppercase tracking-wider"
                      >
                        Status
                      </th>
                      <th
                        scope="col"
                        className="px-4 py-3.5 text-left font-bold text-xs uppercase tracking-wider"
                      >
                        Membership
                      </th>
                      <th
                        scope="col"
                        className="px-4 py-3.5 text-left font-bold text-xs uppercase tracking-wider"
                      >
                        Jersey
                      </th>
                    </tr>
                  </thead>
                  <tbody className="@max-[640px]:block @max-[640px]:p-3 @max-[640px]:space-y-3">
                    {currentItems.map((item, index) => {
                      const participant = item.participant || {};
                      const isMember =
                        participant.membership_type &&
                        participant.membership_type !== "none";
                      const globalIndex = startIndex + index + 1;

                      return (
                        <tr
                          key={item.id ?? globalIndex}
                          className="group hover:bg-primary-light/35 transition-colors @max-[640px]:block @max-[640px]:rounded-xl @max-[640px]:border @max-[640px]:border-primary-normal/25 @max-[640px]:overflow-hidden @max-[640px]:bg-white"
                        >
                          <th
                            scope="row"
                            className="sticky start-0 bg-[#fffdf8] group-hover:bg-primary-light/35 px-5 py-3.5 text-left text-sm font-semibold text-primary-darker border-b border-tertiary-light-active/60 @max-[640px]:static @max-[640px]:block @max-[640px]:bg-tertiary-light/70 @max-[640px]:px-4 @max-[640px]:py-3"
                          >
                            <div className="flex items-center gap-3">
                              {participant.avatar || participant.photo ? (
                                <img
                                  src={participant.avatar || participant.photo}
                                  alt=""
                                  className="w-9 h-9 rounded-full object-cover border border-primary-normal/30 shrink-0"
                                />
                              ) : (
                                <div className="w-9 h-9 rounded-full bg-secondary-bg flex items-center justify-center text-white text-xs font-bold shrink-0">
                                  {participant.name
                                    ?.charAt(0)
                                    .toUpperCase() || "?"}
                                </div>
                              )}
                              <span className="truncate">
                                {participant.name || "Unknown"}
                              </span>
                            </div>
                          </th>

                          <td className="px-4 py-3.5 text-sm text-neutral-dark/75 border-b border-tertiary-light-active/60 lining-nums @max-[640px]:flex @max-[640px]:justify-between @max-[640px]:px-4 @max-[640px]:py-2 @max-[640px]:before:content-[var(--label-no)_':_'] @max-[640px]:before:font-semibold @max-[640px]:before:text-neutral-dark/65">
                            #{globalIndex}
                          </td>

                          <td className="px-4 py-3.5 text-sm font-mono font-bold text-secondary-dark border-b border-tertiary-light-active/60 @max-[640px]:flex @max-[640px]:justify-between @max-[640px]:px-4 @max-[640px]:py-2 @max-[640px]:before:content-[var(--label-hash)_':_'] @max-[640px]:before:font-sans @max-[640px]:before:font-semibold @max-[640px]:before:text-neutral-dark/65">
                            {(() => {
                              const rawHash = String(participant.hash_id || "").trim();
                              if (!rawHash) return "-";
                              if (/^OTS-/i.test(rawHash) || rawHash.toUpperCase() === "NM0000") return "Non Member";
                              return rawHash;
                            })()}
                          </td>

                          <td className="px-4 py-3.5 text-sm border-b border-tertiary-light-active/60 @max-[640px]:flex @max-[640px]:justify-between @max-[640px]:items-center @max-[640px]:px-4 @max-[640px]:py-2 @max-[640px]:before:content-[var(--label-status)_':_'] @max-[640px]:before:font-semibold @max-[640px]:before:text-neutral-dark/65">
                            <span
                              className={`px-2.5 py-0.5 rounded-full text-xs font-bold ${getPaymentBadge(
                                item.payment_status || item.status
                              )}`}
                            >
                              {getPaymentLabel(item.payment_status || item.status)}
                            </span>
                          </td>

                          <td className="px-4 py-3.5 text-sm border-b border-tertiary-light-active/60 @max-[640px]:flex @max-[640px]:justify-between @max-[640px]:items-center @max-[640px]:px-4 @max-[640px]:py-2 @max-[640px]:before:content-[var(--label-member)_':_'] @max-[640px]:before:font-semibold @max-[640px]:before:text-neutral-dark/65">
                            {isMember ? (
                              <span className="px-2.5 py-0.5 rounded-full text-xs font-bold bg-primary-light text-primary-darker border border-primary-normal/40">
                                Membership
                              </span>
                            ) : (
                              <span className="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                Member
                              </span>
                            )}
                          </td>

                          <td className="px-4 py-3.5 text-sm font-mono text-primary-darker border-b border-tertiary-light-active/60 @max-[640px]:flex @max-[640px]:justify-between @max-[640px]:border-b-0 @max-[640px]:px-4 @max-[640px]:py-2 @max-[640px]:before:content-[var(--label-jersey)_':_'] @max-[640px]:before:font-sans @max-[640px]:before:font-semibold @max-[640px]:before:text-neutral-dark/65">
                            {participant.jersey_size || "-"}
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>

              {/* 🔥 PAGINATION */}
              <div className="mt-4">
                <Pagination
                  currentPage={currentPage}
                  totalPages={totalPages}
                  onPageChange={handlePageChange}
                />
              </div>

              <div className="text-center text-xs text-neutral-dark/70 lining-nums">
                Menampilkan {startIndex + 1} – {Math.min(endIndex, totalItems)}{" "}
                dari {totalItems} peserta
              </div>
            </>
          )}
        </div>
      </div>
    </Container>
  );
}
