<script setup>
/**
 * Loading nota 3D: pindah halaman melalui sidebar, dan log masuk (prop show, dalam Login.vue).
 * Tiga bar diisi satu demi satu, kotak ditanda bila bar penuh.
 * Loading ditutup bila halaman siap DAN ketiga-tiga bar penuh.
 */
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import '@fontsource/open-sauce-one/800.css'
import { ambilTandaSidebar } from '../../composables/useLoadingSidebar.js'

const props = defineProps({
    show: { type: Boolean, default: false },
})

const JATA = '/asset/emel/jata-negara.png'
const MS_SEBAR = 450 // masa mengisi satu bar
const JEDA_TUTUP = 300 // beri masa tanda terakhir dilihat
const HAD_MENUNGGU = 2.9 // bar terakhir tahan di 90% selagi halaman belum siap

const papar = ref(false)
const kemajuan = ref(0) // 0..3 (bilangan bar penuh)
let lawatanSidebar = false
let siap = false
let bingkai = 0
let pemasa = null

const isi = (i) => Math.min(1, Math.max(0, kemajuan.value - i))
// Count-up pada tajuk: setiap huruf mengira naik dari "A" ke huruf sebenar, siap dari kiri ke kanan
// mengikut kemajuan bar
const TAJUK = 'Sistem Pegawai Bertugas'
const huruf = computed(() => [...TAJUK].map((sebenar, i) => {
    const t = Math.min(1, kemajuan.value / 3 / ((i + 1) / TAJUK.length))
    const asas = sebenar >= 'a' ? 97 : 65
    const kini = sebenar === ' ' ? ' ' : String.fromCharCode(asas + Math.round((sebenar.charCodeAt(0) - asas) * t * (2 - t)))
    return { sebenar, kini }
}))

const berhenti = () => {
    cancelAnimationFrame(bingkai)
    clearTimeout(pemasa)
}

const jalan = () => {
    let lalu = performance.now()
    const langkah = (kini) => {
        const had = siap ? 3 : HAD_MENUNGGU
        kemajuan.value = Math.min(had, kemajuan.value + Math.max(0, kini - lalu) / MS_SEBAR)
        lalu = kini
        // Log masuk (show): kekal sehingga halaman bertukar atau show jadi false
        if (kemajuan.value >= 3) pemasa = setTimeout(() => { papar.value = props.show }, JEDA_TUTUP)
        else bingkai = requestAnimationFrame(langkah)
    }
    bingkai = requestAnimationFrame(langkah)
}

watch(() => props.show, (tunjuk) => {
    berhenti()
    papar.value = tunjuk
    if (!tunjuk) return
    siap = true
    kemajuan.value = 0
    jalan()
})

const nyahMula = router.on('start', (e) => {
    const visit = e.detail.visit
    if (visit.prefetch || visit.async) return
    if (!ambilTandaSidebar()) return
    berhenti()
    lawatanSidebar = true
    siap = false
    kemajuan.value = 0
    papar.value = true
    jalan()
})

const nyahTamat = router.on('finish', (e) => {
    const visit = e.detail.visit
    if (!lawatanSidebar || visit.prefetch || visit.async) return
    lawatanSidebar = false
    siap = true
})

onBeforeUnmount(() => {
    berhenti()
    nyahMula()
    nyahTamat()
})
</script>

<template>
    <Transition enter-active-class="transition-opacity duration-200" enter-from-class="opacity-0"
                leave-active-class="transition-opacity duration-300" leave-to-class="opacity-0">
        <div v-if="papar" role="status" aria-live="polite" aria-label="Memuatkan" class="latar">
            <div class="pentas">
                <div class="nota">
                    <img :src="JATA" alt="" draggable="false" class="jata" />
                    <p class="kementerian">KEMENTERIAN<br>PERPADUAN NEGARA</p>
                    <span class="sempadan" />

                    <div v-for="i in 3" :key="i" class="baris">
                        <span class="kotak">
                            <svg viewBox="0 0 24 24" :class="{ ada: isi(i - 1) === 1 }" aria-hidden="true"><path d="M5 12.5l5 5L20 6" /></svg>
                        </span>
                        <span class="alur"><span class="bar" :style="{ width: `${isi(i - 1) * 100}%` }" /></span>
                    </div>
                </div>

                <!-- klip pengikat: dilukis ikut gambar rujukan -->
                <svg class="klip" viewBox="140 40 390 440" aria-hidden="true">
                    <defs>
                        <linearGradient id="klip-badan" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#5f22a3" /><stop offset="1" stop-color="#40127a" />
                        </linearGradient>
                        <linearGradient id="klip-bibir" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#54198f" /><stop offset=".35" stop-color="#a866e6" /><stop offset="1" stop-color="#3d0f72" />
                        </linearGradient>
                    </defs>
                    <rect x="150" y="270" width="370" height="185" rx="10" fill="url(#klip-badan)" />
                    <rect x="147" y="262" width="373" height="34" rx="12" fill="url(#klip-bibir)" />
                    <path d="M150 440 Q150 432 160 432 H246 L240 468 H162 Q150 468 150 456 Z M424 432 H508 Q520 432 520 444 V456 Q520 468 508 468 H430 Z M262 440 H408 L386 466 H284 Z" fill="url(#klip-bibir)" />
                    <!-- dua dawai: gelung atas, leher mencerut, kaki mengembang -->
                    <g fill="none" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M252 434 C268 370 282 292 290 236 C295 192 278 170 254 143 C228 112 236 90 272 72 C310 54 366 54 400 74 C436 94 450 114 424 144 C400 172 381 190 385 236 C392 300 406 376 420 434" stroke="#6f6b7d" stroke-width="21" />
                        <path d="M252 434 C268 370 282 292 290 236 C295 192 278 170 254 143 C228 112 236 90 272 72 C310 54 366 54 400 74 C436 94 450 114 424 144 C400 172 381 190 385 236 C392 300 406 376 420 434" stroke="#d9d7e0" stroke-width="12" />
                        <path d="M252 434 C268 370 282 292 290 236 C295 192 278 170 254 143 C228 112 236 90 272 72 C310 54 366 54 400 74 C436 94 450 114 424 144 C400 172 381 190 385 236 C392 300 406 376 420 434" stroke="#fff" stroke-width="3" />
                    </g>
                </svg>
            </div>

            <h2 class="tajuk" :aria-label="TAJUK">
                <span v-for="(h, i) in huruf" :key="i" class="huruf" aria-hidden="true">{{ h.sebenar }}<span>{{ h.kini }}</span></span>
            </h2>
        </div>
    </Transition>
</template>

<style scoped>
.latar {
    position: fixed; inset: 0; z-index: 9999; display: flex; flex-direction: column; align-items: center; justify-content: center;
    background: rgba(255, 255, 255, .35); -webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px);
}
.pentas { position: relative; width: min(330px, 86vw); padding-top: 62px; }

/* nota putih: hujung kanan bawah bergulung */
.nota {
    position: relative; display: flex; flex-direction: column; align-items: center; padding: 56px 36px 68px; border-radius: 34px;
    background: linear-gradient(160deg, #fff, #f1eef6);
    box-shadow: inset 0 2px 0 #fff, inset 0 -5px 10px rgba(74, 29, 143, .08), 0 6px 0 #e6e4ea, 0 30px 45px -12px rgba(52, 16, 108, .45);
}
.nota::after {
    content: ""; position: absolute; right: -1px; bottom: -7px; width: 62px; height: 62px; border-radius: 18px 0 30px 0;
    background: linear-gradient(315deg, #f1eef6 0 50%, #e4e2e8 50%, #fff 78%);
    box-shadow: -6px -6px 12px -6px rgba(52, 16, 108, .3);
}

.jata { width: 96px; height: auto; }
.kementerian { margin-top: 8px; text-align: center; font-size: 17px; font-weight: 800; line-height: 1.2; color: #16131d; }
.sempadan { width: 90px; height: 3px; margin: 10px 0 8px; border-radius: 3px; background: #6d31c4; }

.baris { display: flex; align-items: center; gap: 14px; width: 100%; margin-top: 14px; }
.kotak { flex: none; width: 24px; height: 24px; border: 3px solid #6d31c4; border-radius: 7px; background: #fff; box-shadow: 0 3px 6px rgba(74, 29, 143, .2); }
.kotak svg { display: block; width: 100%; height: 100%; overflow: visible; fill: none; stroke: #6d31c4; stroke-width: 4; stroke-linecap: round; stroke-linejoin: round; }
.kotak path { stroke-dasharray: 24; stroke-dashoffset: 24; }
.kotak svg.ada path { stroke-dashoffset: 0; transition: stroke-dashoffset .25s ease-out; }

.alur { flex: 1; height: 12px; padding: 2px; border-radius: 12px; background: #e2dfe8; box-shadow: inset 0 2px 3px rgba(22, 19, 29, .18); }
.bar { display: block; height: 100%; border-radius: 8px; background: linear-gradient(#9b5cf0, #5b21b6); }

.klip { position: absolute; top: -3px; left: 50%; width: 89px; translate: -50% 0; filter: drop-shadow(0 8px 6px rgba(52, 16, 108, .35)); }
.tajuk { font-family: 'Open Sauce One', sans-serif; margin-top: 30px; font-size: clamp(22px, 7vw, 32px); font-weight: 800; white-space: nowrap; color: #2a0a5e; }
/* Lebar ikut huruf sebenar supaya tajuk tidak bergegar semasa mengira */
.huruf { position: relative; display: inline-block; white-space: pre; color: transparent; }
.huruf span { position: absolute; inset: 0; text-align: center; color: #2a0a5e; }

:global(.dark .latar) { background: rgba(15, 14, 23, .5); }
:global(.dark .latar .huruf span) { color: #eeebfa; }
</style>
