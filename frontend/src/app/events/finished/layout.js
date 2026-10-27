import { Suspense } from 'react';

export default function FinishedEventLayout({ children }) {
    return <Suspense fallback={<p role="status" className="pt-32 text-center min-h-screen">Memuat detail event...</p>}>{children}</Suspense>;
}
