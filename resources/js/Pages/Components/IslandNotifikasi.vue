<script setup>
/**
 * Popup notifikasi gaya "Dynamic Island" untuk Pegawai Bertugas di telefon.
 * Dipasang sekali secara global dalam app.js (di sebelah page Inertia).
 *
 * Aliran: pil hitam kecil muncul di atas -> kembang ringkas ("Notifikasi") -> kecut -> hilang.
 * Ketik kad untuk buka peti masuk (/user/email). Notifikasi yang sudah dipaparkan diingat
 * dalam localStorage supaya tidak muncul berulang kali.
 */
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useIsMobile } from '../../composables/useIsMobile.js'
import { notifikasiLangsung } from '../../composables/notifikasiLangsung.js'

const SELANG_SEMAK = 30_000 // semak notifikasi baharu setiap 30 saat
const TEMPOH_KEMBANG = 3_000
const KUNCI_STORAN = 'island-notifikasi-dilihat'
const URL_PETI_MASUK = '/user/email'

const page = usePage()
const isMobile = useIsMobile()
const aktif = computed(() => page.props.auth?.user?.role === 'pegawai_bertugas' && isMobile.value)

// Jangan ganggu bila sedang di peti masuk sendiri
const diPetiMasuk = computed(() => String(page.url ?? '').startsWith(URL_PETI_MASUK))

// ---------------- Notifikasi dilihat (localStorage, selamat jika disekat) ----------------
const bacaDilihat = () => {
    try { return new Set(JSON.parse(localStorage.getItem(KUNCI_STORAN) ?? '[]')) } catch { return new Set() }
}
const simpanDilihat = (ids) => {
    try { localStorage.setItem(KUNCI_STORAN, JSON.stringify([...ids].slice(-50))) } catch { /* abaikan */ }
}

// ---------------- Keadaan island ----------------
const keadaan = ref('tutup') // tutup | pil | kembang
const notis = ref(null)
const lagi = ref(0)
let pemasa = []
const kosongkanPemasa = () => { pemasa.forEach(clearTimeout); pemasa = [] }
const nanti = (ms, fn) => pemasa.push(setTimeout(fn, ms))

const paparkan = (item, baki) => {
    kosongkanPemasa()
    notis.value = item
    lagi.value = baki
    keadaan.value = 'pil'
    nanti(350, () => { keadaan.value = 'kembang' })
    nanti(350 + TEMPOH_KEMBANG, tutup)
}

const tutup = () => {
    kosongkanPemasa()
    keadaan.value = 'pil'
    nanti(450, () => { keadaan.value = 'tutup' })
}

const semak = async () => {
    if (!aktif.value || document.hidden) return
    try {
        const res = await fetch('/notifikasi/terkini', { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        if (!res.ok) return
        const { terkini, belum_dibaca } = await res.json()

        // Lencana loceng (dashboard mobile) ikut bilangan terkini tanpa muat semula page
        notifikasiLangsung.belumDibaca = belum_dibaca

        if (diPetiMasuk.value || keadaan.value !== 'tutup') return
        const dilihat = bacaDilihat()
        const baharu = terkini.filter(n => !dilihat.has(n.id))
        if (!baharu.length) return

        baharu.forEach(n => dilihat.add(n.id))
        simpanDilihat(dilihat)
        paparkan(baharu[0], baharu.length - 1)
    } catch { /* rangkaian gagal: cuba lagi kemudian */ }
}

let selang
const mula = () => { semak(); selang ??= setInterval(semak, SELANG_SEMAK) }
const henti = () => { clearInterval(selang); selang = undefined }
const bilaKelihatan = () => { if (!document.hidden) semak() }

onMounted(() => {
    if (aktif.value) mula()
    document.addEventListener('visibilitychange', bilaKelihatan)
})
watch(aktif, (ya) => (ya ? mula() : henti()))
// Pertukaran page (cth. selepas hantar laporan): semak segera
watch(() => page.url, () => {
    notifikasiLangsung.belumDibaca = null // page baharu bawa props.unreadCount yang segar
    if (aktif.value) setTimeout(semak, 800)
})
onBeforeUnmount(() => {
    henti(); kosongkanPemasa()
    document.removeEventListener('visibilitychange', bilaKelihatan)
})

const buka = () => { tutup(); window.location.href = URL_PETI_MASUK }

// Tarik ke atas untuk tutup
let mulaY = null
const mulaSentuh = (e) => { mulaY = e.touches[0].clientY }
const tamatSentuh = (e) => {
    if (mulaY !== null && mulaY - e.changedTouches[0].clientY > 24) tutup()
    mulaY = null
}
</script>

<template>
    <Teleport to="body">
        <div v-if="aktif && keadaan !== 'tutup'"
            class="pointer-events-none fixed inset-x-0 top-0 z-[100] flex justify-center pt-[max(env(safe-area-inset-top),10px)] font-jakarta"
            role="status" aria-live="polite">
            <button type="button" @click="keadaan === 'kembang' ? buka() : null"
                @touchstart.passive="mulaSentuh" @touchend.passive="tamatSentuh"
                aria-label="Notifikasi baharu. Ketik untuk buka peti masuk."
                :class="['island pointer-events-auto relative overflow-hidden bg-black text-left text-white shadow-[0_10px_30px_rgba(0,0,0,0.35)]',
                    keadaan === 'kembang' ? (lagi ? 'island-kembang island-kembang-lagi' : 'island-kembang') : 'island-pil']">

                <!-- Kandungan pil: titik berdenyut + ikon loceng -->
                <span :class="['absolute inset-0 flex items-center justify-between px-3 transition-opacity duration-200',
                    keadaan === 'pil' ? 'opacity-100' : 'opacity-0']" aria-hidden="true">
                    <font-awesome-icon icon="bell" class="text-[13px] text-[#ffd60a]" />
                    <span class="size-2 rounded-full bg-[#30d158] animate-pulse"></span>
                </span>

                <!-- Kandungan kembang -->
                <!-- Ringkas: ikon + "Notifikasi" sahaja (butiran dibaca dalam peti masuk) -->
                <span v-if="notis" :class="['flex h-full items-center gap-2.5 pl-2 pr-4 transition-opacity duration-300',
                    keadaan === 'kembang' ? 'opacity-100 delay-150' : 'opacity-0']">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-gradient-to-br from-blue-600 to-violet-800">
                        <font-awesome-icon icon="bell" class="text-[14px]" />
                    </span>
                    <span class="flex-1 text-[15px] font-semibold">Notifikasi</span>
                    <span v-if="lagi" class="rounded-full bg-[#ff453a] px-2 py-0.5 text-[12px] font-bold leading-none">{{ lagi + 1 }}</span>
                </span>
            </button>
        </div>
    </Teleport>
</template>

<style scoped>
/* Animasi kembang/kecut gaya Dynamic Island (spring) */
.island {
    transition:
        width 0.5s cubic-bezier(0.34, 1.4, 0.64, 1),
        height 0.5s cubic-bezier(0.34, 1.4, 0.64, 1),
        border-radius 0.5s cubic-bezier(0.34, 1.4, 0.64, 1);
    animation: muncul 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.island-pil { width: 126px; height: 36px; border-radius: 999px; }
/* Kembang ringkas: ikon + "Notifikasi" (+ bilangan jika lebih dari satu) */
.island-kembang { width: 190px; height: 44px; border-radius: 999px; }
.island-kembang-lagi { width: 210px; }

@keyframes muncul {
    from { transform: scale(0.6); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

@media (prefers-reduced-motion: reduce) {
    .island { transition: none; animation: none; }
}
</style>
