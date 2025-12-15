import './bootstrap';

import '../css/app.css';


import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();


document.addEventListener('DOMContentLoaded', () => {
    const wrapper = document.querySelector('[data-pagination]');
    if (!wrapper) return;

    const isMobile = window.matchMedia('(max-width: 640px)').matches;

    if (isMobile) {
        wrapper.dataset.eachSide = 0;
    } else {
        wrapper.dataset.eachSide = 2;
    }
});
