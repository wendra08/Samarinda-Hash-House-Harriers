const ADMIN_THEME_KEY = 'sh3-admin-theme';
const SHARED_THEME_KEY = 'sh3-theme';

function normalizeTheme(value) {
    return value === 'canopy' ? 'canopy' : 'savanna';
}

export function getActiveTheme() {
    const stored = localStorage.getItem(ADMIN_THEME_KEY) || localStorage.getItem(SHARED_THEME_KEY);
    return normalizeTheme(stored);
}

export function applySh3Theme(theme) {
    const normalized = normalizeTheme(theme);
    document.documentElement.classList.remove('dark');
    document.documentElement.setAttribute('data-theme', normalized);
    localStorage.setItem(ADMIN_THEME_KEY, normalized);
    localStorage.setItem(SHARED_THEME_KEY, normalized);
    window.dispatchEvent(new CustomEvent('sh3-theme-changed', { detail: { theme: normalized } }));
    return normalized;
}

export function toggleSh3Theme() {
    const current = document.documentElement.getAttribute('data-theme') === 'canopy' ? 'canopy' : 'savanna';
    return applySh3Theme(current === 'savanna' ? 'canopy' : 'savanna');
}

// Expose globally so standalone pages and inline handlers can invoke it cleanly
window.applySh3Theme = applySh3Theme;
window.toggleSh3Theme = toggleSh3Theme;

// Initialize immediately on module load
applySh3Theme(getActiveTheme());

document.addEventListener('alpine:init', () => {
    Alpine.data('themeToggle', () => ({
        theme: getActiveTheme(),

        get isCanopy() {
            return this.theme === 'canopy';
        },

        init() {
            this.theme = document.documentElement.getAttribute('data-theme') === 'canopy' ? 'canopy' : 'savanna';
            window.addEventListener('sh3-theme-changed', (e) => {
                if (e.detail && e.detail.theme) {
                    this.theme = e.detail.theme;
                }
            });
        },

        toggle() {
            this.theme = toggleSh3Theme();
        },
    }));
});
