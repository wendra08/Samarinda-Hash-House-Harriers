import Image from "next/image";
import Link from "next/link";
import {
  MapPinIcon,
  ClockIcon,
  CalendarDaysIcon,
  UserGroupIcon,
  ArrowRightIcon,
  SparklesIcon,
} from "@heroicons/react/24/outline";
import { formatRunSchedule, formatRupiah, parseLocalWITA } from "@/src/lib/utils";

export default function EventCard({
  id, // ← tambah prop id
  title,
  start_date,
  end_date,
  category,
  description,
  location,
  img,
  status,
  price,
  is_free_for_members,
  quota,
  remaining_quota,
  registered_count,
}) {
  const now = new Date();
  const startDate = parseLocalWITA(start_date);
  const endDate = parseLocalWITA(end_date);

  const isMajorEvent = category === "Major Events";
  const isFinished =
    status === "completed" ||
    status === "cancelled" ||
    (endDate !== null && endDate < now);
  const isLiveNow =
    !isFinished &&
    startDate !== null &&
    endDate !== null &&
    startDate <= now &&
    endDate >= now;
  const isOngoing = !isFinished && (status === "publish" || status === "ongoing");

  const schedule = formatRunSchedule(start_date, end_date);
  const href = isMajorEvent
    ? `/major-events/${id}`
    : isOngoing
      ? `/events/upcoming?id=${id}`
      : `/events/finished?id=${id}`;

  const numericPrice = price !== undefined && price !== null ? Number(price) : null;
  const isFreeAll = numericPrice === 0;
  const hasLimitedSlots =
    !isFinished &&
    typeof remaining_quota === "number" &&
    remaining_quota >= 0 &&
    quota > 0;

  return (
    <article className="@container group relative flex flex-col justify-between h-full w-full overflow-hidden rounded-2xl bg-[#fffdf8] border border-primary-normal/25 shadow-sm hover:shadow-xl hover:-translate-y-1 hover:border-primary-normal/60 transition-all duration-300 has-[a.card-link:focus-visible]:ring-2 has-[a.card-link:focus-visible]:ring-secondary-bg has-[a.card-link:focus-visible]:ring-offset-2">
      {/* 1. Media Region */}
      <div className="relative w-full aspect-16/10 overflow-hidden bg-tertiary-light">
        <Image
          src={img || "/assets/images/placeholder.png"}
          alt={title || "Run Event SH3"}
          width={600}
          height={375}
          unoptimized={true}
          className="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
        />
        <div className="absolute inset-0 bg-linear-to-t from-black/55 via-black/10 to-transparent pointer-events-none" />

        {/* Date Stamp Badge */}
        <div className="absolute top-3 left-3 flex flex-col items-center justify-center min-w-14 px-2.5 py-1.5 rounded-xl bg-[#fffdf8]/95 backdrop-blur-xs border border-primary-normal/30 shadow-sm text-center leading-none">
          <span className="text-[10px] font-bold tracking-wider uppercase text-primary-dark">
            {schedule.dayShort}
          </span>
          <span className="text-xl font-bold font-display text-primary-darker my-0.5 lining-nums">
            {schedule.dayNumber}
          </span>
          <span className="text-[10px] font-semibold tracking-wider uppercase text-neutral-dark/70">
            {schedule.monthShort}
          </span>
        </div>

        {/* Status / Fee Badge */}
        <div className="absolute top-3 right-3 flex flex-col items-end gap-1.5">
          {isLiveNow ? (
            <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-600 text-white shadow-sm">
              <span className="w-2 h-2 rounded-full bg-emerald-200 animate-ping" />
              Berlangsung
            </span>
          ) : isFinished ? (
            <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-neutral-dark/80 text-primary-light backdrop-blur-xs">
              Run Selesai
            </span>
          ) : isFreeAll ? (
            <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-600 text-white shadow-sm">
              Gratis
            </span>
          ) : is_free_for_members ? (
            <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-primary-light/95 text-primary-darker border border-primary-normal/40 shadow-sm">
              <SparklesIcon className="w-3.5 h-3.5 text-primary-normal shrink-0" />
              Gratis Member
            </span>
          ) : numericPrice > 0 ? (
            <span className="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#fffdf8]/95 text-primary-darker border border-primary-normal/30 shadow-sm lining-nums">
              Rp {formatRupiah(numericPrice)}
            </span>
          ) : null}
        </div>

        {/* Category Pill on Bottom Left of Cover */}
        {category && (
          <div className="absolute bottom-3 left-3">
            <span className="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold tracking-wide uppercase bg-primary-darker/80 text-primary-light backdrop-blur-xs border border-primary-light/20">
              {category}
            </span>
          </div>
        )}
      </div>

      {/* 2. Header Region */}
      <header className="px-5 pt-5 pb-2">
        <h3 className="text-xl font-bold font-display text-primary-darker leading-snug line-clamp-2 text-balance group-hover:text-secondary-dark transition-colors">
          <Link
            href={href}
            target={isMajorEvent ? "_blank" : undefined}
            rel={isMajorEvent ? "noopener noreferrer" : undefined}
            className="card-link after:content-[''] after:absolute after:inset-0 after:z-10 focus-visible:outline-none"
          >
            {title}
          </Link>
        </h3>
      </header>

      {/* 3. Content Region */}
      <div className="px-5 pb-4 flex flex-col gap-3.5 flex-1 justify-between">
        {description ? (
          <p className="text-sm text-neutral-dark/75 leading-relaxed line-clamp-2 text-pretty">
            {description}
          </p>
        ) : (
          <p className="text-sm text-neutral-dark/60 italic">
            Lari rutin mingguan komunitas Samarinda Hash House Harriers.
          </p>
        )}

        <div className="flex flex-col gap-2 pt-3 border-t border-tertiary-light-active/60 text-xs text-neutral-dark/85">
          <div className="flex items-center gap-2">
            <CalendarDaysIcon className="w-4 h-4 text-primary-normal shrink-0" />
            <span className="font-medium truncate">{schedule.fullDate}</span>
          </div>

          <div className="flex items-center gap-2">
            <ClockIcon className="w-4 h-4 text-secondary-bg shrink-0" />
            <span className="truncate lining-nums">{schedule.timeRange}</span>
          </div>

          <div className="flex items-center gap-2">
            <MapPinIcon className="w-4 h-4 text-primary-dark shrink-0" />
            <span className="truncate font-medium">
              {location || "Titik kumpul menyusul"}
            </span>
          </div>

          {(hasLimitedSlots || (isFinished && registered_count > 0)) && (
            <div className="flex items-center justify-between pt-1">
              {hasLimitedSlots ? (
                <span
                  className={`inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-0.5 rounded-full ${
                    remaining_quota <= 10
                      ? "bg-amber-100 text-amber-900"
                      : "bg-emerald-50 text-emerald-800"
                  }`}
                >
                  <UserGroupIcon className="w-3.5 h-3.5 shrink-0" />
                  {remaining_quota === 0
                    ? "Kuota Penuh"
                    : `Sisa ${remaining_quota} dari ${quota} slot`}
                </span>
              ) : (
                <span className="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-tertiary-light text-primary-darker">
                  <UserGroupIcon className="w-3.5 h-3.5 shrink-0" />
                  {registered_count} pelari bergabung
                </span>
              )}
            </div>
          )}
        </div>
      </div>

      {/* 4. Footer Region */}
      <footer className="px-5 pb-5 pt-1">
        <span
          className={`w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold transition-all shadow-xs ${
            isOngoing
              ? "bg-secondary-bg text-white group-hover:bg-secondary-bg-hover"
              : "bg-tertiary-light text-primary-darker border border-primary-normal/30 group-hover:bg-primary-normal group-hover:text-white group-hover:border-primary-normal"
          }`}
        >
          <span>{isOngoing ? "Daftar Run" : "Lihat Rekapan Run"}</span>
          <ArrowRightIcon className="w-4 h-4 transition-transform duration-300 group-hover:translate-x-1" />
        </span>
      </footer>
    </article>
  );
}
