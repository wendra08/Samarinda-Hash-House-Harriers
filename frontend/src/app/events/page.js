"use client";
import { useState, useEffect } from "react";
import Container from "@/src/components/Container";
import EventCard from "@/src/components/EventCard";
import BatikOverlay from "@/src/components/BatikOverlay";
import { RevealSection } from "@/src/components/RevealSection";
import { eventService } from "@/src/services/eventService";
import { categoryService } from "@/src/services/categoryService";
import BigEventCard from "@/src/components/BigEventCard";
import Pagination from "@/src/components/Pagination";
import { parseLocalWITA } from "@/src/lib/utils";
import { CalendarDaysIcon } from "@heroicons/react/24/outline";

export default function Events() {
  const [events, setEvents] = useState([]);
  const [categories, setCategories] = useState([]);
  const [loading, setLoading] = useState(true);
  const [activeTab, setActiveTab] = useState("upcoming");
  const [activeCategory, setActiveCategory] = useState("all");
  const [currentPage, setCurrentPage] = useState(1);
  const [majorPage, setMajorPage] = useState(1);
  const itemsPerPage = 6; // 3 kolom x 2 baris
  const majorItemsPerPage = 4; // 2 kolom x 2 baris
  const now = new Date();

  useEffect(() => {
    Promise.all([
      eventService.getAll({ per_page: 100 }),
      categoryService.getAll(),
    ])
      .then(([eventsRes, categoriesRes]) => {
        const data = eventsRes.data.data ?? [];
        const list = Array.isArray(data) ? data : [];
        setEvents(list);
        setCategories(categoriesRes.data.data ?? []);

        const currentNow = new Date();
        const regularList = list.filter(
          (item) => item.category?.name !== "Major Events"
        );
        const hasOngoing = regularList.some((item) => {
          const s = parseLocalWITA(item.start_date);
          const e = parseLocalWITA(item.end_date);
          return s && e && s <= currentNow && e >= currentNow;
        });
        const hasUpcoming = regularList.some((item) => {
          const s = parseLocalWITA(item.start_date);
          return s && s > currentNow;
        });

        if (hasOngoing) {
          setActiveTab("ongoing");
        } else if (hasUpcoming) {
          setActiveTab("upcoming");
        } else {
          setActiveTab("past");
        }
      })
      .catch((err) => console.error(err))
      .finally(() => setLoading(false));
  }, []);

  const handleSelectTab = (tabId) => {
    setActiveTab(tabId);
    setCurrentPage(1);
    setMajorPage(1);
  };

  const handleSelectCategory = (catName) => {
    setActiveCategory(catName);
    setCurrentPage(1);
    setMajorPage(1);
  };

  // 🔥 MAJOR EVENTS - TIDAK TERPENGARUH FILTER TAB & KATEGORI
  // Hanya tampil jika status publish atau ongoing (belum selesai)
  const allMajorEvents = events
    .filter(
      (item) =>
        item.category?.name === "Major Events" &&
        (item.status === "publish" || item.status === "ongoing")
    )
    .sort((a, b) => parseLocalWITA(a.start_date) - parseLocalWITA(b.start_date));

  // ====== PAGINATION UNTUK MAJOR EVENTS ======
  const totalMajorPages = Math.ceil(allMajorEvents.length / majorItemsPerPage);
  const majorStartIndex = (majorPage - 1) * majorItemsPerPage;
  const paginatedMajorEvents = allMajorEvents.slice(
    majorStartIndex,
    majorStartIndex + majorItemsPerPage
  );

  // ====== EVENTS BIASA / MINGGUAN (NON-MAJOR) ======
  const allRegularEvents = events.filter(
    (item) => item.category?.name !== "Major Events"
  );

  const regularCategories = categories.filter(
    (cat) => cat.name !== "Major Events"
  );

  const upcomingEvents = allRegularEvents
    .filter((item) => {
      const s = parseLocalWITA(item.start_date);
      return s && s > now;
    })
    .sort((a, b) => parseLocalWITA(a.start_date) - parseLocalWITA(b.start_date));

  const ongoingEvents = allRegularEvents
    .filter((item) => {
      const s = parseLocalWITA(item.start_date);
      const e = parseLocalWITA(item.end_date);
      return s && e && s <= now && e >= now;
    })
    .sort((a, b) => parseLocalWITA(a.start_date) - parseLocalWITA(b.start_date));

  const pastEvents = allRegularEvents
    .filter((item) => {
      const e = parseLocalWITA(item.end_date);
      return e && e < now;
    })
    .sort((a, b) => parseLocalWITA(b.start_date) - parseLocalWITA(a.start_date));

  // ====== GET EVENTS BERDASARKAN TAB ======
  const getEventsByTab = () => {
    switch (activeTab) {
      case "upcoming":
        return upcomingEvents;
      case "ongoing":
        return ongoingEvents;
      case "past":
        return pastEvents;
      default:
        return [];
    }
  };

  // ====== FILTER BERDASARKAN KATEGORI ======
  const regularEvents = getEventsByTab().filter(
    (item) =>
      activeCategory === "all" || item.category?.name === activeCategory
  );

  // ====== PAGINATION UNTUK REGULAR EVENTS ======
  const totalRegularPages = Math.ceil(regularEvents.length / itemsPerPage);
  const startIndex = (currentPage - 1) * itemsPerPage;
  const paginatedRegularEvents = regularEvents.slice(
    startIndex,
    startIndex + itemsPerPage
  );

  const handlePageChange = (page) => {
    setCurrentPage(page);
    const el = document.getElementById("regular-runs-list");
    if (el) {
      el.scrollIntoView({ behavior: "smooth" });
    } else {
      window.scrollTo({ top: 0, behavior: "smooth" });
    }
  };

  const handleMajorPageChange = (page) => {
    setMajorPage(page);
    window.scrollTo({ top: 0, behavior: "smooth" });
  };

  // ====== RENDER EMPTY STATE ======
  const getEmptyMessage = () => {
    switch (activeTab) {
      case "upcoming":
        return "Belum ada jadwal lari mingguan yang akan datang.";
      case "ongoing":
        return "Belum ada sesi lari mingguan yang sedang berlangsung saat ini.";
      case "past":
        return "Belum ada riwayat lari mingguan yang tercatat.";
      default:
        return "Belum ada event.";
    }
  };

  const hasMajorEvents = allMajorEvents.length > 0;

  const tabItems = [
    { id: "upcoming", label: "Akan Datang", count: upcomingEvents.length },
    { id: "ongoing", label: "Berlangsung", count: ongoingEvents.length, live: true },
    { id: "past", label: "Selesai", count: pastEvents.length },
  ];

  return (
    <Container className="flex flex-col w-full">
      <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover min-h-screen pb-16">
        <BatikOverlay />
        <div className="max-w-306 mx-auto px-4 md:px-6 relative z-1">
          <RevealSection direction="up">
            <div className="flex flex-col items-center text-center pt-28 pb-10">
              <span className="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold tracking-widest uppercase bg-primary-darker text-primary-light mb-3">
                Samarinda Hash House Harriers
              </span>
              <h1 className="text-4xl md:text-5xl font-bold font-display text-primary-darker text-balance">
                Kalender Event & Lari Mingguan
              </h1>
              <p className="text-sm md:text-base text-neutral-dark/75 max-w-2xl mt-3 text-pretty">
                Ikuti agenda lari lintas alam rutin setiap minggu maupun perayaan
                tahunan Major Event bersama komunitas SH3.
              </p>
            </div>
          </RevealSection>

          {/* 🔥 MAJOR EVENTS SECTION - TIDAK TERPENGARUH FILTER */}
          {hasMajorEvents && (
            <div className="flex flex-col mb-14 pb-12 border-b border-primary-normal/25">
              <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
                <div>
                  <span className="text-xs font-bold tracking-widest uppercase text-primary-dark">
                    Featured Celebration
                  </span>
                  <h2 className="text-3xl md:text-4xl font-bold font-display text-primary-darker">
                    Major Events
                  </h2>
                </div>
                {totalMajorPages > 1 && (
                  <span className="text-sm text-neutral-dark/75 lining-nums">
                    Halaman {majorPage} dari {totalMajorPages}
                  </span>
                )}
              </div>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                {paginatedMajorEvents.map((item, i) => (
                  <RevealSection
                    key={item.id ?? i}
                    direction="up"
                    delay={i * 100}
                    className="flex justify-center w-full"
                  >
                    <BigEventCard
                      id={item.id}
                      title={item.title}
                      start_date={item.start_date}
                      end_date={item.end_date}
                      category={item.category?.name}
                      img={item.banner_url || item.image_url}
                      status={item.status}
                    />
                  </RevealSection>
                ))}
              </div>

              {/* 🔥 PAGINATION MAJOR EVENTS */}
              {totalMajorPages > 1 && (
                <Pagination
                  currentPage={majorPage}
                  totalPages={totalMajorPages}
                  onPageChange={handleMajorPageChange}
                />
              )}
            </div>
          )}

          {/* ====== WEEKLY / REGULAR RUNS SECTION ====== */}
          <section id="regular-runs-list" className="scroll-mt-24">
            <div className="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
              <div>
                <span className="inline-flex items-center gap-1.5 text-xs font-bold tracking-widest uppercase text-secondary-dark bg-emerald-100/80 border border-emerald-700/20 px-3 py-1 rounded-full mb-2.5">
                  Weekly & Regular Runs
                </span>
                <h2 className="text-3xl md:text-4xl font-bold font-display text-primary-darker text-balance">
                  Lari Rutin Mingguan
                </h2>
                <p className="text-sm text-neutral-dark/75 mt-1 text-pretty">
                  Pilih jadwal run terdekat untuk daftar, cek titik kumpul, atau
                  lihat dokumentasi run sebelumnya.
                </p>
              </div>

              {/* Segmented Status Tabs */}
              <div
                role="tablist"
                aria-label="Filter status lari mingguan"
                className="inline-flex flex-wrap sm:flex-nowrap items-center gap-1 p-1.5 rounded-xl bg-[#fffdf8] border border-primary-normal/25 shadow-xs self-start md:self-auto"
              >
                {tabItems.map((tab) => {
                  const isActive = activeTab === tab.id;
                  return (
                    <button
                      key={tab.id}
                      role="tab"
                      aria-selected={isActive}
                      onClick={() => handleSelectTab(tab.id)}
                      className={`cursor-pointer inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold transition-all whitespace-nowrap ${
                        isActive
                          ? "bg-secondary-bg text-white shadow-xs"
                          : "text-neutral-dark/80 hover:text-primary-darker hover:bg-primary-light/60"
                      }`}
                    >
                      {tab.live && tab.count > 0 && (
                        <span
                          className={`w-2 h-2 rounded-full ${
                            isActive ? "bg-emerald-200" : "bg-emerald-500"
                          } animate-pulse`}
                        />
                      )}
                      <span>{tab.label}</span>
                      <span
                        className={`text-xs px-2 py-0.5 rounded-full lining-nums ${
                          isActive
                            ? "bg-white/20 text-white"
                            : "bg-tertiary-light text-primary-darker"
                        }`}
                      >
                        {tab.count}
                      </span>
                    </button>
                  );
                })}
              </div>
            </div>

            {/* ====== FILTER KATEGORI ====== */}
            {regularCategories.length > 0 && (
              <div className="flex flex-row flex-wrap items-center gap-2.5 mb-8">
                <button
                  onClick={() => handleSelectCategory("all")}
                  className={`px-4 py-1.5 text-sm font-semibold transition-all rounded-full border cursor-pointer ${
                    activeCategory === "all"
                      ? "bg-primary-darker text-primary-light border-primary-darker shadow-xs"
                      : "bg-[#fffdf8]/80 text-neutral-dark border-primary-normal/30 hover:border-primary-normal hover:bg-[#fffdf8]"
                  }`}
                >
                  Semua Kategori
                </button>
                {regularCategories.map((cat) => (
                  <button
                    key={cat.id}
                    onClick={() => handleSelectCategory(cat.name)}
                    className={`px-4 py-1.5 text-sm font-semibold transition-all rounded-full border cursor-pointer ${
                      activeCategory === cat.name
                        ? "bg-primary-darker text-primary-light border-primary-darker shadow-xs"
                        : "bg-[#fffdf8]/80 text-neutral-dark border-primary-normal/30 hover:border-primary-normal hover:bg-[#fffdf8]"
                    }`}
                  >
                    {cat.name}
                    {typeof cat.events_count === "number" && (
                      <span className="ml-1.5 text-xs opacity-70 lining-nums">
                        ({cat.events_count})
                      </span>
                    )}
                  </button>
                ))}
              </div>
            )}

            {/* ====== EVENTS GRID ====== */}
            {loading ? (
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 pb-4">
                {[1, 2, 3, 4, 5, 6].map((n) => (
                  <div
                    key={n}
                    className="rounded-2xl bg-[#fffdf8] border border-primary-normal/20 overflow-hidden shadow-xs animate-pulse"
                  >
                    <div className="aspect-16/10 bg-tertiary-light-hover" />
                    <div className="p-5 space-y-3">
                      <div className="h-6 bg-tertiary-light-hover rounded-md w-3/4" />
                      <div className="h-4 bg-tertiary-light rounded-md w-full" />
                      <div className="h-4 bg-tertiary-light rounded-md w-2/3" />
                      <div className="h-10 bg-tertiary-light-hover rounded-xl w-full mt-4" />
                    </div>
                  </div>
                ))}
              </div>
            ) : regularEvents.length === 0 ? (
              <div className="flex flex-col items-center justify-center text-center py-16 px-6 rounded-2xl bg-[#fffdf8]/85 border border-dashed border-primary-normal/40">
                <div className="w-14 h-14 rounded-2xl bg-primary-light flex items-center justify-center text-primary-dark mb-4">
                  <CalendarDaysIcon className="w-7 h-7" />
                </div>
                <h3 className="text-lg font-bold font-display text-primary-darker">
                  {activeCategory !== "all"
                    ? `Belum Ada Run di Kategori "${activeCategory}"`
                    : "Belum Ada Jadwal pada Tab Ini"}
                </h3>
                <p className="text-sm text-neutral-dark/70 max-w-md mt-1 text-pretty">
                  {getEmptyMessage()}
                </p>
                {activeCategory !== "all" && (
                  <button
                    onClick={() => handleSelectCategory("all")}
                    className="mt-4 cursor-pointer text-sm font-semibold text-secondary-bg hover:underline"
                  >
                    Tampilkan semua kategori
                  </button>
                )}
              </div>
            ) : (
              <>
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-7 pb-4">
                  {paginatedRegularEvents.map((item, i) => (
                    <RevealSection
                      key={item.id ?? i}
                      direction="up"
                      delay={i * 50}
                      className="h-full"
                    >
                      <EventCard
                        id={item.id}
                        title={item.title}
                        start_date={item.start_date}
                        end_date={item.end_date}
                        category={item.category?.name}
                        description={item.description}
                        location={item.location}
                        img={item.banner_url || item.image_url}
                        status={item.status}
                        price={item.price}
                        is_free_for_members={item.is_free_for_members}
                        quota={item.quota}
                        remaining_quota={item.remaining_quota}
                        registered_count={item.registered_count}
                      />
                    </RevealSection>
                  ))}
                </div>

                {/* 🔥 PAGINATION REGULAR EVENTS */}
                {totalRegularPages > 1 && (
                  <Pagination
                    currentPage={currentPage}
                    totalPages={totalRegularPages}
                    onPageChange={handlePageChange}
                  />
                )}
              </>
            )}
          </section>
        </div>
      </div>
    </Container>
  );
}
