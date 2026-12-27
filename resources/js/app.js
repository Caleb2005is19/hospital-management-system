import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),
    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        try {
            localStorage.setItem('lifecare-theme', this.dark ? 'dark' : 'light');
        } catch (e) {}
    },
});

Alpine.store('sidebar', {
    collapsed: (() => {
        try {
            return localStorage.getItem('lifecare-sidebar') === 'collapsed';
        } catch (e) {
            return false;
        }
    })(),
    mobileOpen: false,
    toggleCollapse() {
        this.collapsed = !this.collapsed;
        try {
            localStorage.setItem('lifecare-sidebar', this.collapsed ? 'collapsed' : 'expanded');
        } catch (e) {}
    },
    openMobile() {
        this.mobileOpen = true;
    },
    closeMobile() {
        this.mobileOpen = false;
    },
});

Alpine.start();
