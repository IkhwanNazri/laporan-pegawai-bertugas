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


            <!-- Panel notifikasi -->
            <div v-if="notificationOpen" @click.self="notificationOpen = false" class="fixed inset-0 z-40"></div>

            <Transition name="notif">
                <div v-if="notificationOpen" class="notif-panel absolute right-0 top-[calc(100%+10px)] z-50 w-[340px]"
                    role="dialog" aria-label="Notifikasi">
                    <header class="flex items-center justify-between gap-3 px-4 pb-2 pt-3.5">
                        <div>
                            <h4 class=" flex gap-1.5 text-[15px] font-semibold tracking-[-0.01em] text-[#1C1A22] dark:text-[#EEEBFA]"><span><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                            </span>Notifikasi</h4>


                            <p class="text-[12px] text-[#6B6675] dark:text-[#8F8AA8]">

                                {{ unreadCount > 0 ? `${unreadCount} belum dibaca` : 'Semua telah dibaca' }}</p>
                        </div>
                        <button v-if="unreadCount > 0" type="button" @click="markNotificationsRead"
                            class="h-8 rounded-full px-3 text-[12px] font-medium text-[#7A3FD1] hover:bg-[#F3EEFC] dark:text-[#C4B5FD] dark:hover:bg-white/10">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                </svg>
                            Tanda semua dibaca
                        </button>
                    </header>

                    <ul v-if="notifications.length > 0" class="notif-senarai max-h-[22rem] overflow-y-auto px-1.5 pb-1.5">
                        <li v-for="notification in notifications" :key="notification.id">
                            <a :href="notificationUrl(notification)" class="notif-baris" :class="{ baru: notification.unread }">
                                <span class="notif-titik" aria-hidden="true"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-3">
                                        <span class="notif-tajuk truncate">{{ notificationTitle(notification) }}</span>
                                        <span class="shrink-0 text-[11px] tabular-nums text-[#9A95A3]">{{ notificationTime(notification) }}</span>
                                    </span>
                                    <span class="notif-mesej">{{ notificationMessage(notification) }}</span>
                                </span>
                            </a>
                        </li>
                    </ul>

                    <div v-else class="flex flex-col items-center px-6 pb-7 pt-5 text-center">
                        <span class="grid h-12 w-12 place-items-center rounded-full bg-[#F3EEFC] text-[#7A3FD1] dark:bg-white/10 dark:text-[#C4B5FD]">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                            </svg>
                        </span>
                        <p class="mt-3 text-[14px] font-medium text-[#1C1A22] dark:text-[#EEEBFA]">Tiada notifikasi</p>
                        <p class="mt-0.5 text-[12px] text-[#6B6675] dark:text-[#8F8AA8]">Notifikasi baharu akan dipaparkan di sini.</p>
                    </div>
                </div>
            </Transition>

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
/* ---------- Panel notifikasi ---------- */
.notif-panel {
    border-radius: 20px; background: #fff; transform-origin: top right;
    box-shadow: 0 0 0 1px rgba(0, 0, 0, .06), 0 2px 4px rgba(28, 26, 34, .04), 0 24px 48px -24px rgba(60, 35, 130, .35);
}
.dark .notif-panel { background: #1A1826; box-shadow: 0 0 0 1px rgba(255, 255, 255, .08), 0 24px 48px -24px rgba(0, 0, 0, .6); }
/* radius baris 14 = 20 - padding 6 (sepusat) */
.notif-baris {
    display: flex; gap: 10px; padding: 10px 10px 10px 8px; border-radius: 14px;
    transition: background-color .15s ease;
}
.notif-baris:hover { background: #F7F5FB; }
.dark .notif-baris:hover { background: rgba(255, 255, 255, .05); }
.notif-baris:focus-visible { outline: 2px solid #7A3FD1; outline-offset: -2px; }
.notif-titik { width: 8px; height: 8px; margin-top: 5px; flex-shrink: 0; border-radius: 999px; background: transparent; }
.notif-baris.baru .notif-titik { background: #7A3FD1; }
.notif-tajuk { font-size: 13px; font-weight: 500; color: #3A3546; }
.notif-baris.baru .notif-tajuk { font-weight: 600; color: #1C1A22; }
.dark .notif-tajuk { color: #C9C4DE; }
.dark .notif-baris.baru .notif-tajuk { color: #EEEBFA; }
.notif-mesej {
    display: -webkit-box; margin-top: 1px; overflow: hidden; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
    font-size: 12px; line-height: 1.4; color: #6B6675;
}

.notif-enter-active, .notif-leave-active { transition: opacity .18s cubic-bezier(.2, 0, 0, 1), transform .18s cubic-bezier(.2, 0, 0, 1); }
.notif-leave-active { transition-duration: .12s; }
.notif-enter-from, .notif-leave-to { opacity: 0; transform: translateY(-4px) scale(.97); }
@media (prefers-reduced-motion: reduce) {
    .notif-enter-active, .notif-leave-active, .notif-baris { transition: none; }
}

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
