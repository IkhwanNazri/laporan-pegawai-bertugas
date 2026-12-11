<script setup>
/**
 * Butang terapung kecil (PKA): pintasan cipta jadual.
 * Boleh diseret ke mana-mana (kedudukan diingat dalam pelayar).
 * Klik "+" -> popup dua pilihan: Jadual harian (Lampiran A) atau mingguan (Lampiran B).
 */
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import IkonHias from '../Dashboard/Papan/IkonHias.vue'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import { faPlus, faCalendarDay, faCalendarWeek } from '@fortawesome/free-solid-svg-icons'

const SAIZ = 56
const TEPI = 12
const KUNCI = 'butang-pintas-jadual:kedudukan'

const buka = ref(false)
const PILIHAN = [
    { href: '/pka/jadual/harian', tajuk: 'Jadual harian', sub: 'Penggiliran setiap hari bekerja (Lampiran A)', ikon: faCalendarDay, tema: 'ungu' },
    { href: '/pka/jadual/mingguan', tajuk: 'Jadual mingguan', sub: 'Penggiliran Isnin hingga Jumaat (Lampiran B)', ikon: faCalendarWeek, tema: 'hijau' },
]

// Kedudukan (penjuru kiri atas butang, piksel)
const lalai = () => ({ x: window.innerWidth - SAIZ - 24, y: window.innerHeight - SAIZ - 24 })
const hadkan = ({ x, y }) => ({
    x: Math.min(Math.max(TEPI, x), window.innerWidth - SAIZ - TEPI),
    y: Math.min(Math.max(TEPI, y), window.innerHeight - SAIZ - TEPI),
})
const kedudukan = ref((() => {
    try { const k = JSON.parse(localStorage.getItem(KUNCI)); if (k && Number.isFinite(k.x)) return hadkan(k) } catch { /* abaikan */ }
    return lalai()
})())
const simpan = () => { try { localStorage.setItem(KUNCI, JSON.stringify(kedudukan.value)) } catch { /* abaikan */ } }

// Popup buka ke arah yang ada ruang
const popupAtas = computed(() => kedudukan.value.y > window.innerHeight / 2)
const popupKanan = computed(() => kedudukan.value.x > window.innerWidth / 2)

// Seret: tekan & gerak > 5px = seret; jika tidak, kira sebagai klik
let mula = null
const diSeret = ref(false)
const tekan = (e) => {
    if (e.button !== 0) return
    mula = { px: e.clientX, py: e.clientY, x: kedudukan.value.x, y: kedudukan.value.y }
    diSeret.value = false
    e.currentTarget.setPointerCapture(e.pointerId)
}
const gerak = (e) => {
    if (!mula) return
    const dx = e.clientX - mula.px
    const dy = e.clientY - mula.py
    if (!diSeret.value && Math.hypot(dx, dy) < 5) return
    diSeret.value = true
    buka.value = false
    kedudukan.value = hadkan({ x: mula.x + dx, y: mula.y + dy })
}
const lepas = () => {
    if (!mula) return
    mula = null
    if (diSeret.value) simpan()
    else buka.value = !buka.value
}

const kekunci = (e) => { if (e.key === 'Escape') buka.value = false }
const saizSemula = () => { kedudukan.value = hadkan(kedudukan.value) }
onMounted(() => { window.addEventListener('keydown', kekunci); window.addEventListener('resize', saizSemula) })
onBeforeUnmount(() => { window.removeEventListener('keydown', kekunci); window.removeEventListener('resize', saizSemula) })
</script>

<template>
    <!-- Latar: klik di luar untuk tutup -->
    <div v-if="buka" class="fixed inset-0 z-[64]" aria-hidden="true" @click="buka = false"></div>

    <div class="fixed z-[65]" :style="{ left: `${kedudukan.x}px`, top: `${kedudukan.y}px` }">
        <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0 scale-95"
            leave-active-class="transition duration-150 ease-in" leave-to-class="opacity-0 scale-95">
            <div v-if="buka" id="popup-pintas-jadual" role="dialog" aria-label="Cipta jadual baharu"
                :class="['absolute w-[300px] rounded-[28px] bg-white p-3 shadow-[0_30px_70px_-24px_rgba(60,35,130,.6)] ring-1 ring-[#EDE7FB]',
                    popupAtas ? 'bottom-[calc(100%+14px)]' : 'top-[calc(100%+14px)]',
                    popupKanan ? 'right-0' : 'left-0']">
                <p class="px-2 pt-1 pb-2 text-[12px] font-semibold uppercase tracking-wider text-[#8E89A6]">Cipta jadual</p>
                <Link v-for="p in PILIHAN" :key="p.href" :href="p.href" @click="buka = false"
                    class="flex items-center gap-3 rounded-2xl p-2.5 hover:bg-[#F7F4FE] focus-visible:bg-[#F7F4FE] focus-visible:outline-none">
                    <IkonHias :ikon="p.ikon" :tema="p.tema" :saiz="42" />
                    <span class="min-w-0">
                        <span class="block text-[14px] font-semibold text-[#1E1B3A]">{{ p.tajuk }}</span>
                        <span class="block text-[12px] text-[#8E89A6]">{{ p.sub }}</span>
                    </span>
                </Link>
            </div>
        </Transition>

        <button type="button" @pointerdown="tekan" @pointermove="gerak" @pointerup="lepas" @pointercancel="mula = null"
            @keydown.enter.prevent="buka = !buka" @keydown.space.prevent="buka = !buka"
            :aria-expanded="buka" aria-controls="popup-pintas-jadual" title="Seret untuk alih · klik untuk cipta jadual"
            :aria-label="buka ? 'Tutup pintasan jadual' : 'Cipta jadual baharu'"
            :class="['butang-kilat relative grid place-items-center w-14 h-14 rounded-full text-white touch-none select-none',
                diSeret ? 'cursor-grabbing scale-105' : 'cursor-grab']">
            <FontAwesomeIcon :icon="faPlus" :class="['text-[20px] transition-transform duration-200', buka && 'rotate-45']" />
        </button>
    </div>
</template>

<style scoped>
.butang-pintas {
    background: linear-gradient(160deg, #8B5CF6 0%, #5B21B6 60%, #3B1A80 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .45), inset 0 -3px 8px rgba(0, 0, 0, .2), 0 16px 30px -12px rgba(75, 46, 145, .95);
    transition: transform .15s ease, filter .15s ease;
}
.butang-pintas:hover { filter: brightness(1.08); }
.butang-pintas:focus-visible { outline: 3px solid #A78BFA; outline-offset: 3px; }
</style>
