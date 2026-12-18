<script setup>
import { computed, onMounted, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import Sidebar from '../Pages/Components/Sidebar.vue'
import Header from '../Pages/Components/Header.vue'
import MobileBottomNav from '../Pages/Components/MobileBottomNav.vue'
import HiasanBawah from '../Pages/Components/HiasanBawah.vue'
import ButangPintasJadual from '../Pages/Components/ButangPintasJadual.vue'
import Lightfall from '../Pages/Components/VueBits/Lightfall.vue'
import { useTema } from '../composables/useTema.js'

defineProps({
    title: { type: String, default: '' },
})

const page = usePage()
const { gelap } = useTema()
// Latar Lightfall (Vue Bits) hanya dalam mod gelap; dihentikan jika pengguna mahu kurang gerakan
const kurangGerak = typeof window !== 'undefined' && !!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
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
// PKA & Admin: profil berada dalam Tetapan
const urlProfil = computed(() => ['admin', 'pegawai_keselamatan_aras'].includes(page.props.auth?.user?.role) ? '/tetapan?seksyen=profil' : '/profile')
const diProfil = computed(() => page.url.startsWith('/profile') || page.url === '/tetapan' || page.url.startsWith('/tetapan?seksyen=profil'))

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

// Butang terapung pintasan jadual: PKA sahaja, tidak di halaman borang jadual itu sendiri
const adaPintasJadual = computed(() => user.value?.role === 'pegawai_keselamatan_aras'
    && !/^\/pka\/jadual\/(harian|mingguan|create)/.test(page.url))
</script>

<template>
    <div class="relative isolate flex h-[100dvh] overflow-hidden bg-[#F3EFFA] dark:bg-[#0F0E17]">
        <!-- Latar seluruh halaman (satu lapisan di belakang sidebar & kandungan):
             bulatan warna (dikaburkan sekali sahaja) -> tabir putih -> corak bintik -->
        <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden" aria-hidden="true">
            <!-- Mod gelap: Lightfall (Vue Bits). Dipasang hanya bila gelap supaya WebGL tidak jalan di mod cerah -->
            <Lightfall v-if="gelap" class="absolute inset-0" background-color="#0F0E17"
                :colors="['#A78BFA', '#7C4DFF', '#22D3EE']" :dpr="1" :mouse-interaction="false"
                :hold-to-warp="false" :paused="kurangGerak" />
            <div class="absolute inset-0 dark:hidden">
                <span
                    class="absolute -left-32 -top-24 w-[520px] h-[520px] rounded-full bg-[radial-gradient(circle,#A855F7_0%,rgba(168,85,247,.7)_35%,rgba(168,85,247,0)_70%)]"></span>
                <span
                    class="absolute -left-24 top-[45%] w-[420px] h-[420px] rounded-full bg-[radial-gradient(circle,#22D3EE_0%,rgba(34,211,238,.6)_35%,rgba(34,211,238,0)_70%)]"></span>
                <span
                    class="absolute left-[2%] -bottom-32 w-[460px] h-[460px] rounded-full bg-[radial-gradient(circle,#6366F1_0%,rgba(99,102,241,.65)_35%,rgba(99,102,241,0)_70%)]"></span>
                <span
                    class="absolute left-[30%] -top-40 w-[640px] h-[640px] rounded-full bg-[radial-gradient(circle,#8B5CF6_0%,rgba(139,92,246,.6)_35%,rgba(139,92,246,0)_70%)]"></span>
                <span
                    class="absolute right-[-180px] bottom-[-200px] w-[720px] h-[720px] rounded-full bg-[radial-gradient(circle,#38BDF8_0%,rgba(56,189,248,.6)_35%,rgba(56,189,248,0)_70%)]"></span>
                <span
                    class="absolute left-[55%] top-[22%] w-[420px] h-[420px] rounded-full bg-[radial-gradient(circle,#6366F1_0%,rgba(99,102,241,.4)_35%,rgba(99,102,241,0)_70%)]"></span>
                <span
                    class="absolute right-[6%] -top-32 w-[380px] h-[380px] rounded-full bg-[radial-gradient(circle,#2DD4BF_0%,rgba(45,212,191,.45)_35%,rgba(45,212,191,0)_70%)]"></span>
            </div>
            <div class="absolute inset-0 bg-white/45 dark:hidden"></div>
            <div
                class="absolute inset-0 bg-[radial-gradient(#b8b2c8_1px,transparent_1px)] [background-size:20px_20px] opacity-70 dark:hidden">
            </div>
        </div>

        <Sidebar :user="user" class="relative z-10" />

        <ButangPintasJadual v-if="adaPintasJadual" />


        <main :class="adaNavMobile && 'pb-28 md:pb-0'" class="flex flex-col flex-1 overflow-hidden relative">

            <Header class="relative z-10 shrink-0 w-full py-4" :user="user" :notifications="page.props.notifications"
                :unread-count="page.props.unreadCount" notifications-read-url="/notifications/mark-as-read" />

            <div class="relative z-10 flex-1 min-h-0 overflow-y-auto px-4 sm:px-6 lg:px-8 pb-6 space-y-5">
                <h1 v-if="title" class="text-2xl font-bold text-gray-800 dark:text-[#EEEBFA]">{{ title }}</h1>

                <!-- Desktop: mesej dipapar oleh IslandTindakan (dynamic island) -->
                <div v-if="flash.success"
                    class="md:hidden p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg text-sm font-semibold">
                    {{ flash.success }}
                </div>
                <div v-if="flash.error" class="md:hidden p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm"
                    v-html="flash.error" />

                <!-- PKA tanpa aras: tiada bahagian boleh disemak -->
                <div v-if="user?.role === 'pegawai_keselamatan_aras' && !user?.aras" role="alert"
                    class="p-4 bg-amber-50 border border-amber-300 text-amber-800 rounded-lg text-sm">
                    <strong>Aras anda belum ditetapkan.</strong> Anda belum boleh menyemak mana-mana bahagian. Sila
                    hubungi Admin untuk menetapkan aras anda.
                </div>
                <div v-else-if="user?.role === 'pegawai_keselamatan_aras' && !user?.sayap" role="alert"
                    class="p-4 bg-amber-50 border border-amber-300 text-amber-800 rounded-lg text-sm">
                    <strong>Sayap anda belum ditetapkan.</strong> Sila hubungi Admin untuk memilih sayap (kiri atau kanan) bagi Aras {{ user.aras }}.
                </div>
                <div v-else-if="user?.role === 'pegawai_keselamatan_aras'"
                    class="inline-flex items-center gap-3 rounded-full bg-white/85 dark:bg-[#1A1826] ring-1 ring-white dark:ring-white/[.06] pl-1.5 pr-4 py-1.5 shadow-[0_8px_20px_-14px_rgba(60,35,130,.5)]">
                    <span class="grid place-items-center h-8 min-w-8 px-2.5 rounded-full bg-gradient-to-br from-[#9F7AEA] to-[#5B21B6] text-white text-xs font-bold shadow-[inset_0_1px_0_rgba(255,255,255,.4)]">Aras {{ user.aras }} · {{ user.sayap === 'kiri' ? 'Kiri' : 'Kanan' }}</span>
                    <span class="text-[13px] text-[#3A3556] dark:text-[#C9C4DE]">Anda dilantik sebagai <strong class="font-semibold text-[#2A2440] dark:text-[#EEEBFA]">PKA</strong>. Hanya bahagian di aras ini dipaparkan.</span>
                </div>

                <!-- Kad amaran kata laluan -->
                <div v-if="mesejKataLaluan && !kadDitutup" role="alert"
                    class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#be123c] via-[#e11d48] to-[#fb7185] p-4 pr-12 sm:p-5 sm:pr-14 text-white shadow-lg shadow-rose-200 flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-4">
                    <button type="button" @click="tutupKadKataLaluan" aria-label="Tutup amaran"
                        class="absolute right-3 top-3 z-10 flex h-8 w-8 items-center justify-center rounded-full bg-white/20 ring-1 ring-white/40 hover:bg-white/30 transition">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                            stroke-linecap="round" aria-hidden="true">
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
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="11" width="16" height="10" rx="2" />
                                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">Keselamatan akaun</p>
                            <p class="text-sm text-white">{{ mesejKataLaluan }}</p>
                        </div>
                    </div>
                    <a v-if="!diProfil" :href="urlProfil"
                        class="relative w-full sm:w-auto shrink-0 rounded-xl bg-white dark:bg-[#1A1826] px-4 py-2.5 sm:py-2 text-center text-sm font-semibold text-[#be123c] shadow-sm hover:bg-rose-50">
                        Tukar kata laluan
                    </a>
                </div>

                <slot />
            </div>


            <footer class="relative z-10 shrink-0 bg-white/5  px-4 py-3  font-['Poppins']">
                <p class="text-[13px] text-gray-700 dark:text-[#C9C4DE] text-center leading-5">Hak Cipta Terpelihara 2026 Kementerian
                    Perpaduan Negara.</p>
            </footer>

        </main>

        <!-- Hiasan bunga bawah, sama seperti halaman mobile lain -->
        <HiasanBawah v-if="adaNavMobile" class="md:hidden" />
        <MobileBottomNav v-if="adaNavMobile" class="md:hidden" :aktif="navAktif" />

        <!-- Popup amaran kata laluan (sekali setiap sesi) -->
        <div v-if="popupKataLaluan" class="fixed inset-0 z-[60] flex items-center justify-center px-4" role="dialog"
            aria-modal="true" aria-labelledby="tajuk-amaran-kata-laluan">
            <div class="absolute inset-0 bg-black/50" @click="tutupPopupKataLaluan"></div>
            <div class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white dark:bg-[#1A1826] shadow-2xl">
                <div
                    class="relative overflow-hidden bg-gradient-to-r from-[#be123c] via-[#e11d48] to-[#fb7185] px-6 py-5 text-white">
                    <button type="button" @click="tutupPopupKataLaluan" aria-label="Tutup"
                        class="absolute right-3 top-3 z-10 flex h-8 w-8 items-center justify-center rounded-full bg-white/20 ring-1 ring-white/40 hover:bg-white/30 transition">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                            stroke-linecap="round" aria-hidden="true">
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
                    <p class="text-sm text-gray-600 dark:text-[#C9C4DE]">{{ mesejKataLaluan }}</p>
                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" @click="tutupPopupKataLaluan"
                            class="rounded-xl px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-[#C9C4DE] hover:bg-gray-100 dark:hover:bg-white/10">Ingatkan
                            kemudian</button>
                        <a :href="urlProfil" @click="tutupPopupKataLaluan"
                            class="rounded-xl bg-[#e11d48] px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-[#be123c]">Tukar
                            kata laluan</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
