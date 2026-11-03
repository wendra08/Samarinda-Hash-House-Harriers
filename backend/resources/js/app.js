import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import './bootstrap';
import './notification-bell';
import './theme';

window.Alpine = Alpine;

Livewire.start();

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
