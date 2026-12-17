<script setup>
// Skrin loading: animasi Folder (Vue Bits, resources/js/Pages/Components/VueBits/Folder.vue).
// Sekeping kertas A4 berlogo KPN (/asset/kpnlogo.png). Urutan: folder terbuka & kertas keluar,
// kemudian masuk semula ke dalam folder.
//
// Animasi = penunjuk selesai: bila proses tamat (show -> false), loading TIDAK terus hilang.
// Folder ditutup dahulu supaya logo masuk ke dalam folder, baru loading ditutup.
// Mod penuh (log masuk) berakhir dengan muat semula halaman, jadi folder ditutup sendiri selepas PAPAR_MS.
import { h, onBeforeUnmount, ref, watch } from 'vue'
import Folder from '../Components/VueBits/Folder.vue'

const props = defineProps({
    show: { type: Boolean, default: false },
    // penuh: skrin putih penuh (selepas log masuk) · lapis: lapisan kabur atas halaman (tukar halaman)
    mod: { type: String, default: 'penuh' },
})

const PAPAR_MS = 350 // mod penuh: tempoh logo ditunjuk (PAPAR_MS + MASUK_MS mesti < JEDA_LOADING_MS log masuk)
const MIN_LAPIS_MS = 500 // tempoh minimum paparan semasa tukar halaman
const MASUK_MS = 200 // masa logo jatuh masuk selepas folder ditutup

// Sekeping kertas A4 dengan logo KPN besar
const KERTAS = [{
    content: h('div', { class: 'kertas-a4' }, [h('img', { src: '/asset/kpnlogo.png', alt: '', draggable: false })]),
}]
const BUKA_MS = 0 // jeda sebelum folder dibuka supaya animasi kertas keluar kelihatan

const nampak = ref(false)
const buka = ref(false)
const kurangGerak = typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
let masukTimer = null
let bukaTimer = null
let masaMula = 0
let tamatTimer = null

const henti = () => { clearTimeout(bukaTimer); clearTimeout(masukTimer); clearTimeout(tamatTimer); masukTimer = null; tamatTimer = null }

const mula = () => {
    henti()
    buka.value = false
    bukaTimer = setTimeout(() => { buka.value = true }, BUKA_MS)
    nampak.value = true
    masaMula = Date.now()
    if (props.mod === 'penuh' && !kurangGerak) masukTimer = setTimeout(() => { buka.value = false }, PAPAR_MS)
}

// Proses selesai: tutup folder supaya logo masuk, kemudian tutup lapisan
const tamat = () => {
    henti()
    if (!nampak.value) return
    const baki = props.mod === 'lapis' ? Math.max(0, MIN_LAPIS_MS - (Date.now() - masaMula)) : 0
    tamatTimer = setTimeout(() => {
        if (kurangGerak) { nampak.value = false; return }
        buka.value = false
        tamatTimer = setTimeout(() => { nampak.value = false }, MASUK_MS)
    }, baki)
}

watch(() => props.show, (b) => (b ? mula() : nampak.value && tamat()), { immediate: true })

onBeforeUnmount(henti)
</script>

<template>
    <Transition leave-active-class="transition-opacity duration-300" leave-from-class="opacity-100" leave-to-class="opacity-0"
                enter-active-class="transition-opacity duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100"
>
        <div v-if="nampak" role="status" aria-live="polite"
             class="fixed inset-0 z-[9999] flex items-center justify-center overflow-hidden"
             :class="mod === 'lapis' ? 'bg-white/70 dark:bg-[#0F0E17]/75 backdrop-blur-sm' : 'bg-white dark:bg-[#0F0E17]'">

            <!-- BACKGROUND -->
            <div v-if="mod === 'penuh'" class="absolute inset-0 pointer-events-none dark:opacity-10">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,#f3e8ff_0%,#ffffff_55%)]"></div>
                <div class="absolute inset-0 opacity-20 bg-[linear-gradient(#e9d5ff_1px,transparent_1px),linear-gradient(90deg,#e9d5ff_1px,transparent_1px)] [background-size:40px_40px]"></div>
            </div>

            <!-- MAIN -->
            <div class="relative flex flex-col items-center">
                <!-- ANIMASI FOLDER (Vue Bits): kertas A4 keluar & masuk ke dalam folder -->
                <div class="folder-loading mt-24 grid place-items-center w-72 h-72 sm:w-80 sm:h-80" aria-hidden="true" inert>
                    <Folder :items="KERTAS" :open="buka" color="#3d8bff" paper-color="#FFFFFF" theme="light"
                        :size="1.5" :speed="3" :draggable="false" :zoom-on-click="false" :peek="false"
                        :close-on-outside-click="false" :intro="false" />
                </div>

                <!-- BRAND -->
                <div class="mt-1 text-center">
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-purple-900 dark:text-[#EEEBFA] animate-[fadeUp_0.8s_ease-out]">
                        Sistem Pegawai Bertugas
                    </h2>
                    <p class="mt-2 text-xs sm:text-sm font-medium tracking-[0.2em] uppercase text-gray-400 dark:text-[#8F8AA8]">
                        Kementerian Perpaduan Negara
                    </p>
                </div>

                <!-- STATUS -->
                <div class="mt-5 flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-purple-700 animate-pulse"></span>
                    <p class="text-xs sm:text-[13px] font-medium text-gray-500 dark:text-[#8F8AA8]">{{ mod === 'penuh' ? 'Memuatkan sistem...' : 'Memuatkan...' }}</p>
                </div>
            </div>
        </div>
    </Transition>
</template>

<style>
/* Kertas A4 (1 : 1.414). Tinggi ikut komponen, lebar disempitkan & ditengahkan. */
.folder-loading .folder-item {
    width: calc(var(--folder-doc-h) / 1.414);
    margin-left: calc((var(--folder-doc-w) - var(--folder-doc-h) / 1.414) / 2);
}
.folder-loading .folder-item { overflow: visible; background: transparent; box-shadow: none; }
/* Kertas 135% daripada saiz asal komponen */
.folder-loading .kertas-a4 {
    position: absolute; left: 50%; top: 50%; width: 200%; height: 135%; translate: -50% -50%;
    display: grid; place-items: center; overflow: hidden; background: #fff; border-radius: 10px; box-shadow: 0 6px 18px rgba(0, 0, 0, 0.18);
    transition: translate 0.15s ease, scale 0.15s ease;
}
/* Folder ditutup: kecilkan & alih ke tengah supaya terlindung di sebalik penutup depan (nilai ikut :size="1.5") */
.folder-loading .folder-root:not([data-open]) .kertas-a4 { translate: calc(-50% - 54px) calc(-50% + 26px); scale: 0.58; }
.folder-loading .kertas-a4 img { width: 100%; aspect-ratio: 1; object-fit: contain; scale: 0.95; pointer-events: none; } /* 1.18: buang ruang kosong fail logo */
/* Paparan sahaja: tiada interaksi semasa loading */
.folder-loading .folder-root { pointer-events: none; }

@keyframes fadeUp {
    0%   { opacity: 0; transform: translateY(10px); }
    100% { opacity: 1; transform: translateY(0); }
}
</style>
