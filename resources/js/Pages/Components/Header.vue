<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useTema } from '../../composables/useTema.js'
import AvatarNama from './AvatarNama.vue'

const props = defineProps({
    user: {
        type: Object,
        default: null,
    },

    notifications: {
        type: Array,
        default: () => [],
    },

    unreadCount: {
        type: Number,
        default: 0,
    },

    notificationsReadUrl: {
        type: String,
        default: '/pka/notifications/read',
    },
})

const notificationOpen = ref(false)
const profilOpen = ref(false)

// PKA & Admin: profil berada dalam Tetapan
const urlProfil = computed(() => ['admin', 'pegawai_keselamatan_aras'].includes(props.user?.role) ? '/tetapan?seksyen=profil' : '/profile')
const peranan = computed(() => (props.user?.role ?? '').replaceAll('_', ' '))
const namaRingkas = computed(() => (props.user?.name ?? '').split(/\s+(?:bin|binti|bt|bte|a\/l|a\/p)\s+/i)[0])
const { gelap, tukar: tukarTema } = useTema()

const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    ?.getAttribute('content')

const markNotificationsRead = () => {
    const form = document.createElement('form')

    form.method = 'POST'
    form.action = props.notificationsReadUrl

    const csrf = document.createElement('input')
    csrf.type = 'hidden'
    csrf.name = '_token'
    csrf.value = csrfToken ?? ''

    form.appendChild(csrf)

    document.body.appendChild(form)
    form.submit()
}

// Log keluar: POST biasa (halaman log masuk bukan halaman Inertia)
const logKeluar = () => {
    const form = document.createElement('form')
    form.method = 'POST'
    form.action = '/logout'
    const csrf = document.createElement('input')
    csrf.type = 'hidden'
    csrf.name = '_token'
    csrf.value = csrfToken ?? ''
    form.appendChild(csrf)
    document.body.appendChild(form)
    form.submit()
}

const notificationUrl = (notification) => {
    return notification?.data?.url ?? '#'
}

const notificationTitle = (notification) => {
    return notification?.data?.tajuk ?? 'Pemberitahuan'
}

const notificationMessage = (notification) => {
    return notification?.data?.mesej ?? ''
}

const notificationTime = (notification) => {
    return notification?.created_at_human ?? ''
}
</script>


<template>

    <header class="hidden md:flex  w-full pt-6 px-8 pb-4 justify-end items-center gap-3 z-20 font-['Poppins']">


        <!-- version tab -->
        <!--
        <div class="flex items-center p-1 bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/[.06] rounded-xl gap-1 space-x-4">

            <label class="cursor-pointer">
                <input type="radio" name="version" value="v1" class="peer sr-only" checked>
                <span
                    class="block px-6 py-2 text-xs font-semibold rounded-lg text-gray-500 dark:text-[#8F8AA8] transition-all
                     peer-checked:bg-white peer-checked:text-purple-700 peer-checked:shadow-lg peer-checked:border-gray-200 peer-checked:border">
                    V1
                </span>
            </label>

            <label class="cursor-pointer">
                <input type="radio" name="version" value="v2" class="peer sr-only">
                <span
                    class="block px-6 py-2 text-xs font-semibold rounded-lg text-gray-500 dark:text-[#8F8AA8] transition-all
                     peer-checked:bg-white peer-checked:text-purple-700 peer-checked:shadow-lg peer-checked:border-gray-200 peer-checked:border">
                    V2
                </span>
            </label>



        </div> -->

        <!-- NOTIFICATION -->

        <div class="relative">

            <button @click="notificationOpen = !notificationOpen" title="Notifikasi"
                class="relative p-2.5 text-gray-600 dark:text-[#C9C4DE] bg-white dark:bg-[#1A1826] shadow-sm border border-gray-200 dark:border-white/[.06] transition-all rounded-xl hover:bg-purple-50 dark:hover:bg-white/10 hover:text-purple-700 dark:hover:text-[#C4B5FD] focus:outline-none">

                <!-- Bell -->

                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>


                <!-- Unread Badge -->

                <span v-if="unreadCount > 0"
                    class="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-[10px] font-extrabold text-white shadow-md ring-2 ring-white dark:ring-white/[.06] animate-pulse">
                    {{ unreadCount }}
                </span>

            </button>


            <!-- Dropdown -->

            <div v-if="notificationOpen" @click.self="notificationOpen = false" class="fixed inset-0 z-40"></div>


            <div v-if="notificationOpen"
                class="absolute right-0 mt-3 w-80 bg-white dark:bg-[#1A1826] rounded-2xl shadow-2xl border border-gray-200 dark:border-white/[.06] z-50 overflow-hidden">

                <!-- Header -->

                <div class="p-4 bg-purple-900 text-white flex items-center justify-between">

                    <div class="flex items-center gap-2">

                        <svg class="w-4 h-4 text-purple-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5" />
                        </svg>

                        <h4 class="text-xs font-bold uppercase tracking-wider">
                            Notifikasi Sistem
                        </h4>

                    </div>


                    <!-- Mark Read -->

                    <button v-if="unreadCount > 0" type="button" @click="markNotificationsRead"
                        class="text-[10px] bg-white/10 hover:bg-white/20 text-purple-100 px-2.5 py-1 rounded-full transition font-semibold"
                        title="Tandakan semua telah dibaca">

                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>

                    </button>

                </div>


                <!-- Notifications -->

                <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">

                    <template v-if="notifications.length > 0">

                        <a v-for="notification in notifications" :key="notification.id"
                            :href="notificationUrl(notification)"
                            class="block p-3.5 hover:bg-purple-50/50 transition-colors" :class="notification.unread
                                ? 'bg-purple-50/30 font-semibold'
                                : 'opacity-70'">

                            <div class="flex items-start justify-between gap-2">

                                <p class="text-xs text-gray-900 dark:text-[#EEEBFA]">
                                    {{ notificationTitle(notification) }}
                                </p>

                                <span class="text-[9px] text-gray-400 dark:text-[#8F8AA8] font-medium whitespace-nowrap">
                                    {{ notificationTime(notification) }}
                                </span>

                            </div>

                            <p class="text-xs text-gray-500 dark:text-[#8F8AA8] mt-1 leading-snug">
                                {{ notificationMessage(notification) }}
                            </p>

                        </a>

                    </template>


                    <!-- Empty -->

                    <div v-else class="text-center py-8">

                        <svg class="w-8 h-8 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5" />
                        </svg>

                        <p class="text-xs text-gray-400 dark:text-[#8F8AA8] font-medium">
                            Tiada notifikasi baharu.
                        </p>

                    </div>

                </div>

            </div>

        </div>



        <!-- Tukar tema cerah / gelap -->
        <button type="button" @click="tukarTema" :aria-label="gelap ? 'Tukar ke mod cerah' : 'Tukar ke mod gelap'"
            :title="gelap ? 'Mod cerah' : 'Mod gelap'"
            class="p-2.5 text-gray-600 dark:text-[#C9C4DE] bg-white dark:bg-[#1A1826] shadow-sm border border-gray-200 dark:border-white/[.06] transition-all rounded-xl hover:bg-purple-50 dark:hover:bg-white/10 hover:text-purple-700 dark:hover:text-[#C4B5FD] focus:outline-none">
            <!-- Bulan (mod cerah sekarang) -->
            <svg v-if="!gelap" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
            </svg>
            <!-- Matahari (mod gelap sekarang) -->
            <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="4" />
                <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
            </svg>
        </button>

        <!-- Peranan (pil) -->
        <span class="pil-header pil-peranan capitalize">
            <span class="size-1.5 rounded-full bg-purple-600 dark:bg-[#C4B5FD]" aria-hidden="true"></span>{{ peranan }}
        </span>

        <!-- Nama (pil) -->
        <span class="pil-header pil-nama" :title="user?.name">{{ user?.name }}</span>

        <!-- PROFIL: butang + menu (Edit profil, Log keluar) -->
        <div class="relative" @keydown.esc="profilOpen = false">
            <button type="button" @click="profilOpen = !profilOpen" :aria-expanded="profilOpen" aria-haspopup="menu" aria-label="Menu profil"
                class="profil-butang group" :class="{ buka: profilOpen }">
                <AvatarNama :nama="user?.name ?? ''" :seed="user?.avatar || user?.id" saiz="sm" />
            </button>

            <div v-if="profilOpen" class="fixed inset-0 z-40" @click="profilOpen = false"></div>

            <Transition name="menu-profil">
                <div v-if="profilOpen" class="menu-profil" role="menu">
                    <!-- Kad identiti -->
                    <div class="flex items-center gap-3 px-3 pb-3 pt-2">
                        <AvatarNama :nama="user?.name ?? ''" :seed="user?.avatar || user?.id" saiz="md" />
                        <div class="min-w-0">
                            <p class="truncate text-[14px] font-semibold leading-tight text-gray-900 dark:text-[#EEEBFA]">{{ user?.name }}</p>
                            <p class="mt-0.5 truncate text-[12px] text-gray-500 dark:text-[#8F8AA8]">{{ user?.email }}</p>
                            <span class="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-2 py-0.5 text-[11px] font-medium capitalize text-purple-700 dark:bg-white/10 dark:text-[#C4B5FD]">
                                <span class="size-1.5 rounded-full bg-purple-600 dark:bg-[#C4B5FD]"></span>{{ peranan }}
                            </span>
                        </div>
                    </div>

                    <div class="menu-profil-garis"></div>

                    <Link :href="urlProfil" role="menuitem" class="menu-profil-item" @click="profilOpen = false">
                        <span class="menu-profil-ikon">
                            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                        </span>
                        <span class="flex-1">
                            <span class="block text-[14px] font-medium">Edit profil</span>
                            <span class="block text-[11px] text-gray-500 dark:text-[#8F8AA8]">Maklumat diri dan kata laluan</span>
                        </span>
                        <svg class="menu-profil-panah" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </Link>

                    <button type="button" role="menuitem" class="menu-profil-item keluar" @click="logKeluar">
                        <span class="menu-profil-ikon">
                            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                        </span>
                        <span class="flex-1 text-left text-[14px] font-medium">Log keluar</span>
                    </button>
                </div>
            </Transition>
        </div>

    </header>

</template>


<style scoped>
.profil-butang {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 12px 6px 6px;
    border-radius: 14px;
    background: rgba(255, 255, 255, .7);
    -webkit-backdrop-filter: blur(20px) saturate(180%);
    backdrop-filter: blur(20px) saturate(180%);
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .07), 0 1px 2px rgba(28, 26, 34, .05);
    transition: transform 150ms ease-out, box-shadow 200ms ease, background-color 200ms ease;
}

.profil-butang:hover,
.profil-butang.buka {
    background: #fff;
    box-shadow: inset 0 0 0 1px rgba(122, 63, 209, .25), 0 8px 20px -14px rgba(60, 35, 130, .45);
}

.profil-butang:active {
    transform: scale(.97);
}

.profil-butang:focus-visible {
    outline: 2px solid #7A3FD1;
    outline-offset: 2px;
}

.profil-chevron {
    width: 16px;
    height: 16px;
    color: #9A95A3;
    transition: transform 300ms cubic-bezier(.2, 0, 0, 1), color 200ms ease;
}

.profil-butang.buka .profil-chevron {
    transform: rotate(180deg);
    color: #7A3FD1;
}

/* Menu: lut sinar, terbit dari butang (kanan atas) */
.menu-profil {
    position: absolute;
    right: 0;
    top: calc(100% + 10px);
    z-index: 50;
    width: 300px;
    padding: 8px;
    border-radius: 20px;
    background: rgba(255, 255, 255, .86);
    -webkit-backdrop-filter: blur(30px) saturate(180%);
    backdrop-filter: blur(30px) saturate(180%);
    box-shadow: 0 0 0 .5px rgba(0, 0, 0, .1), 0 20px 44px -18px rgba(60, 35, 130, .45);
    transform-origin: top right;
}

.menu-profil-garis {
    height: 1px;
    margin: 2px 8px 6px;
    background: rgba(60, 60, 67, .12);
}

.menu-profil-item {
    display: flex;
    width: 100%;
    align-items: center;
    gap: 12px;
    min-height: 52px;
    padding: 6px 10px;
    border-radius: 14px;
    color: #1C1A22;
    transition: background-color 150ms ease, transform 150ms ease-out;
}

.menu-profil-item:hover {
    background: rgba(122, 63, 209, .08);
}

.menu-profil-item:active {
    transform: scale(.98);
}

.menu-profil-item:focus-visible {
    outline: 2px solid #7A3FD1;
    outline-offset: -2px;
}

.menu-profil-ikon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    border-radius: 12px;
    background: rgba(122, 63, 209, .1);
    color: #7A3FD1;
}

.menu-profil-ikon svg {
    width: 20px;
    height: 20px;
}

.menu-profil-panah {
    width: 16px;
    height: 16px;
    color: #B9B4C4;
    transition: transform 200ms cubic-bezier(.2, 0, 0, 1), color 200ms ease;
}

.menu-profil-item:hover .menu-profil-panah {
    transform: translateX(2px);
    color: #7A3FD1;
}

.menu-profil-item.keluar {
    color: #B42318;
}

.menu-profil-item.keluar:hover {
    background: rgba(180, 35, 24, .08);
}

.menu-profil-item.keluar .menu-profil-ikon {
    background: rgba(180, 35, 24, .1);
    color: #B42318;
}

.menu-profil-enter-active {
    transition: opacity 200ms cubic-bezier(.2, 0, 0, 1), transform 220ms cubic-bezier(.2, 0, 0, 1);
}

.menu-profil-leave-active {
    transition: opacity 130ms ease-in, transform 130ms ease-in;
}

.menu-profil-enter-from,
.menu-profil-leave-to {
    opacity: 0;
    transform: scale(.94) translateY(-4px);
}

:global(.dark) .profil-butang {
    background: #1A1826;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .06);
}

:global(.dark) .menu-profil {
    background: rgba(30, 28, 44, .9);
    box-shadow: 0 0 0 .5px rgba(255, 255, 255, .1), 0 20px 44px -18px rgba(0, 0, 0, .7);
}

:global(.dark) .menu-profil-item {
    color: #EEEBFA;
}

:global(.dark) .menu-profil-item.keluar {
    color: #FCA5A5;
}

:global(.dark) .menu-profil-garis {
    background: rgba(255, 255, 255, .1);
}

@media (prefers-reduced-motion: reduce) {
    .profil-chevron,
    .menu-profil-panah,
    .menu-profil-enter-active,
    .menu-profil-leave-active {
        transition: opacity 120ms ease;
    }

    .menu-profil-enter-from,
    .menu-profil-leave-to {
        transform: none;
    }
}

@media (prefers-reduced-transparency: reduce) {
    .menu-profil,
    .profil-butang {
        background: #fff;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }
}

.pil-header {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 42px;
    padding: 0 16px;
    border-radius: 12px;
    background: #fff;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .08), 0 1px 2px rgba(28, 26, 34, .05);
}

.pil-peranan {
    color: #7A3FD1;
    box-shadow: inset 0 0 0 1px rgba(122, 63, 209, .18), 0 1px 2px rgba(28, 26, 34, .05);
}

.pil-nama {
    max-width: 320px;
    overflow: hidden;
    text-overflow: ellipsis;
    color: #1C1A22;
}

:global(.dark) .pil-header {
    background: #1A1826;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .06);
}

:global(.dark) .pil-peranan {
    color: #C4B5FD;
}

:global(.dark) .pil-nama {
    color: #EEEBFA;
}

.profil-butang {
    padding: 5px 10px 5px 5px;
}

.pil-nama {
    max-width: none;
    overflow: visible;
    text-overflow: clip;
}

.profil-butang {
    padding: 4px;
    border-radius: 999px;
}
</style>
