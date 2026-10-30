

import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Dark / light mode toggle — class .dark di <html>, preferensi disimpan di localStorage.
// Script anti-FOUC di layout blade sudah memasang class sebelum paint.
window.toggleTheme = function () {
    const root = document.documentElement;
    const isDark = root.classList.toggle('dark');
    try {
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    } catch (e) { /* storage penuh/blocked — abaikan */ }
};

Alpine.start();
