// components/AlbumCard.jsx

import Link from "next/link"

export default function AlbumCard({ album }) {
    return (
        <div className="group flex flex-col overflow-hidden rounded-2xl bg-white border border-primary-normal/20 shadow-md hover:shadow-lg transition-shadow">
            <Link href={`/gallery/albums/${album.id}`} className="block overflow-hidden">
                {album.cover_image ? (
                    <img
                        src={album.cover_image}
                        alt={album.title}
                        className="w-full h-48 object-cover transition-transform duration-300 group-hover:scale-105"
                    />
                ) : (
                    <img
                        src="/assets/images/placeholder.png"
                        alt={album.title}
                        className="w-full h-48 object-cover transition-transform duration-300 group-hover:scale-105"
                    />
                )}
            </Link>

            <div className="p-4 flex flex-col flex-1 justify-between gap-2 bg-white">
                <Link href={`/gallery/albums/${album.id}`} className="block">
                    <h3 className="font-bold text-primary-darker group-hover:text-secondary-bg transition-colors line-clamp-1">{album.title}</h3>
                    <p className="text-sm text-neutral-dark/75 mt-0.5">
                        {album.galleries_count || 0} foto
                    </p>
                </Link>

                {album.gdrive_folder_url && (
                    <a
                        href={album.gdrive_folder_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1 text-secondary-bg text-xs font-semibold mt-1 hover:underline w-fit"
                    >
                        Buka Folder Drive &rarr;
                    </a>
                )}
            </div>
        </div>
    );
}