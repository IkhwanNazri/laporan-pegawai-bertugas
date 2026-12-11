<script setup>
import { Link } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'

// Pratonton hiasan sahaja (bukan data sebenar)
const SYIF = [
    { masa: '08:00', nama: 'w-14', warna: 'bg-[#7A3FD1]', lembut: 'bg-[#7A3FD1]/12', inisial: 'AH' },
    { masa: '13:00', nama: 'w-10', warna: 'bg-[#A78BFA]', lembut: 'bg-[#A78BFA]/15', inisial: 'NS' },
    { masa: '18:00', nama: 'w-12', warna: 'bg-[#4B2E91]', lembut: 'bg-[#4B2E91]/10', inisial: 'RZ' },
]
const HARI = ['I', 'S', 'R', 'K', 'J', 'S', 'A']
// Blok giliran mingguan: [lajur hari, baris mula (0-3), tinggi (1-3), warna]
const BLOK = [
    [0, 0, 2, '#FF7A1A'], [1, 1, 2, '#FFB067'], [2, 0, 1, '#FF7A1A'], [2, 2, 2, '#F43F5E'],
    [3, 0, 3, '#FFB067'], [4, 1, 2, '#FF7A1A'], [5, 2, 1, '#FDA4AF'], [6, 0, 1, '#E5E1EA'],
]
</script>

<template>
    <AppLayout>
        <div class="mx-auto w-full max-w-4xl pt-2 pb-12">
            <header class="masuk">
                <h1
                    class="text-[28px] font-semibold leading-[1.15] tracking-[-0.025em] text-[#1C1A22] dark:text-[#EEEBFA]">
                    Jadual</h1>
                <p class="mt-1.5 text-[15px] text-[#6B6675] dark:text-[#8F8AA8]">Pilih jenis jadual yang ingin diurus.
                </p>
            </header>

            <div class="mt-8 grid gap-6 md:grid-cols-2">
                <!-- ============ HARIAN ============ -->
                <Link href="/pka/jadual/harian" class="kad kad-ungu masuk group" style="--tunda: 60ms">
                    <div class="pentas pentas-ungu">
                        <!-- helaian belakang: terbentang bila hover -->
                        <span class="helai-belakang helai-1 bg-[#C4B5FD]"></span>
                        <span class="helai-belakang helai-2 bg-[#DDD6FE]"></span>

                        <div class="helai-depan">
                            <div class="flex items-start gap-3">
                                <div class="text-center">
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.08em] text-[#7A3FD1]">Isn
                                    </p>
                                    <p
                                        class="-mt-0.5 text-[30px] font-semibold leading-none tracking-[-0.04em] tabular-nums text-[#1C1A22]">
                                        15</p>
                                </div>
                                <div class="mt-0.5 min-w-0 flex-1 space-y-1.5">
                                    <div v-for="(s, i) in SYIF" :key="s.masa" class="baris-syif flex items-center gap-2"
                                        :style="{ '--i': i }">
                                        <span class="w-8 shrink-0 text-[9px] font-medium tabular-nums text-[#9A95A3]">{{
                                            s.masa }}</span>
                                        <span :class="s.lembut"
                                            class="flex flex-1 items-center gap-1.5 rounded-md py-1 pl-1 pr-2">
                                            <span :class="s.warna" class="h-4 w-[3px] shrink-0 rounded-full"></span>
                                            <span :class="s.nama" class="h-1.5 rounded-full bg-[#1C1A22]/55"></span>
                                            <span
                                                class="ml-auto grid size-4 place-items-center rounded-full bg-white text-[7px] font-semibold text-[#4B2E91] shadow-[0_0_0_1px_rgba(75,46,145,.12)]">{{
                                                    s.inisial }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="isi">
                        <p class="label"><span class="titik"></span>Satu Hari</p>
                        <h2 class="tajuk">Jadual harian</h2>
                        <p class="huraian">Tetapkan pegawai bertugas untuk satu tarikh, mengikut bahagian dan aras.</p>
                        <span class="pautan">
                            Buka jadual harian
                            <svg class="anak-panah size-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </span>
                    </div>
                </Link>

                <!-- ============ MINGGUAN ============ -->
                <Link href="/pka/jadual/mingguan" class="kad kad-oren masuk group" style="--tunda: 120ms">
                    <div class="pentas pentas-oren">
                        <span class="helai-belakang helai-1 bg-[#FDBA74]"></span>
                        <span class="helai-belakang helai-2 bg-[#FED7AA]"></span>

                        <div class="helai-depan">
                            <div class="grid grid-cols-7 gap-1">
                                <span v-for="(h, i) in HARI" :key="'h' + i"
                                    :class="i === 3 ? 'bg-[#1C1A22] text-white' : 'text-[#9A95A3]'"
                                    class="mx-auto grid size-[18px] place-items-center rounded-full text-[9px] font-semibold">{{
                                        h }}</span>
                            </div>
                            <div class="relative mt-2 grid h-[84px] grid-cols-7 gap-1">
                                <!-- garis jam -->
                                <span v-for="n in 3" :key="'g' + n"
                                    class="pointer-events-none absolute inset-x-0 border-t border-dashed border-[#ECE9F1]"
                                    :style="{ top: `${n * 25}%` }"></span>
                                <div v-for="(h, hari) in HARI" :key="'l' + hari" class="relative">
                                    <span v-for="(b, i) in BLOK.filter((x) => x[0] === hari)" :key="'b' + i"
                                        class="blok"
                                        :style="{ top: `${b[1] * 25}%`, height: `calc(${b[2] * 25}% - 3px)`, background: b[3], '--i': hari }"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="isi">
                        <p class="label"><span class="titik"></span>Satu Minggu</p>
                        <h2 class="tajuk">Jadual mingguan</h2>
                        <p class="huraian">Susun giliran untuk seminggu sekali gus. Mudah dipantau untuk jangka panjang.
                        </p>
                        <span class="pautan">
                            Buka jadual mingguan
                            <svg class="anak-panah size-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </span>
                    </div>
                </Link>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* ---- Kad: bentuk sama dengan kad papan pemuka (30px / squircle 56px) ---- */
.kad {
    display: flex;
    flex-direction: column;
    padding: 8px;
    border-radius: 30px;
    background: rgba(255, 255, 255, .82);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .85), 0 12px 30px -22px rgba(60, 35, 130, .4);
    transition: transform 180ms cubic-bezier(.2, 0, 0, 1), box-shadow 240ms ease;
    -webkit-tap-highlight-color: transparent;
}

.kad-ungu {
    --aksen: #7A3FD1;
}

.kad-oren {
    --aksen: #EA580C;
}

.kad:hover {
    box-shadow: inset 0 0 0 1px #fff, 0 24px 44px -26px rgba(60, 35, 130, .5);
}

.kad:active {
    transform: scale(.98);
    transition-duration: 90ms;
}

.kad:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 3px;
}

/* ---- Pentas pratonton: jejari sepusat (30 - 8 = 22) ---- */
.pentas {
    position: relative;
    overflow: hidden;
    height: 200px;
    display: grid;
    place-items: center;
    border-radius: 22px;
    isolation: isolate;
}

/* Warna lembut + cahaya dari satu sudut (bukan gradient pelangi) */
.pentas-ungu {
    background:
        radial-gradient(120% 90% at 100% 0%, rgba(255, 255, 255, .7) 0%, rgba(255, 255, 255, 0) 55%),
        #EDE6FC;
}

.pentas-oren {
    background:
        radial-gradient(120% 90% at 0% 0%, rgba(255, 255, 255, .7) 0%, rgba(255, 255, 255, 0) 55%),
        #FFEEDF;
}

/* Butiran halus: grid titik samar */
.pentas::before {
    content: '';
    position: absolute;
    inset: 0;
    z-index: -1;
    background-image: radial-gradient(rgba(28, 26, 34, .08) 1px, transparent 1px);
    background-size: 14px 14px;
    mask-image: linear-gradient(180deg, #000 0%, transparent 85%);
}

/* ---- Helaian bertindan ---- */
.helai-depan,
.helai-belakang {
    grid-area: 1 / 1;
    width: 228px;
    border-radius: 16px;
    transition: transform 380ms cubic-bezier(.2, 0, 0, 1);
}

.helai-depan {
    position: relative;
    z-index: 2;
    padding: 14px;
    background: #fff;
    box-shadow:
        0 0 0 1px rgba(28, 26, 34, .05),
        0 1px 2px rgba(28, 26, 34, .06),
        0 14px 28px -14px rgba(28, 26, 34, .28);
}

.helai-belakang {
    height: 118px;
    box-shadow: 0 0 0 1px rgba(28, 26, 34, .04);
}

.helai-1 {
    z-index: 1;
    transform: translateY(10px) scale(.94);
}

.helai-2 {
    z-index: 0;
    transform: translateY(19px) scale(.88);
}

/* Hover: helaian depan naik, helaian belakang terbentang seperti kad di tangan */
.kad:hover .helai-depan {
    transform: translateY(-6px);
}

.kad:hover .helai-1 {
    transform: translate(-22px, 6px) rotate(-6deg) scale(.96);
}

.kad:hover .helai-2 {
    transform: translate(24px, 10px) rotate(7deg) scale(.92);
}

.baris-syif {
    transition: transform 300ms cubic-bezier(.2, 0, 0, 1);
    transition-delay: calc(var(--i) * 35ms);
}

.kad:hover .baris-syif {
    transform: translateX(2px);
}

.blok {
    position: absolute;
    inset-inline: 0;
    border-radius: 5px;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .35);
    transform-origin: top;
    transition: transform 320ms cubic-bezier(.2, 0, 0, 1);
    transition-delay: calc(var(--i) * 25ms);
}

.kad:hover .blok {
    transform: scaleY(1.06);
}

/* ---- Teks ---- */
.isi {
    padding: 18px 16px 14px;
}

.label {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 500;
    color: var(--aksen);
}

.titik {
    width: 6px;
    height: 6px;
    border-radius: 999px;
    background: var(--aksen);
}

.tajuk {
    margin-top: 6px;
    font-size: 20px;
    font-weight: 600;
    line-height: 1.2;
    letter-spacing: -0.02em;
    color: #1C1A22;
}

.huraian {
    margin-top: 6px;
    font-size: 14px;
    line-height: 1.55;
    color: #6B6675;
    text-wrap: pretty;
}

.pautan {
    margin-top: 16px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 14px;
    font-weight: 600;
    color: var(--aksen);
}

.anak-panah {
    transition: transform 220ms cubic-bezier(.2, 0, 0, 1);
}

.kad:hover .anak-panah {
    transform: translateX(3px);
}

/* ---- Masuk: naik & pudar, berperingkat ---- */
.masuk {
    animation: masuk 460ms cubic-bezier(.2, 0, 0, 1) both;
    animation-delay: var(--tunda, 0ms);
}

@keyframes masuk {
    from {
        opacity: 0;
        transform: translateY(10px);
    }

    to {
        opacity: 1;
        transform: none;
    }
}

@supports (corner-shape: squircle) {
    .kad {
        border-radius: 56px;
        corner-shape: squircle;
    }

    .pentas {
        border-radius: 44px;
        corner-shape: squircle;
    }

    .helai-depan,
    .helai-belakang {
        border-radius: 26px;
        corner-shape: squircle;
    }
}

/* ---- Mod gelap ---- */
.dark .kad {
    background: #1A1826;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .06);
}

.dark .kad:hover {
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .1), 0 18px 36px -22px rgba(0, 0, 0, .85);
}

.dark .pentas-ungu {
    background: radial-gradient(120% 90% at 100% 0%, rgba(180, 140, 255, .14) 0%, transparent 55%), #221D35;
}

.dark .pentas-oren {
    background: radial-gradient(120% 90% at 0% 0%, rgba(255, 140, 60, .14) 0%, transparent 55%), #2A1F1A;
}

.dark .pentas::before {
    background-image: radial-gradient(rgba(255, 255, 255, .06) 1px, transparent 1px);
}

.dark .helai-belakang {
    opacity: .35;
}

.dark .tajuk {
    color: #EEEBFA;
}

.dark .huraian {
    color: #A9A4C0;
}

.dark .kad-ungu {
    --aksen: #B48CFF;
}

.dark .kad-oren {
    --aksen: #FB923C;
}

@media (prefers-reduced-motion: reduce) {
    .masuk {
        animation: none;
    }

    .kad,
    .helai-depan,
    .helai-belakang,
    .baris-syif,
    .blok,
    .anak-panah {
        transition: none;
    }

    .kad:active,
    .kad:hover .helai-depan,
    .kad:hover .baris-syif,
    .kad:hover .blok,
    .kad:hover .anak-panah {
        transform: none;
    }

    .kad:hover .helai-1 {
        transform: translateY(10px) scale(.94);
    }

    .kad:hover .helai-2 {
        transform: translateY(19px) scale(.88);
    }
}
</style>
