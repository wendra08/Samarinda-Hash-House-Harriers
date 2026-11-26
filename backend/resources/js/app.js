import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import './bootstrap';
import './notification-bell';
import './theme';

window.Alpine = Alpine;

Livewire.start();

function runDashboardAnimations() {
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const counters = document.querySelectorAll('[data-countup]');

    counters.forEach((el) => {
        if (el.dataset.counted === '1') return;
        el.dataset.counted = '1';

        const target = Number(el.dataset.countup || 0);
        const prefix = el.dataset.prefix || '';
        const suffix = el.dataset.suffix || '';
        const formatNum = (n) => prefix + Math.round(n).toLocaleString('id-ID') + suffix;

        if (prefersReduced || !Number.isFinite(target) || target === 0) {
            el.textContent = formatNum(Number.isFinite(target) ? target : 0);
            return;
        }

        const duration = 1150;
        const startTime = performance.now();
        el.textContent = formatNum(0);

        const step = (now) => {
            const elapsed = Math.min(1, (now - startTime) / duration);
            // Smooth easeOutExpo curve (matches Framer Motion spring/count-up feel)
            const eased = elapsed === 1 ? 1 : 1 - Math.pow(2, -10 * elapsed);
            el.textContent = formatNum(target * eased);
            if (elapsed < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = formatNum(target);
            }
        };

        requestAnimationFrame(step);
    });

    const rings = document.querySelectorAll('[data-ring-offset]');
    rings.forEach((circle) => {
        const targetOffset = circle.dataset.ringOffset;
        if (targetOffset !== undefined) {
            requestAnimationFrame(() => {
                circle.style.strokeDashoffset = targetOffset;
            });
        }
    });
}

function scheduleDashboardAnimations() {
    const splash = document.getElementById('admin-login-splash');
    if (splash) {
        let ran = false;
        const trigger = () => {
            if (ran) return;
            ran = true;
            runDashboardAnimations();
        };
        window.addEventListener('sh3:splash-complete', trigger, { once: true });
        setTimeout(trigger, 2100);
    } else {
        runDashboardAnimations();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scheduleDashboardAnimations);
} else {
    scheduleDashboardAnimations();
}

document.addEventListener('livewire:navigated', () => {
    runDashboardAnimations();
});

document.addEventListener('keydown', (event) => {
    const target = event.target;
    const isTyping = target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.isContentEditable);

    if (event.key === '/' && !isTyping && !event.ctrlKey && !event.metaKey && !event.altKey) {
        const search = document.querySelector('[id^=admin-list-search-]');
        if (search) {
            event.preventDefault();
            search.focus();
        }
    }
});
