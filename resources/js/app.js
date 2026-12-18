import './bootstrap';

import Alpine from 'alpinejs';

const hasLivewire = Boolean(
    window.Livewire ||
    document.querySelector('[wire\\:id], script[data-update-uri], script[src*="livewire"]')
);

if (!hasLivewire) {
    window.Alpine = Alpine;
    Alpine.start();
}
