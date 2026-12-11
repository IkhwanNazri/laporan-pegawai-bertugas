<script setup>
/**
 * Skrin loading: "Giliran minggu".
 * Logo KPN di atas jubin squircle. Tujuh hari (I S R K J S A) mengelilinginya dan
 * menyala satu demi satu sambil lengkok giliran dilukis. Bila genap seminggu,
 * lengkok bertaut, jubin berdenyut sekali dan tanda sah muncul. Berulang.
 *
 * Animasi = penunjuk selesai: bila proses tamat (show -> false), loading TIDAK terus hilang.
 * Animasi dicepatkan sehingga minggu genap (semua hari menyala), baru loading ditutup.
 * Web Animations API, transform/opacity/stroke sahaja.
 * Versi lain disimpan: LoadingLogoCop.vue (cop rasmi), LoadingLogoFolder.vue (Lottie folder).
 */
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'

const props = defineProps({
    show: { type: Boolean, default: false },
    // penuh: skrin penuh (selepas log masuk) · lapis: lapisan kabur atas halaman (klik sidebar)
    mod: { type: String, default: 'penuh' },
})

const LOGO = '/asset/kpnlogo.png'
const HARI = ['I', 'S', 'R', 'K', 'J', 'S', 'A']
const JEJARI = 104 // jejari bulatan hari (px, dari pusat pentas 260x260)
const LILIT = 2 * Math.PI * JEJARI
const KITARAN = 2800 // ms
const SELESAI = [0.7, 0.86] // julat: semua hari menyala & lengkok bertaut
const LAJU_TAMAT = 1.8

// Kedudukan hari di bulatan, bermula dari atas, ikut arah jam
const kedudukan = HARI.map((_, i) => {
    const sudut = -Math.PI / 2 + (i / HARI.length) * Math.PI * 2
    return { x: Math.cos(sudut) * JEJARI, y: Math.sin(sudut) * JEJARI }
})

const nampak = ref(false)
const pentas = ref(null)
const kurangGerak = ref(false)
let animasi = []
let menamatkan = false
let rafId = 0

const E = {
    keluar: 'cubic-bezier(.2, 0, 0, 1)',
    lentur: 'cubic-bezier(.3, 1.5, .5, 1)',
    lembut: 'cubic-bezier(.45, 0, .55, 1)',
}

// Setiap hari menyala pada giliran masing-masing (0.08 .. 0.62)
const nyalaHari = (i) => {
    const t = 0.08 + i * 0.09
    return [
        { offset: 0, transform: 'scale(.86)', opacity: 0.55 },
        { offset: t, transform: 'scale(.86)', opacity: 0.55, easing: E.lentur },
        { offset: Math.min(t + 0.06, 0.99), transform: 'scale(1)', opacity: 1 },
        { offset: 0.86, transform: 'scale(1)', opacity: 1, easing: E.keluar },
        { offset: 0.97, transform: 'scale(.86)', opacity: 0.55 },
        { offset: 1, transform: 'scale(.86)', opacity: 0.55 },
    ]
}
const isiHari = (i) => {
    const t = 0.08 + i * 0.09
    return [
        { offset: 0, opacity: 0, transform: 'scale(.4)' },
        { offset: t, opacity: 0, transform: 'scale(.4)', easing: E.lentur },
        { offset: Math.min(t + 0.06, 0.99), opacity: 1, transform: 'scale(1)' },
        { offset: 0.86, opacity: 1, transform: 'scale(1)', easing: E.keluar },
        { offset: 0.97, opacity: 0, transform: 'scale(.4)' },
        { offset: 1, opacity: 0, transform: 'scale(.4)' },
    ]
}

// Huruf jadi putih bila hari menyala
const warnaHuruf = (i, asal) => {
    const t = 0.08 + i * 0.09
    return [
        { offset: 0, color: asal },
        { offset: t + 0.02, color: asal },
        { offset: Math.min(t + 0.05, 0.99), color: '#ffffff' },
        { offset: 0.86, color: '#ffffff' },
        { offset: 0.9, color: asal },
        { offset: 1, color: asal },
    ]
}

const SKRIP = () => {
    const gelap = document.documentElement.classList.contains('dark')
    const s = {
        // Lengkok giliran: dilukis seiring hari menyala, bertaut pada 0.7
        lengkok: [
            { offset: 0, strokeDashoffset: LILIT, opacity: 1 },
            { offset: 0.08, strokeDashoffset: LILIT, easing: E.lembut },
            { offset: 0.7, strokeDashoffset: 0, opacity: 1 },
            { offset: 0.86, strokeDashoffset: 0, opacity: 1, easing: E.keluar },
            { offset: 0.97, strokeDashoffset: 0, opacity: 0 },
            { offset: 1, strokeDashoffset: LILIT, opacity: 0 },
        ],
        // Cahaya lingkaran: berkembang bila minggu genap
        cahaya: [
            { offset: 0, opacity: 0, transform: 'scale(.92)' },
            { offset: 0.69, opacity: 0, transform: 'scale(.92)' },
            { offset: 0.72, opacity: 0.6, transform: 'scale(1)', easing: E.keluar },
            { offset: 0.9, opacity: 0, transform: 'scale(1.18)' },
            { offset: 1, opacity: 0, transform: 'scale(1.18)' },
        ],
        // Jubin logo: terapung lembut, berdenyut sekali bila genap
        jubin: [
            { offset: 0, transform: 'translateY(0) scale(1)', easing: E.lembut },
            { offset: 0.35, transform: 'translateY(-3px) scale(1)', easing: E.lembut },
            { offset: 0.69, transform: 'translateY(0) scale(1)', easing: E.keluar },
            { offset: 0.72, transform: 'translateY(0) scale(.95)', easing: E.lentur },
            { offset: 0.82, transform: 'translateY(0) scale(1)' },
            { offset: 1, transform: 'translateY(0) scale(1)' },
        ],
        // Tanda sah di bucu jubin
        tanda: [
            { offset: 0, opacity: 0, transform: 'scale(.3)' },
            { offset: 0.72, opacity: 0, transform: 'scale(.3)', easing: E.lentur },
            { offset: 0.8, opacity: 1, transform: 'scale(1)' },
            { offset: 0.88, opacity: 1, transform: 'scale(1)', easing: E.keluar },
            { offset: 0.96, opacity: 0, transform: 'scale(.6)' },
            { offset: 1, opacity: 0, transform: 'scale(.3)' },
        ],
    }
    HARI.forEach((_, i) => {
        s[`hari${i}`] = nyalaHari(i)
        s[`isi${i}`] = isiHari(i)
        s[`huruf${i}`] = warnaHuruf(i, gelap ? '#A9A4C0' : '#6B6675')
    })
    return s
}

const hentiSemakan = () => { cancelAnimationFrame(rafId); rafId = 0 }

const musnah = () => {
    if (nampak.value) return
    hentiSemakan()
    animasi.forEach((a) => a.cancel())
    animasi = []
}

const tutup = () => {
    menamatkan = false
    hentiSemakan()
    nampak.value = false
}

const fasa = () => {
    const t = animasi[0]?.currentTime ?? 0
    return (t % KITARAN) / KITARAN
}

const semak = () => {
    if (!menamatkan) return
    const f = fasa()
    if (f >= SELESAI[0] && f < SELESAI[1]) return tutup()
    rafId = requestAnimationFrame(semak)
}

const bina = () => {
    animasi.forEach((a) => a.cancel())
    animasi = []
    const akar = pentas.value
    if (!akar) return
    kurangGerak.value = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
    if (kurangGerak.value) return // keadaan statik (minggu genap) ditetapkan oleh CSS
    for (const [nama, kf] of Object.entries(SKRIP())) {
        const el = akar.querySelector(`[data-a="${nama}"]`)
        if (el) animasi.push(el.animate(kf, { duration: KITARAN, iterations: Infinity, fill: 'both' }))
    }
}

const mula = async () => {
    menamatkan = false
    hentiSemakan()
    nampak.value = true
    await nextTick()
    bina()
}

const tamat = () => {
    if (kurangGerak.value || !animasi.length) return tutup()
    const f = fasa()
    if (f >= SELESAI[0] && f < SELESAI[1]) return tutup()
    menamatkan = true
    animasi.forEach((a) => { a.playbackRate = LAJU_TAMAT })
    hentiSemakan()
    rafId = requestAnimationFrame(semak)
}

watch(() => props.show, (b) => {
    if (b) mula()
    else if (nampak.value) tamat()
}, { immediate: true })

onBeforeUnmount(() => { tutup(); musnah() })
</script>

<template>
    <Transition leave-active-class="transition-opacity duration-300" leave-from-class="opacity-100" leave-to-class="opacity-0"
                enter-active-class="transition-opacity duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100"
                @after-leave="musnah">
        <div v-if="nampak" role="status" aria-live="polite"
             class="fixed inset-0 z-[9999] flex items-center justify-center overflow-hidden"
             :class="mod === 'lapis' ? 'bg-white/55 backdrop-blur-md dark:bg-[#0F0E17]/70' : 'bg-[#F7F6F9] dark:bg-[#0F0E17]'">

            <div class="relative flex flex-col items-center">
                <!-- PENTAS -->
                <div ref="pentas" class="pentas" :class="{ statik: kurangGerak }" aria-hidden="true">
                    <!-- Trek & lengkok giliran -->
                    <svg class="cincin" viewBox="0 0 260 260">
                        <circle cx="130" cy="130" :r="JEJARI" class="trek" />
                        <circle cx="130" cy="130" :r="JEJARI" class="lengkok" data-a="lengkok"
                            :stroke-dasharray="LILIT" :stroke-dashoffset="LILIT" transform="rotate(-90 130 130)" />
                    </svg>
                    <span class="cahaya" data-a="cahaya"></span>

                    <!-- Tujuh hari -->
                    <span v-for="(h, i) in HARI" :key="i" class="hari"
                        :style="{ transform: `translate(${kedudukan[i].x}px, ${kedudukan[i].y}px)` }">
                        <span class="hari-dalam" :data-a="`hari${i}`">
                            <span class="hari-isi" :data-a="`isi${i}`"></span>
                            <span class="hari-huruf" :data-a="`huruf${i}`">{{ h }}</span>
                        </span>
                    </span>

                    <!-- Jubin logo -->
                    <div class="jubin" data-a="jubin">
                        <img :src="LOGO" alt="" class="logo" draggable="false">
                        <span class="tanda" data-a="tanda">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5" /></svg>
                        </span>
                    </div>
                </div>

                <!-- JENAMA -->
                <div class="jenama mt-6 text-center">
                    <h2 class="text-[26px] sm:text-[32px] font-semibold leading-tight tracking-[-0.025em] text-[#1C1A22] dark:text-[#EEEBFA] [text-wrap:balance]">
                        Sistem Pegawai Bertugas
                    </h2>
                    <p class="mt-2 text-[11px] sm:text-xs font-medium uppercase tracking-[0.24em] text-[#7A3FD1] dark:text-[#B48CFF]">
                        Kementerian Perpaduan Negara
                    </p>
                </div>

                <!-- STATUS -->
                <p class="status mt-5 text-[13px] font-medium text-[#6B6675] dark:text-[#A9A4C0]">
                    {{ mod === 'penuh' ? 'Memuatkan sistem' : 'Memuatkan' }}
                </p>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
/* ---- Pentas 260x260, semua elemen berpusat ---- */
.pentas {
    position: relative;
    width: 260px;
    height: 260px;
    display: grid;
    place-items: center;
}
.pentas > * { grid-area: 1 / 1; }
@media (min-width: 640px) {
    .pentas { transform: scale(1.2); margin-block: 26px; }
}

.cincin { width: 260px; height: 260px; overflow: visible; }
.trek { fill: none; stroke: #E6E1EE; stroke-width: 1.5; }
.lengkok {
    fill: none;
    stroke: #7A3FD1;
    stroke-width: 2.5;
    stroke-linecap: round;
}
.cahaya {
    width: 230px;
    height: 230px;
    border-radius: 999px;
    box-shadow: 0 0 0 1px rgba(122, 63, 209, .35), 0 0 40px 4px rgba(122, 63, 209, .18);
    opacity: 0;
}

/* ---- Hari ---- */
.hari { width: 30px; height: 30px; }
.hari-dalam {
    position: relative;
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    border-radius: 999px;
    background: #fff;
    box-shadow: 0 0 0 1px #E6E1EE, 0 2px 6px -2px rgba(28, 26, 34, .12);
    overflow: hidden;
}
.hari-isi {
    position: absolute;
    inset: 0;
    border-radius: inherit;
    background: #7A3FD1;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .3);
    opacity: 0;
}
.hari-huruf {
    position: relative;
    font-size: 11px;
    font-weight: 600;
    color: #6B6675;
}

/* ---- Jubin logo ---- */
.jubin {
    position: relative;
    display: grid;
    place-items: center;
    width: 124px;
    height: 124px;
    border-radius: 34px;
    background: #fff;
    box-shadow:
        0 0 0 1px rgba(28, 26, 34, .05),
        0 1px 2px rgba(28, 26, 34, .06),
        0 18px 36px -18px rgba(60, 35, 130, .45);
}
.logo {
    width: 92px;
    height: 92px;
    object-fit: contain;
    user-select: none;
}
.tanda {
    position: absolute;
    right: -6px;
    bottom: -6px;
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    border-radius: 999px;
    color: #fff;
    background: #1F9D61;
    box-shadow: 0 0 0 4px #F7F6F9, 0 6px 14px -4px rgba(31, 157, 97, .6);
    opacity: 0;
}
.tanda svg { width: 15px; height: 15px; }

@supports (corner-shape: squircle) {
    .jubin { border-radius: 62px; corner-shape: squircle; }
}

/* Gerak dikurangkan: keadaan genap seminggu, statik */
.statik .lengkok { stroke-dashoffset: 0; }
.statik .hari-isi { opacity: 1; }
.statik .hari-huruf { color: #fff; }
.statik .tanda { opacity: 1; }

/* ---- Jenama: naik & pudar ---- */
.jenama { animation: naik 600ms cubic-bezier(.2, 0, 0, 1) both 120ms; }
.status { animation: naik 600ms cubic-bezier(.2, 0, 0, 1) both 220ms; }
@keyframes naik {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: none; }
}

/* ---- Mod gelap ---- */
.dark .trek { stroke: rgba(255, 255, 255, .08); }
.dark .lengkok { stroke: #B48CFF; }
.dark .cahaya { box-shadow: 0 0 0 1px rgba(180, 140, 255, .35), 0 0 40px 4px rgba(180, 140, 255, .14); }
.dark .hari-dalam { background: #1F1C2D; box-shadow: 0 0 0 1px rgba(255, 255, 255, .08); }
.dark .hari-isi { background: #8B5CF6; }
.dark .hari-huruf { color: #A9A4C0; }
.dark .jubin { background: #fff; box-shadow: 0 18px 40px -18px rgba(0, 0, 0, .9); }
.dark .tanda { box-shadow: 0 0 0 4px #0F0E17; }

@media (prefers-reduced-motion: reduce) {
    .jenama, .status { animation: none; }
}
</style>
