"use client";
import { useState, useEffect } from "react";
import Image from "next/image";
import Link from "next/link";
import "./globals.css";
import Container from "@/src/components/Container";
import EventCard from "@/src/components/EventCard";
import TotalStatistic from "../components/TotalStatistics";
import BigEventCard from "../components/BigEventCard";
import LinkButton from "../components/LinkButton";
import { SponsorMarquee } from "../components/SponsorMarquee";
import { eventService } from "@/src/services/eventService";
import { HeroAnimate } from "../components/HeroAnimate";
import { RevealSection } from "../components/RevealSection";
import BatikOverlay from "../components/BatikOverlay";
import { categoryService } from "@/src/services/categoryService";
import Pagination from "@/src/components/Pagination";
import { getFeaturedMajorEvents } from "@/src/lib/majorEvents.mjs";
import { parseLocalWITA } from "@/src/lib/utils";
import { CalendarDaysIcon } from "@heroicons/react/24/outline";

export default function Home() {
  const [events, setEvents] = useState([]);
  const [categories, setCategories] = useState([]);
  const [loading, setLoading] = useState(true);
  const [activeTab, setActiveTab] = useState("upcoming");
  const [activeCategory, setActiveCategory] = useState("all");
  const [currentPage, setCurrentPage] = useState(1);
  const itemsPerPage = 6; // 3 kolom x 2 baris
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
  };

  const handleSelectCategory = (catName) => {
    setActiveCategory(catName);
    setCurrentPage(1);
  };

  // 🔥 MAJOR EVENTS - TIDAK TERPENGARUH FILTER (hanya status publish/ongoing)
  const majorEvents = getFeaturedMajorEvents(events, now);
  const hasMajorEvents = majorEvents.length > 0;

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
    const el = document.getElementById("weekly-runs-section");
    if (el) {
      el.scrollIntoView({ behavior: "smooth" });
    }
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

  const tabItems = [
    { id: "upcoming", label: "Akan Datang", count: upcomingEvents.length },
    { id: "ongoing", label: "Berlangsung", count: ongoingEvents.length, live: true },
    { id: "past", label: "Selesai", count: pastEvents.length },
  ];

  return (
    <Container className="flex flex-col">
      <div className="flex flex-col flex-1 pt-8 md:pt-0 min-h-screen relative">
        <Image
          src="/assets/images/home1.png"
          alt="Hero background"
          fill
          priority
          className="object-cover -z-1 brightness-75 size-full absolute inset-0"
        />
        <div className="flex flex-col justify-center items-center h-full mt-16">
          <HeroAnimate
            animation="fadeDown"
            delay={0}
            className="flex flex-col p-8 w-full md:w-1/2 items-center"
          >
            <Image
              src="/assets/images/sh3logo.png"
              alt="Logo"
              width={250}
              height={250}
              className="object-cover rounded-lg"
            />
          </HeroAnimate>

          <div className="flex flex-col w-full md:w-3/4 text-white">
            <HeroAnimate animation="scaleUp" delay={300}>
              <h1 className="text-5xl font-bold text-center text-balance">
                Samarinda <br className="hidden sm:inline" />
                <span className="text-primary-light">Hash </span>
                House Harriers
              </h1>
            </HeroAnimate>

            <HeroAnimate animation="fadeUp" delay={500}>
              <h2 className="text-3xl font-semibold font-young my-4 text-center">
                On On! - <span className="text-primary-text">#Adventure </span>
                in <span className="text-emerald-400">Nature</span>
              </h2>
            </HeroAnimate>

            <HeroAnimate animation="fadeUp" delay={700}>
              <p className="py-5 text-center font-semibold mx-4 md:mx-0 text-pretty">
                A Drinking Club With a Running Problem, Kami mengadakan lari
                mingguan di berbagai sudut kota dan alam Kalimantan, dilanjutkan
                dengan sesi down-down yang penuh keceriaan.
              </p>
              <div className="flex flex-row flex-wrap justify-center">
                <LinkButton
                  destination="/about"
                  text="About"
                  bg_color="primary-bg"
                  bg_color_hover="primary-bg-hover"
                  bg_color_active="primary-bg-active"
                />
                <LinkButton
                  destination="/events"
                  text="Event Terdekat"
                  bg_color="primary-bg"
                  bg_color_hover="primary-bg-hover"
                  bg_color_active="primary-bg-active"
                />
              </div>
            </HeroAnimate>
          </div>
        </div>

        <div className="absolute inset-x-0 bottom-0 h-1/4 bg-linear-to-b from-transparent to-primary-light -z-1" />
      </div>

      <div className="bg-linear-to-t from-primary-light via-primary-light-active to-primary-light">
        <div className="text-center text-3xl mt-8 font-bold font-young relative heading-separator w-3/4 mx-auto">
          Sponsor Advertisement
        </div>
        <RevealSection direction="up">
          <SponsorMarquee />
        </RevealSection>
      </div>

      <RevealSection direction="up">
        <TotalStatistic />
        <div className="bg-primary-darker text-primary-light border-y border-primary-normal/40 py-5 px-4">
          <div className="max-w-306 mx-auto flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-4 text-center">
            <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-widest bg-primary-normal text-white">
              Regular Run
            </span>
            <p className="text-base md:text-lg font-semibold tracking-wide lining-nums">
              EVERY SUNDAY · 14.00 WITA · OPEN REGISTRATION · SAMARINDA
            </p>
          </div>
        </div>
      </RevealSection>

      {/* ====== EVENTS SECTION ====== */}
      <div className="relative bg-linear-to-br from-primary-light via-tertiary-light to-primary-light-hover py-12 px-4 md:px-8">
        <BatikOverlay />
        <div className="max-w-306 mx-auto relative z-1">
          {/* 🔥 MAJOR EVENTS - TIDAK TERPENGARUH FILTER */}
          {!loading && (
            <div className="flex flex-col mb-16 pb-12 border-b border-primary-normal/25">
              <RevealSection direction="up">
                <div className="flex flex-col items-center text-center mb-8">
                  <span className="text-xs font-bold tracking-widest uppercase text-primary-dark mb-2">
                    Special & Annual Celebration
                  </span>
                  <h2 className="text-4xl md:text-5xl font-bold font-display text-primary-darker text-balance">
                    Major Events
                  </h2>
                </div>
              </RevealSection>

              {!hasMajorEvents && (
                <p className="text-center text-neutral-dark/75 mb-4">
                  Belum ada major event yang sedang atau akan berlangsung.
                </p>
              )}
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                {majorEvents.map((item, i) => (
                  <RevealSection
                    key={item.id}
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
              <div className="flex justify-center mt-8">
                <Link
                  href="/events/major"
                  className="inline-flex rounded-xl bg-secondary-bg px-6 py-3 font-semibold text-white hover:bg-secondary-bg-hover shadow-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-4"
                >
                  Lihat Semua Major Events
                </Link>
              </div>
            </div>
          )}

          {/* ====== WEEKLY / REGULAR RUNS SECTION ====== */}
          <section id="weekly-runs-section" className="scroll-mt-24">
            <RevealSection direction="up">
              <div className="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
                <div className="max-w-xl">
                  <span className="inline-flex items-center gap-1.5 text-xs font-bold tracking-widest uppercase text-secondary-dark bg-emerald-100/80 border border-emerald-700/20 px-3 py-1 rounded-full mb-3">
                    Weekly Trail & Hash Run
                  </span>
                  <h2 className="text-3xl md:text-4xl font-bold font-display text-primary-darker text-balance">
                    Jadwal Lari Mingguan
                  </h2>
                  <p className="text-sm md:text-base text-neutral-dark/75 mt-2 text-pretty">
                    Jelajahi jalur trail kota dan hutan Kalimantan setiap pekan
                    bersama keluarga besar SH3.
                  </p>
                </div>

                {/* Segmented Status Tabs */}
                <div
                  role="tablist"
                  aria-label="Status jadwal lari mingguan"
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
            </RevealSection>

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
                {[1, 2, 3].map((n) => (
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

                {/* 🔥 PAGINATION */}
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
