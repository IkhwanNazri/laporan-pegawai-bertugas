import './bootstrap';
import Alpine from 'alpinejs';
import '@fontsource-variable/plus-jakarta-sans'; // font paparan mobile (class font-jakarta)
import { library, dom } from '@fortawesome/fontawesome-svg-core'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import {
    faHouse, faFile, faUser, faCalendarDays, faFileLines, faFilePen, faBell, faStopwatch,
    faBuilding, faBullseye, faTriangleExclamation, faCircleCheck, faCheck, faArrowRightFromBracket, faLocationDot, faArrowRight, faChevronRight, faAnglesRight, faClock,
} from '@fortawesome/free-solid-svg-icons'

window.Alpine = Alpine;
Alpine.start();

// ---- Font Awesome ----
// Daftar hanya ikon yang dipakai supaya bundle kecil. Tambah di sini (dan dalam import di atas) bila perlukan ikon baru.
library.add(
    faHouse, faFile, faUser, faCalendarDays, faFileLines, faFilePen, faBell, faStopwatch,
    faBuilding, faBullseye, faTriangleExclamation, faCircleCheck, faCheck, faArrowRightFromBracket, faLocationDot, faArrowRight, faChevronRight, faAnglesRight, faClock,
);

// Page Blade: tukar <i class="fa-solid fa-house"> jadi SVG secara automatik.
dom.watch();

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';


// Hanya jalankan Inertia pada page Vue (ada #app). Page Blade lama guna Alpine sahaja.
if (document.getElementById('app')) createInertiaApp({
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue')
        ),

    setup({ el, App, props, plugin }) {
        createApp({
            render: () => h(App, props),
        })
            .use(plugin)
            .component('font-awesome-icon', FontAwesomeIcon)
            .mount(el);
    },
});
