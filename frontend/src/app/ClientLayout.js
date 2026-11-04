'use client';

import { AuthProvider } from "@/src/contexts/AuthContext";
import { ThemeProvider } from "@/src/contexts/ThemeContext";
import { usePathname } from "next/navigation";
import Navbar from "@/src/components/Navbar";
import Footer from "@/src/components/Footer";

export default function ClientLayout({ children }) {
    const pathname = usePathname() || '';
    const standaloneEvent = pathname.startsWith('/major-events/');
    return (
        <ThemeProvider>
            <AuthProvider>
                {!standaloneEvent && <Navbar />}
                {children}
                {!standaloneEvent && <Footer />}
            </AuthProvider>
        </ThemeProvider>
    );
}
