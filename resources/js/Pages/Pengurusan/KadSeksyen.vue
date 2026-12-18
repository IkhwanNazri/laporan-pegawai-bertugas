<script setup>
import { Link } from '@inertiajs/vue3'

/**
 * Kad seksyen gaya Pilihan.vue: pentas ilustrasi bertindan + label, tajuk, huraian dan pautan "Buka".
 * Ilustrasi diletak dalam slot `pratonton`.
 */
defineProps({
    cahaya: { type: Boolean, default: false }, // spotlight ikut tetikus (gaya Vue Bits SpotlightCard)
    warna: { type: String, default: 'ungu' }, // ungu | oren
    label: { type: String, required: true },
    tajuk: { type: String, required: true },
    huraian: { type: String, default: '' },
    pautan: { type: String, default: 'Buka' },
    href: { type: String, required: true },
    tunda: { type: String, default: '0ms' },
})

// Letak pusat cahaya di tetikus (pemboleh ubah CSS sahaja, tiada render semula)
const gerakCahaya = (e) => {
    const k = e.currentTarget.getBoundingClientRect()
    e.currentTarget.style.setProperty('--sx', `${e.clientX - k.left}px`)
    e.currentTarget.style.setProperty('--sy', `${e.clientY - k.top}px`)
}
</script>

<template>
    <Link :href="href" :class="['kad masuk', `kad-${warna}`, { 'ada-cahaya': cahaya }]" :style="{ '--tunda': tunda }"
        @pointermove="cahaya && gerakCahaya($event)">
        <span v-if="cahaya" class="cahaya" aria-hidden="true"></span>
        <div :class="['pentas', `pentas-${warna}`]">
            <span :class="['helai-belakang helai-1', warna === 'ungu' ? 'bg-[#C4B5FD]' : 'bg-[#FDBA74]']"></span>
            <span :class="['helai-belakang helai-2', warna === 'ungu' ? 'bg-[#DDD6FE]' : 'bg-[#FED7AA]']"></span>
            <div class="helai-depan">
                <slot name="pratonton" />
            </div>
        </div>

        <div class="isi">
            <p class="label"><span class="titik"></span>{{ label }}</p>
            <h2 class="tajuk">{{ tajuk }}</h2>
            <p v-if="huraian" class="huraian">{{ huraian }}</p>
            <span class="pautan">
                {{ pautan }}
                <svg class="anak-panah size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </span>
        </div>
    </Link>
</template>

<style scoped>
.kad {
    display: flex;
    flex-direction: column;
    padding: 8px;
    border-radius: 30px;
    background: rgba(255, 255, 255, .82);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .85), 0 12px 30px -22px rgba(60, 35, 130, .4);
    transition: transform 180ms cubic-bezier(.2, 0, 0, 1), box-shadow 240ms ease;
    -webkit-tap-highlight-color: transparent;
    text-align: left;
}
.kad-ungu { --aksen: #7A3FD1; }
.kad-oren { --aksen: #EA580C; }
.kad:hover { box-shadow: inset 0 0 0 1px #fff, 0 24px 44px -26px rgba(60, 35, 130, .5); }
.kad:active { transform: scale(.98); transition-duration: 90ms; }
.kad:focus-visible { outline: 2px solid var(--aksen); outline-offset: 3px; }

/* Spotlight: lapisan cahaya mengikut tetikus, hanya bila prop `cahaya` */
.ada-cahaya { position: relative; --sx: 50%; --sy: 30%; }
.kad-ungu { --cahaya: rgba(122, 63, 209, .16); }
.kad-oren { --cahaya: rgba(234, 88, 12, .16); }
.cahaya {
    position: absolute;
    inset: 0;
    z-index: 3;
    border-radius: inherit;
    pointer-events: none;
    opacity: 0;
    transition: opacity 260ms ease;
    background: radial-gradient(circle 240px at var(--sx) var(--sy), var(--cahaya), transparent 70%);
}
.ada-cahaya:hover .cahaya { opacity: 1; }
@media (hover: none) { .cahaya { display: none; } }

.pentas {
    position: relative;
    overflow: hidden;
    height: 168px;
    display: grid;
    place-items: center;
    border-radius: 22px;
    isolation: isolate;
}
.pentas-ungu { background: radial-gradient(120% 90% at 100% 0%, rgba(255,255,255,.7) 0%, rgba(255,255,255,0) 55%), #EDE6FC; }
.pentas-oren { background: radial-gradient(120% 90% at 0% 0%, rgba(255,255,255,.7) 0%, rgba(255,255,255,0) 55%), #FFEEDF; }
.pentas::before {
    content: '';
    position: absolute;
    inset: 0;
    z-index: -1;
    background-image: radial-gradient(rgba(28, 26, 34, .08) 1px, transparent 1px);
    background-size: 14px 14px;
    mask-image: linear-gradient(180deg, #000 0%, transparent 85%);
}

.helai-depan, .helai-belakang {
    grid-area: 1 / 1;
    width: 208px;
    border-radius: 16px;
    transition: transform 380ms cubic-bezier(.2, 0, 0, 1);
}
.helai-depan {
    position: relative;
    z-index: 2;
    padding: 11px;
    background: #fff;
    box-shadow: 0 0 0 1px rgba(28,26,34,.05), 0 1px 2px rgba(28,26,34,.06), 0 14px 28px -14px rgba(28,26,34,.28);
}
.helai-belakang { height: 96px; box-shadow: 0 0 0 1px rgba(28,26,34,.04); }
.helai-1 { z-index: 1; transform: translateY(10px) scale(.94); }
.helai-2 { z-index: 0; transform: translateY(18px) scale(.88); }
.kad:hover .helai-depan { transform: translateY(-6px); }
.kad:hover .helai-1 { transform: translate(-14px, 5px) rotate(-6deg) scale(.96); }
.kad:hover .helai-2 { transform: translate(15px, 8px) rotate(7deg) scale(.92); }

.isi { padding: 14px 12px 10px; }
.label { display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 500; color: var(--aksen); }
.titik { width: 6px; height: 6px; border-radius: 999px; background: var(--aksen); }
.tajuk { margin-top: 4px; font-size: 17px; font-weight: 600; line-height: 1.2; letter-spacing: -0.02em; color: #1C1A22; }
.huraian { margin-top: 4px; font-size: 13px; line-height: 1.5; color: #6B6675; text-wrap: pretty; }
.pautan { margin-top: 12px; display: inline-flex; align-items: center; gap: 6px; font-size: 14px; font-weight: 600; color: var(--aksen); }
.anak-panah { transition: transform 220ms cubic-bezier(.2, 0, 0, 1); }
.kad:hover .anak-panah { transform: translateX(3px); }

.masuk { animation: masuk 460ms cubic-bezier(.2, 0, 0, 1) both; animation-delay: var(--tunda, 0ms); }
@keyframes masuk { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }

@supports (corner-shape: squircle) {
    .kad { border-radius: 56px; corner-shape: squircle; }
    .pentas { border-radius: 44px; corner-shape: squircle; }
    .helai-depan, .helai-belakang { border-radius: 26px; corner-shape: squircle; }
}

.dark .kad { background: #1A1826; box-shadow: inset 0 0 0 1px rgba(255,255,255,.06); }
.dark .kad:hover { box-shadow: inset 0 0 0 1px rgba(255,255,255,.1), 0 18px 36px -22px rgba(0,0,0,.85); }
.dark .pentas-ungu { background: radial-gradient(120% 90% at 100% 0%, rgba(180,140,255,.14) 0%, transparent 55%), #221D35; }
.dark .pentas-oren { background: radial-gradient(120% 90% at 0% 0%, rgba(255,140,60,.14) 0%, transparent 55%), #2A1F1A; }
.dark .pentas::before { background-image: radial-gradient(rgba(255,255,255,.06) 1px, transparent 1px); }
.dark .helai-belakang { opacity: .35; }
.dark .tajuk { color: #EEEBFA; }
.dark .huraian { color: #A9A4C0; }
.dark .kad-ungu { --aksen: #B48CFF; }
.dark .kad-oren { --aksen: #FB923C; }

@media (prefers-reduced-motion: reduce) {
    .masuk { animation: none; }
    .cahaya { transition: none; }
    .helai-depan, .helai-belakang, .anak-panah { transition: none; }
    .kad:hover .helai-depan { transform: none; }
    .kad:hover .helai-1 { transform: translateY(10px) scale(.94); }
    .kad:hover .helai-2 { transform: translateY(18px) scale(.88); }
}
</style>
