<script setup>
/**
 * Skrin loading: "cop rasmi".
 * Timbunan dokumen laporan, logo KPN turun dan mengecop dokumen depan (riak + hentakan),
 * dokumen yang siap dicop meluncur keluar, dokumen seterusnya naik. Berulang.
 *
 * Animasi = penunjuk selesai: bila proses tamat (show -> false), loading TIDAK terus hilang.
 * Animasi dicepatkan sehingga logo selesai mengecop dokumen, baru loading ditutup.
 * Dibina dengan Web Animations API (transform & opacity sahaja: lancar, boleh dikawal).
 * Versi lama (Lottie folder) disimpan di LoadingLogoFolder.vue.
 */
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'

const props = defineProps({
    show: { type: Boolean, default: false },
    // penuh: skrin penuh (selepas log masuk) · lapis: lapisan kabur atas halaman (klik sidebar)
    mod: { type: String, default: 'penuh' },
})

// Fail dalam public/: guna :src (bukan src statik) supaya Vite tidak cuba import
const LOGO = '/asset/kpnlogo.png'
const KITARAN = 2600 // ms satu kitaran
const SELESAI = [0.56, 0.8] // julat (pecahan kitaran) logo sudah mengecop & dokumen masih di tempat
const LAJU_TAMAT = 1.8

const nampak = ref(false)
const pentas = ref(null)
let animasi = []
let menamatkan = false
let rafId = 0
const kurangGerak = ref(false)

const ease = {
    keluar: 'cubic-bezier(.2, 0, 0, 1)',
    masuk: 'cubic-bezier(.55, 0, .9, .45)',
    lentur: 'cubic-bezier(.3, 1.4, .5, 1)',
}

// Bingkai kunci untuk setiap elemen (offset 0..1 dalam satu kitaran)
const SKRIP = {
    logo: [
        { offset: 0, opacity: 0, transform: 'translateY(-224px) scale(1.12)' },
        { offset: 0.16, opacity: 1, transform: 'translateY(-192px) scale(1.08)', easing: 'ease-in-out' },
        { offset: 0.36, opacity: 1, transform: 'translateY(-200px) scale(1.08)', easing: ease.masuk },
        { offset: 0.47, opacity: 1, transform: 'translateY(4px) scale(.94)', easing: ease.lentur },
        { offset: 0.56, opacity: 1, transform: 'translateY(0) scale(1)' },
        { offset: 0.8, opacity: 1, transform: 'translateY(0) scale(1)', easing: ease.keluar },
        { offset: 0.94, opacity: 0, transform: 'translate(70px, -6px) rotate(8deg) scale(.96)' },
        { offset: 1, opacity: 0, transform: 'translateY(-224px) scale(1.12)' },
    ],
    bayang: [
        { offset: 0, opacity: 0, transform: 'scale(.35)' },
        { offset: 0.36, opacity: 0.12, transform: 'scale(.55)', easing: ease.masuk },
        { offset: 0.47, opacity: 0.16, transform: 'scale(.9)' },
        { offset: 0.8, opacity: 0.16, transform: 'scale(.9)' },
        { offset: 0.9, opacity: 0, transform: 'scale(.9)' },
        { offset: 1, opacity: 0, transform: 'scale(.35)' },
    ],
    riak: [
        { offset: 0, opacity: 0, transform: 'scale(.6)' },
        { offset: 0.47, opacity: 0, transform: 'scale(.6)' },
        { offset: 0.48, opacity: 0.55, transform: 'scale(.7)', easing: ease.keluar },
        { offset: 0.74, opacity: 0, transform: 'scale(2.1)' },
        { offset: 1, opacity: 0, transform: 'scale(2.1)' },
    ],
    riak2: [
        { offset: 0, opacity: 0, transform: 'scale(.6)' },
        { offset: 0.5, opacity: 0, transform: 'scale(.6)' },
        { offset: 0.51, opacity: 0.35, transform: 'scale(.7)', easing: ease.keluar },
        { offset: 0.8, opacity: 0, transform: 'scale(2.6)' },
        { offset: 1, opacity: 0, transform: 'scale(2.6)' },
    ],
    timbunan: [
        { offset: 0, transform: 'scale(1)' },
        { offset: 0.47, transform: 'scale(1)', easing: ease.keluar },
        { offset: 0.5, transform: 'scale(1.03, .955)', easing: ease.lentur },
        { offset: 0.62, transform: 'scale(1)' },
        { offset: 1, transform: 'scale(1)' },
    ],
    depan: [
        { offset: 0, opacity: 0, transform: 'translateY(14px) scale(.96)', easing: ease.keluar },
        { offset: 0.12, opacity: 1, transform: 'translateY(0) scale(1)' },
        { offset: 0.8, opacity: 1, transform: 'translateY(0) scale(1)', easing: ease.keluar },
        { offset: 0.94, opacity: 0, transform: 'translate(70px, -6px) rotate(8deg)' },
        { offset: 1, opacity: 0, transform: 'translateY(14px) scale(.96)' },
    ],
    tengah: [
        { offset: 0, transform: 'translate(-6px, 8px) rotate(-5deg)' },
        { offset: 0.8, transform: 'translate(-6px, 8px) rotate(-5deg)', easing: ease.keluar },
        { offset: 0.96, transform: 'translate(-2px, 3px) rotate(-1.5deg)' },
        { offset: 1, transform: 'translate(-6px, 8px) rotate(-5deg)' },
    ],
    belakang: [
        { offset: 0, transform: 'translate(8px, 14px) rotate(6deg)' },
        { offset: 0.8, transform: 'translate(8px, 14px) rotate(6deg)', easing: ease.keluar },
        { offset: 0.96, transform: 'translate(4px, 10px) rotate(3deg)' },
        { offset: 1, transform: 'translate(8px, 14px) rotate(6deg)' },
    ],
    tanda: [
        { offset: 0, opacity: 0, transform: 'scale(.4)' },
        { offset: 0.52, opacity: 0, transform: 'scale(.4)', easing: ease.lentur },
        { offset: 0.62, opacity: 1, transform: 'scale(1)' },
        { offset: 0.8, opacity: 1, transform: 'scale(1)' },
        { offset: 0.9, opacity: 0, transform: 'scale(1)' },
        { offset: 1, opacity: 0, transform: 'scale(.4)' },
    ],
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

// Semak setiap bingkai semasa menamatkan: tutup sebaik cop selesai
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
    if (kurangGerak.value) return // keadaan statik ditetapkan oleh CSS
    for (const [nama, kf] of Object.entries(SKRIP)) {
        const el = akar.querySelector(`[data-a="${nama}"]`)
        if (el) animasi.push(el.animate(kf, { duration: KITARAN, iterations: Infinity, fill: 'both' }))
    }
}

const mula = async () => {
    menamatkan = false
    hentiSemakan()
    nampak.value = true
    await nextTick()
    // Elemen baharu (atau dibuka semula semasa pudar keluar): bina semula dari awal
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
             class="fixed inset-0 z-[9999] flex items-center justify-center overflow-hidden bg-white/10 backdrop-blur-[6px] dark:bg-black/10">

            <!-- Latar: cahaya lembut di tengah + grid titik samar -->
            <div class="latar pointer-events-none absolute inset-0" aria-hidden="true"></div>

            <div class="relative flex flex-col items-center">
                <!-- PENTAS COP -->
                <div ref="pentas" class="pentas" :class="{ statik: kurangGerak }" aria-hidden="true">
                    <div class="timbunan" data-a="timbunan">
                        <div class="dokumen dokumen-belakang" data-a="belakang"></div>
                        <div class="dokumen dokumen-tengah" data-a="tengah"></div>
                        <div class="dokumen dokumen-depan" data-a="depan">
                            <div class="flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full bg-[#6D45D9]"></span>
                                <span class="h-1.5 w-16 rounded-full bg-[#3B2275]/70"></span>
                            </div>
                            <div class="mt-3 space-y-1.5">
                                <span class="garis w-[88%]"></span>
                                <span class="garis w-[72%]"></span>
                                <span class="garis w-[80%]"></span>
                                <span class="garis w-[56%]"></span>
                            </div>
                            <!-- tempat cop -->
                            <div class="ruang-cop">
                                <span class="bayang" data-a="bayang"></span>
                                <span class="riak" data-a="riak"></span>
                                <span class="riak riak-2" data-a="riak2"></span>
                            </div>
                            <!-- tanda sah selepas dicop -->
                            <span class="tanda" data-a="tanda">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5" /></svg>
                            </span>
                        </div>
                        <!-- Logo KPN: mengecop dokumen depan -->
                        <img :src="LOGO" alt="" class="logo" data-a="logo" draggable="false">
                    </div>
                </div>

                <!-- JENAMA -->
                <div class="jenama mt-7 text-center">
                    <h2 class="text-[26px] sm:text-[32px] font-semibold leading-tight tracking-[-0.025em] text-[#1C1A22] dark:text-[#EEEBFA] [text-wrap:balance]">
                        Sistem Pegawai Bertugas
                    </h2>
                    <p class="mt-2 text-[11px] sm:text-xs font-medium uppercase tracking-[0.24em] text-[#7A3FD1] dark:text-[#B48CFF]">
                        Kementerian Perpaduan Negara
                    </p>
                </div>

                <!-- STATUS: tiga titik bergilir -->
                <div class="mt-6 flex items-center gap-2 text-[13px] font-medium text-[#6B6675] dark:text-[#A9A4C0]">
                    <span class="titik-titik" aria-hidden="true"><i></i><i></i><i></i></span>
                    {{ mod === 'penuh' ? 'Memuatkan sistem' : 'Memuatkan' }}
                </div>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
/* Latar lutsinar: halaman di belakang masih kelihatan (kabur), cuma cahaya lilac lembut di tengah */
.latar {
    background: radial-gradient(30% 28% at 50% 42%, rgba(124, 77, 255, .16) 0%, rgba(124, 77, 255, 0) 70%);
}

/* ---- Pentas ---- */
.pentas {
    position: relative;
    width: 280px;
    height: 330px;
    display: grid;
    place-items: end center;
}
@media (min-width: 640px) {
    .pentas { transform: scale(1.15); margin-block: 24px; }
}
.timbunan {
    position: relative;
    width: 170px;
    height: 210px;
    margin-bottom: 14px;
    transform-origin: 50% 100%;
}
.dokumen {
    position: absolute;
    inset: 0;
    border-radius: 18px;
}
/* Tona lilac berlapis: depan paling cerah, belakang paling dalam */
.dokumen-belakang {
    background: linear-gradient(180deg, #6E54C2 0%, #5A42A8 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .18), 0 18px 34px -18px rgba(60, 35, 130, .55);
    transform: translate(8px, 14px) rotate(6deg);
}
.dokumen-tengah {
    background: linear-gradient(180deg, #9C86E6 0%, #8670D6 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .24), 0 18px 34px -18px rgba(60, 35, 130, .5);
    transform: translate(-6px, 8px) rotate(-5deg);
}
.dokumen-depan {
    padding: 18px 16px;
    background: linear-gradient(180deg, #E3D9FB 0%, #CDBEF3 100%);
    box-shadow:
        inset 0 1px 0 rgba(255, 255, 255, .55),
        inset 0 0 0 1px rgba(255, 255, 255, .18),
        0 22px 40px -18px rgba(60, 35, 130, .55);
}
.garis { display: block; height: 6px; border-radius: 999px; background: rgba(59, 34, 117, .16); }

.ruang-cop {
    position: absolute;
    left: 50%;
    bottom: 26px;
    width: 92px;
    height: 92px;
    transform: translateX(-50%);
    display: grid;
    place-items: center;
}
.bayang {
    position: absolute;
    width: 86px;
    height: 86px;
    border-radius: 999px;
    background: radial-gradient(closest-side, rgba(43, 26, 92, .7), rgba(43, 26, 92, 0));
    opacity: 0;
}
/* Riak hentakan: emas jata */
.riak {
    position: absolute;
    width: 90px;
    height: 90px;
    border-radius: 999px;
    border: 2px solid #7A3FD1;
    box-shadow: 0 0 16px rgba(122, 63, 209, .35);
    opacity: 0;
}
.riak-2 { border-width: 1px; border-color: #A78BFA; box-shadow: none; }

.tanda {
    position: absolute;
    right: 12px;
    top: 14px;
    display: grid;
    place-items: center;
    width: 22px;
    height: 22px;
    border-radius: 999px;
    color: #E8FFF3;
    background: #1F9D61;
    box-shadow: 0 0 0 3px #D8CCF8, 0 6px 14px -4px rgba(31, 157, 97, .7);
    opacity: 0;
}
.tanda svg { width: 12px; height: 12px; }

/* Logo duduk tepat di atas ruang cop (pusat: 210 - 26 - 46 = 138px dari atas dokumen) */
.logo {
    position: absolute;
    left: 50%;
    top: 138px;
    width: 96px;
    height: 96px;
    margin: -48px 0 0 -48px;
    object-fit: contain;
    filter: drop-shadow(0 8px 12px rgba(40, 20, 90, .3));
    user-select: none;
    opacity: 0;
    z-index: 5;
}

/* Gerak dikurangkan: keadaan akhir statik (dokumen sudah dicop) */
.statik .logo { opacity: 1; }
.statik .bayang { opacity: .16; }
.statik .tanda { opacity: 1; }

/* ---- Jenama ---- */
.jenama { animation: naik 600ms cubic-bezier(.2, 0, 0, 1) both 120ms; }
@keyframes naik {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: none; }
}

/* Tiga titik bergilir */
.titik-titik { display: inline-flex; gap: 3px; }
.titik-titik i {
    width: 5px;
    height: 5px;
    border-radius: 999px;
    background: #7A3FD1;
    animation: denyut 1.2s ease-in-out infinite;
}
.titik-titik i:nth-child(2) { animation-delay: .15s; }
.titik-titik i:nth-child(3) { animation-delay: .3s; }
@keyframes denyut {
    0%, 80%, 100% { opacity: .25; transform: scale(.8); }
    40% { opacity: 1; transform: scale(1); }
}

.dark .titik-titik i { background: #B48CFF; }
.dark .riak { border-color: #B48CFF; }

@media (prefers-reduced-motion: reduce) {
    .jenama, .titik-titik i { animation: none; }
}
</style>
