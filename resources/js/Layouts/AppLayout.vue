<script setup>
import { computed, onMounted, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import Sidebar from '../Pages/Components/Sidebar.vue'
import Header from '../Pages/Components/Header.vue'
import MobileBottomNav from '../Pages/Components/MobileBottomNav.vue'
import HiasanBawah from '../Pages/Components/HiasanBawah.vue'

defineProps({
    title: { type: String, default: '' },
})

const page = usePage()
const user = computed(() => page.props.auth?.user)
const flash = computed(() => page.props.flash ?? {})

// Amaran kata laluan (dikongsi oleh HandleInertiaRequests): sementara / hampir / sudah tamat
const kataLaluan = computed(() => page.props.kataLaluan)
const mesejKataLaluan = computed(() => {
    const k = kataLaluan.value
    if (!k) return ''
    if (k.sementara) return 'Anda menggunakan kata laluan sementara.'
    if (k.baki < 0) return 'Kata laluan anda telah tamat tempoh.'
    if (k.dijana) return `Anda menggunakan kata laluan yang dijana sistem. Sila tukar kepada kata laluan anda sendiri sebelum ${k.tamat} (${k.baki} hari lagi).`
    return k.baki === 0 ? 'Kata laluan anda tamat hari ini.' : `Kata laluan anda akan tamat dalam ${k.baki} hari.`
})
const diProfil = computed(() => page.url.startsWith('/profile'))

// Butang X pada kad: sembunyi sehingga log masuk seterusnya
const kunciKad = () => `amaran-kata-laluan-kad:${kataLaluan.value?.tamat ?? ''}`
const kadDitutup = ref((() => {
    try { return sessionStorage.getItem(kunciKad()) === '1' } catch { return false }
})())
const tutupKadKataLaluan = () => {
    kadDitutup.value = true
    try { sessionStorage.setItem(kunciKad(), '1') } catch { /* abaikan */ }
}

// Modal amaran: dibuka selepas SETIAP log masuk selagi kata laluan belum ditukar (tidak di halaman Profil)
const popupKataLaluan = ref(false)
onMounted(() => {
    if (!kataLaluan.value?.popup) return
    // Log masuk baharu: papar semula kad yang pernah ditutup
    kadDitutup.value = false
    try { sessionStorage.removeItem(kunciKad()) } catch { /* abaikan */ }
    if (!diProfil.value) popupKataLaluan.value = true
})
const tutupPopupKataLaluan = () => { popupKataLaluan.value = false }

// Bottom navbar telefon hanya untuk Pegawai Bertugas (sidebar tersembunyi di skrin kecil).
const adaNavMobile = computed(() => user.value?.role === 'pegawai_bertugas')
const navAktif = window.location.pathname.startsWith('/profile') ? 'profil' : 'home'
</script>

<template>
    <div class="isolate flex h-screen overflow-hidden bg-gray-100">
        <Sidebar :user="user" />


        <main :class="adaNavMobile && 'pb-28 md:pb-0'"
            class="flex flex-col flex-1 overflow-hidden relative  bg-[radial-gradient(#cbd5e1_1px,transparent_1px)] [background-size:20px_20px]">

            <Header class="w-full  mb-8" :user="user" :notifications="page.props.notifications"
                :unread-count="page.props.unreadCount" notifications-read-url="/notifications/mark-as-read" />

            <div class="flex-1 overflow-y-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <h1 v-if="title" class="text-2xl font-bold text-gray-800">{{ title }}</h1>

                <div v-if="flash.success"
                    class="p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg text-sm font-semibold">
                    {{ flash.success }}
                </div>
                <div v-if="flash.error" class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm"
                    v-html="flash.error" />

                <!-- Kad amaran kata laluan -->
                <div v-if="mesejKataLaluan && !kadDitutup" role="alert"
                    class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#be123c] via-[#e11d48] to-[#fb7185] p-4 pr-12 sm:p-5 sm:pr-14 text-white shadow-lg shadow-rose-200 flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-4">
                    <button type="button" @click="tutupKadKataLaluan" aria-label="Tutup amaran"
                        class="absolute right-3 top-3 z-10 flex h-8 w-8 items-center justify-center rounded-full bg-white/20 ring-1 ring-white/40 hover:bg-white/30 transition">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                            <path d="M6 6l12 12M18 6L6 18" />
                        </svg>
                    </button>
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                        class="pointer-events-none absolute right-6 -bottom-8 w-32 text-white/15">
                        <rect x="4" y="11" width="16" height="10" rx="2" />
                        <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                    </svg>
                    <!-- Ikon + teks sentiasa sebaris; butang turun ke bawah di skrin kecil -->
                    <div class="relative flex min-w-0 flex-1 items-start gap-3 sm:items-center sm:gap-4">
                        <span
                            class="flex h-10 w-10 sm:h-11 sm:w-11 shrink-0 items-center justify-center rounded-xl bg-white/20 ring-1 ring-white/40">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="11" width="16" height="10" rx="2" />
                                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">Keselamatan akaun</p>
                            <p class="text-sm text-white">{{ mesejKataLaluan }}</p>
                        </div>
                    </div>
                    <a v-if="!diProfil" href="/profile"
                        class="relative w-full sm:w-auto shrink-0 rounded-xl bg-white px-4 py-2.5 sm:py-2 text-center text-sm font-semibold text-[#be123c] shadow-sm hover:bg-rose-50">
                        Tukar kata laluan
                    </a>
                </div>

                <slot />
            </div>


            <footer class="bg-white p-4 shadow-sm border border-gray-100 font-['Poppins']">
                <h6 class="text-black text-center">Hak Cipta Terpelihara 2026 Kementerian Perpaduan Negara.</h6>
            </footer>

        </main>

        <!-- Hiasan bunga bawah, sama seperti halaman mobile lain -->
        <HiasanBawah v-if="adaNavMobile" class="md:hidden" />
        <MobileBottomNav v-if="adaNavMobile" class="md:hidden" :aktif="navAktif" />

        <!-- Popup amaran kata laluan (sekali setiap sesi) -->
        <div v-if="popupKataLaluan" class="fixed inset-0 z-[60] flex items-center justify-center px-4" role="dialog"
            aria-modal="true" aria-labelledby="tajuk-amaran-kata-laluan">
            <div class="absolute inset-0 bg-black/50" @click="tutupPopupKataLaluan"></div>
            <div class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div
                    class="relative overflow-hidden bg-gradient-to-r from-[#be123c] via-[#e11d48] to-[#fb7185] px-6 py-5 text-white">
                    <button type="button" @click="tutupPopupKataLaluan" aria-label="Tutup"
                        class="absolute right-3 top-3 z-10 flex h-8 w-8 items-center justify-center rounded-full bg-white/20 ring-1 ring-white/40 hover:bg-white/30 transition">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                            <path d="M6 6l12 12M18 6L6 18" />
                        </svg>
                    </button>
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                        class="pointer-events-none absolute -right-3 -bottom-8 w-28 text-white/15">
                        <rect x="4" y="11" width="16" height="10" rx="2" />
                        <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                    </svg>
                    <p class="relative text-sm font-medium text-white/85">Keselamatan akaun</p>
                    <h2 id="tajuk-amaran-kata-laluan" class="relative mt-1 text-xl font-bold">
                        {{ kataLaluan?.dijana ? 'Tukar kata laluan anda' : 'Kata laluan hampir tamat' }}
                    </h2>
                    <p v-if="kataLaluan?.baki >= 0" class="relative mt-3 flex items-baseline gap-2">
                        <span class="text-4xl font-bold leading-none tabular-nums">{{ kataLaluan.baki }}</span>
                        <span class="text-sm text-white/85">hari lagi · tamat {{ kataLaluan.tamat }}</span>
                    </p>
                </div>
                <div class="px-6 py-5">
                    <p class="text-sm text-gray-600">{{ mesejKataLaluan }}</p>
                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" @click="tutupPopupKataLaluan"
                            class="rounded-xl px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-100">Ingatkan
                            kemudian</button>
                        <a href="/profile" @click="tutupPopupKataLaluan"
                            class="rounded-xl bg-[#e11d48] px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-[#be123c]">Tukar
                            kata laluan</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
