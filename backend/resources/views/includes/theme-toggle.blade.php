{{-- Dual Light Theme Switcher (Savanna Trail / Borneo Canopy) matching Frontend SH3 --}}
<button
    type="button"
    role="switch"
    onclick="if (window.toggleSh3Theme) { window.toggleSh3Theme(); } else { var cur = document.documentElement.getAttribute('data-theme') === 'canopy' ? 'savanna' : 'canopy'; document.documentElement.classList.remove('dark'); document.documentElement.setAttribute('data-theme', cur); localStorage.setItem('sh3-admin-theme', cur); localStorage.setItem('sh3-theme', cur); }"
    class="theme-pill-switch"
    title="Ganti tema warna (Savanna Trail / Borneo Canopy)"
    aria-label="Ganti tema warna antara Savanna Trail dan Borneo Canopy"
>
    <span class="theme-pill-opt theme-pill-savanna">
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M10 2a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 2zm0 13a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 15zm8-5a.75.75 0 01-.75.75h-1.5a.75.75 0 010-1.5h1.5A.75.75 0 0118 10zM5 10a.75.75 0 01-.75.75h-1.5a.75.75 0 010-1.5h1.5A.75.75 0 015 10zm10.657-5.657a.75.75 0 010 1.06l-1.06 1.061a.75.75 0 11-1.062-1.06l1.061-1.062a.75.75 0 011.06 0zm-9.193 9.192a.75.75 0 010 1.062l-1.06 1.06a.75.75 0 11-1.061-1.06l1.06-1.062a.75.75 0 011.061 0zm9.193 2.122a.75.75 0 01-1.06 0l-1.061-1.061a.75.75 0 111.06-1.06l1.061 1.06a.75.75 0 010 1.061zM6.464 6.464a.75.75 0 01-1.06 0l-1.06-1.06a.75.75 0 011.06-1.061l1.06 1.06a.75.75 0 010 1.061zM10 6.5a3.5 3.5 0 100 7 3.5 3.5 0 000-7z" clip-rule="evenodd" />
        </svg>
        <span class="{{ ($showLabels ?? true) ? 'hidden sm:inline' : 'hidden xl:inline' }}">Savanna</span>
    </span>

    <span class="theme-pill-opt theme-pill-canopy">
        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2C6.48 2 2 6.48 2 12c0 3.84 2.16 7.18 5.34 8.87.16-.9.44-2.02.94-3.14 1.25-2.8 3.52-5.06 6.32-6.31 1.12-.5 2.24-.78 3.14-.94C19.18 4.16 15.84 2 12 2z" />
            <path opacity="0.8" d="M20.5 7.5c-2.3 0-5.8 1.1-8.5 3.8-2.7 2.7-3.8 6.2-3.8 8.5 0 .7.1 1.4.3 2 1.1.7 2.4 1.2 3.8 1.2 2.3 0 5.8-1.1 8.5-3.8 2.7-2.7 3.8-6.2 3.8-8.5 0-.7-.1-1.4-.3-2-.7-.5-1.5-.9-2.3-1.1-.5-.1-1-.1-1.5-.1z" />
        </svg>
        <span class="{{ ($showLabels ?? true) ? 'hidden sm:inline' : 'hidden xl:inline' }}">Canopy</span>
    </span>
</button>

