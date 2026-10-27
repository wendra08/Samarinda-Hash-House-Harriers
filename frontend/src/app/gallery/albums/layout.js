import { Suspense } from 'react';

export default function GalleryAlbumsLayout({ children }) {
    return <Suspense fallback={<p role="status" className="pt-32 text-center min-h-screen">Memuat album...</p>}>{children}</Suspense>;
}
