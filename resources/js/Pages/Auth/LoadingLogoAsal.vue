<script setup>
// Skrin loading: animasi Lottie (logo KPN jatuh masuk ke dalam folder).
// Fail animasi: public/asset/lottie/loading-folder-asal.json ("My Folder Animation" oleh Malaika Arshad, LottieFiles, Lottie Simple License; warna asal: folder biru cair + cahaya ke atas; ikon diganti logo KPN)
//
// Animasi = penunjuk selesai: bila proses tamat (show -> false), loading TIDAK terus hilang.
// Animasi dicepatkan sehingga logo masuk ke dalam folder, baru loading ditutup.
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'

const props = defineProps({
    show: { type: Boolean, default: false },
    // penuh: skrin putih penuh (selepas log masuk) · lapis: lapisan kabur atas halaman (tukar halaman)
    mod: { type: String, default: 'penuh' },
})

const BINGKAI_MASUK = 66 // logo sudah di dalam folder & lantunan hampir selesai
const BINGKAI_REHAT = 90 // selepas ini kitaran bermula semula (logo muncul di atas)
const LAJU_TAMAT = 1.8 // cepatkan animasi bila proses sudah selesai

const nampak = ref(false)
const bekas = ref(null)
let animasi = null
let menamatkan = false
let memuat = false // lottie-web sedang dimuat

// Tutup lapisan; animasi dimusnahkan selepas pudar keluar (supaya folder kekal kelihatan semasa pudar)
const tutup = () => {
    menamatkan = false
    nampak.value = false
    animasi?.pause()
}
const musnah = () => {
    if (nampak.value) return
    animasi?.destroy()
    animasi = null
}

// Dipanggil setiap bingkai semasa menamatkan: tutup sebaik logo masuk
const semakBingkai = () => {
    if (!menamatkan || !animasi) return
    const f = animasi.currentFrame
    if (f >= BINGKAI_MASUK && f < BINGKAI_REHAT) tutup()
}

const mula = async () => {
    menamatkan = false
    nampak.value = true
    await nextTick()
    if (!bekas.value) return
    if (animasi && animasi.wrapper === bekas.value) { animasi.setSpeed(1); animasi.goToAndPlay(0, true); return }
    // Dibuka semula semasa pudar keluar: elemen baharu, muat semula animasi di dalamnya
    animasi?.destroy()
    animasi = null
    // Dimuat bila perlu sahaja supaya halaman login kekal ringan
    memuat = true
    const { default: lottie } = await import('lottie-web').finally(() => { memuat = false })
    if (!nampak.value || !bekas.value || animasi) return
    const kurangGerak = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
    animasi = lottie.loadAnimation({
        container: bekas.value,
        renderer: 'svg',
        loop: !kurangGerak,
        autoplay: !kurangGerak,
        path: '/asset/lottie/loading-folder-asal.json',
        // Logo KPN dirujuk sebagai fail luaran: tetapkan folder imej secara jelas
        assetsPath: '/asset/',
    })
    animasi.addEventListener('enterFrame', semakBingkai)
    animasi.addEventListener('DOMLoaded', () => {
        if (kurangGerak) animasi.goToAndStop(12, true)
        if (menamatkan) tamat() // proses selesai semasa animasi masih dimuat
    })
}

const tamat = () => {
    if (!animasi) {
        if (memuat) { menamatkan = true; return } // tunggu animasi dimuat dahulu
        return tutup()
    }
    // Animasi masih dimuat: tunggu DOMLoaded (ia akan memanggil tamat() semula)
    if (!animasi.isLoaded) { menamatkan = true; return }
    // Kurang gerak (animasi statik): terus tutup
    if (animasi.isPaused) return tutup()
    const f = animasi.currentFrame
    // Logo sudah di dalam folder: selesai
    if (f >= BINGKAI_MASUK && f < BINGKAI_REHAT) return tutup()
    menamatkan = true
    animasi.setSpeed(LAJU_TAMAT)
}

watch(() => props.show, (b) => {
    if (b) mula()
    else if (nampak.value) { menamatkan = true; tamat() }
}, { immediate: true })

onBeforeUnmount(() => { tutup(); musnah() })
</script>

<template>
    <Transition leave-active-class="transition-opacity duration-300" leave-from-class="opacity-100" leave-to-class="opacity-0"
                enter-active-class="transition-opacity duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100"
                @after-leave="musnah">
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
                <!-- ANIMASI LOTTIE: logo masuk ke dalam folder -->
                <div ref="bekas" class="w-72 h-72 sm:w-[26rem] sm:h-[26rem]" aria-hidden="true"></div>

                <!-- BRAND -->
                <div class="-mt-6 sm:-mt-10 text-center">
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
@keyframes fadeUp {
    0%   { opacity: 0; transform: translateY(10px); }
    100% { opacity: 1; transform: translateY(0); }
}
</style>
