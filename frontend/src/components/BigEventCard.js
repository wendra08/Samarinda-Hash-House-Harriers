import Image from "next/image"
import Link from "next/link"
import { concateDate } from "@/src/lib/utils";

export default function BigEventCard({
  id,        // ← tambah prop id
  title,
  start_date,
  end_date,
  category,
  img,
  status
}) {

  const isOngoing = ["publish", "ongoing"].includes(status) && new Date(end_date) >= new Date()

  return (
    <div className="flex flex-col md:flex-row flex-1 shrink-0 items-center bg-tertiary-light border border-primary-normal/30 shadow-sm hover:shadow-xl transition-all h-full w-full max-w-3xl rounded-2xl overflow-hidden">
      <Link href={`/major-events/${id}`} target="_blank" rel="noopener noreferrer" className="w-full md:w-1/2 shrink-0 h-full" aria-label={`Lihat ${title} (tab baru)`}>
      <Image
        src={img || "/assets/images/placeholder.png"}
        alt={title}
        width={250}
        height={250}
        unoptimized={true}
        className="w-full object-cover md:rounded-l-2xl h-full overflow-hidden"
      />
      </Link>
      <div className="flex flex-col gap-4 justify-between h-full p-8">

        <Link href={`/major-events/${id}`} target="_blank" rel="noopener noreferrer" className="text-2xl font-bold font-display text-primary-darker hover:text-secondary-dark transition-colors">{title}</Link>
        <div className="text-base text-neutral-dark/80">{concateDate(start_date, end_date)}</div>
        <div className="text-sm font-bold uppercase tracking-wider text-primary-dark">{category}</div>
        <Link
          href={`/major-events/${id}`}
          target="_blank"
          rel="noopener noreferrer"
          className={`text-white text-center px-5 py-2.5 font-semibold transition-colors font-display shadow-md rounded-xl
              ${isOngoing ? "bg-primary-bg hover:bg-primary-bg-hover active:bg-primary-bg-active" : "bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-400  "}`}
        >
          {isOngoing ? "Daftar" : "Detail"}
        </Link>
      </div>
    </div>
  )
}
