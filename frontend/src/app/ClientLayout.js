'use client';

import { AuthProvider } from "@/src/contexts/AuthContext";
import { usePathname } from "next/navigation";
import Navbar from "@/src/components/Navbar";
import Footer from "@/src/components/Footer";

export default function ClientLayout({ children }) {
    const standaloneEvent = usePathname().startsWith('/major-events/');
    return (
        <AuthProvider>
            {!standaloneEvent && <Navbar />}
            {children}
            {!standaloneEvent && <Footer />}
        </AuthProvider>
    );
}
