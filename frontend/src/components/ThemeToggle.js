"use client";

import { useTheme } from "@/src/contexts/ThemeContext";

export default function ThemeToggle({ isMobile = false, variant = "default" }) {
  const { theme, toggleTheme, mounted } = useTheme();

  const isCanopy = mounted && theme === "canopy";

  // Visual styling adapted for Major Event header vs Standard Navbar
  const baseClasses =
    variant === "major"
      ? "relative inline-flex items-center gap-1.5 p-1 rounded-full border border-[var(--line)] bg-[var(--paper-alt)] text-[var(--ink)] hover:border-[var(--brown)] transition-all cursor-pointer select-none"
      : "relative inline-flex items-center gap-1.5 p-1 rounded-full border border-primary-normal/30 bg-primary-light/70 hover:bg-primary-light text-primary-darker hover:border-primary-normal/60 transition-all cursor-pointer select-none shadow-2xs";

  return (
    <button
      type="button"
      role="switch"
      aria-checked={isCanopy}
      aria-label={`Tema aktif: ${
        isCanopy ? "Borneo Canopy (Hijau Rimba)" : "Savanna Trail (Krem Hangat)"
      }. Klik untuk mengganti tema.`}
      title={`Ganti tema: ${
        isCanopy ? "Ke Savanna Trail" : "Ke Borneo Canopy"
      }`}
      onClick={toggleTheme}
      className={`${baseClasses} ${isMobile ? "h-9 px-1.5" : "h-9 px-2"}`}
    >
      {/* Indicator Pill */}
      <div
        className={`flex items-center gap-1 text-[11px] font-bold tracking-tight rounded-full px-2 py-0.5 transition-colors ${
          !isCanopy
            ? "bg-[#c98520] text-white shadow-xs"
            : "text-neutral-dark/60 opacity-60 hover:opacity-100"
        }`}
      >
        {/* Sun / Warm Trail Icon */}
        <svg
          className="w-3.5 h-3.5 shrink-0"
          viewBox="0 0 20 20"
          fill="currentColor"
          aria-hidden="true"
        >
          <path
            fillRule="evenodd"
            d="M10 2a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 2zm0 13a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 15zm8-5a.75.75 0 01-.75.75h-1.5a.75.75 0 010-1.5h1.5A.75.75 0 0118 10zM5 10a.75.75 0 01-.75.75h-1.5a.75.75 0 010-1.5h1.5A.75.75 0 015 10zm10.657-5.657a.75.75 0 010 1.06l-1.06 1.061a.75.75 0 11-1.062-1.06l1.061-1.062a.75.75 0 011.06 0zm-9.193 9.192a.75.75 0 010 1.062l-1.06 1.06a.75.75 0 11-1.061-1.06l1.06-1.062a.75.75 0 011.061 0zm9.193 2.122a.75.75 0 01-1.06 0l-1.061-1.061a.75.75 0 111.06-1.06l1.061 1.06a.75.75 0 010 1.061zM6.464 6.464a.75.75 0 01-1.06 0l-1.06-1.06a.75.75 0 011.06-1.061l1.06 1.06a.75.75 0 010 1.061zM10 6.5a3.5 3.5 0 100 7 3.5 3.5 0 000-7z"
            clipRule="evenodd"
          />
        </svg>
        {!isMobile && <span className="hidden xl:inline">Savanna</span>}
      </div>

      <div
        className={`flex items-center gap-1 text-[11px] font-bold tracking-tight rounded-full px-2 py-0.5 transition-colors ${
          isCanopy
            ? "bg-[#1f6f54] text-white shadow-xs"
            : "text-neutral-dark/60 opacity-60 hover:opacity-100"
        }`}
      >
        {/* Leaf / Canopy Icon */}
        <svg
          className="w-3.5 h-3.5 shrink-0"
          viewBox="0 0 24 24"
          fill="currentColor"
          aria-hidden="true"
        >
          <path d="M12 2C6.48 2 2 6.48 2 12c0 3.84 2.16 7.18 5.34 8.87.16-.9.44-2.02.94-3.14 1.25-2.8 3.52-5.06 6.32-6.31 1.12-.5 2.24-.78 3.14-.94C19.18 4.16 15.84 2 12 2z" />
          <path
            opacity="0.8"
            d="M20.5 7.5c-2.3 0-5.8 1.1-8.5 3.8-2.7 2.7-3.8 6.2-3.8 8.5 0 .7.1 1.4.3 2 1.1.7 2.4 1.2 3.8 1.2 2.3 0 5.8-1.1 8.5-3.8 2.7-2.7 3.8-6.2 3.8-8.5 0-.7-.1-1.4-.3-2-.7-.5-1.5-.9-2.3-1.1-.5-.1-1-.1-1.5-.1z"
          />
        </svg>
        {!isMobile && <span className="hidden xl:inline">Canopy</span>}
      </div>
    </button>
  );
}

