import './bootstrap';
import Alpine from 'alpinejs';
import { library, dom } from '@fortawesome/fontawesome-svg-core'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import {
    faHouse, faFile, faUser, faCalendarDays, faFileLines, faFilePen, faBell, faStopwatch,
    faBuilding, faBullseye, faTriangleExclamation, faCircleCheck, faCheck, faArrowRightFromBracket, faLocationDot, faArrowRight, faChevronRight, faAnglesRight, faClock, faTrashCan,
} from '@fortawesome/free-solid-svg-icons'

window.Alpine = Alpine;
Alpine.start();

// ---- Font Awesome ----
// Daftar hanya ikon yang dipakai supaya bundle kecil. Tambah di sini (dan dalam import di atas) bila perlukan ikon baru.
library.add(
    faHouse, faFile, faUser, faCalendarDays, faFileLines, faFilePen, faBell, faStopwatch,
    faBuilding, faBullseye, faTriangleExclamation, faCircleCheck, faCheck, faArrowRightFromBracket, faLocationDot, faArrowRight, faChevronRight, faAnglesRight, faClock, faTrashCan,
);

// Page Blade: tukar <i class="fa-solid fa-house"> jadi SVG secara automatik.
dom.watch();

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import IslandNotifikasi from './Pages/Components/IslandNotifikasi.vue';
import IslandTindakan from './Pages/Components/IslandTindakan.vue';
import ModalSahkan from './Pages/Components/ModalSahkan.vue';
import LoadingGlobal from './Pages/Components/LoadingGlobal.vue';


// Hanya jalankan Inertia pada page Vue (ada #app). Page Blade lama guna Alpine sahaja.
if (document.getElementById('app')) createInertiaApp({
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue')
        ),

    // Bar ungu nipis di atas, hanya bila halaman ambil lebih 250ms
    progress: { delay: 250, color: '#7e22ce', showSpinner: false },

    setup({ el, App, props, plugin }) {
        createApp({
            // IslandNotifikasi: popup notifikasi gaya Dynamic Island (Pegawai Bertugas di telefon sahaja)
            // ModalSahkan: pengganti confirm()/alert() pelayar (lihat composables/useSahkan.js)
            render: () => [h(App, props), h(LoadingGlobal), h(IslandNotifikasi), h(IslandTindakan), h(ModalSahkan)],
        })
            .use(plugin)
            .component('font-awesome-icon', FontAwesomeIcon)
            .mount(el);
    },
});
