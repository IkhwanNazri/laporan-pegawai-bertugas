<script setup>
// Ringkasan minggu: tiga baris dengan bar nisbah (dari angka sorotan)
import { computed } from 'vue'
import { faCircleCheck, faClock, faListCheck } from '@fortawesome/free-solid-svg-icons'
import IkonHias from './IkonHias.vue'
import { KAD_PUTIH, nombor } from './utiliti'
import { vKira } from './vKira'

const props = defineProps({
    sorotan: { type: Object, required: true }, // { nilai, unit, naik?, turun? }
})

const jubin = computed(() => {
    const s = props.sorotan
    const senarai = [
        { nilai: s.nilai, label: s.unit, ikon: faListCheck, tema: 'ungu', bar: 'bg-[linear-gradient(90deg,#A78BFA,#5B21B6)]' },
        s.naik && { nilai: s.naik.nilai, label: s.naik.label, ikon: faCircleCheck, tema: 'jambu', bar: 'bg-[linear-gradient(90deg,#F9A8D4,#DB2777)]' },
        s.turun && { nilai: s.turun.nilai, label: s.turun.label, ikon: faClock, tema: 'kuning', bar: 'bg-[linear-gradient(90deg,#FDE68A,#F59E0B)]' },
    ].filter(Boolean)
    // Bar: nisbah kepada nilai terbesar dalam senarai
    const maks = Math.max(1, ...senarai.map(x => x.nilai))
    return senarai.map(t => ({ ...t, peratus: Math.round((t.nilai / maks) * 100) }))
})
</script>

<template>
    <section :class="KAD_PUTIH">
        <h2 class="text-[16px] font-semibold">Ringkasan minggu</h2>
        <p class="mt-0.5 text-[12px] text-[#9C97B3] dark:text-[#8F8AA8]">Status laporan tugasan minggu ini</p>
        <ul class="mt-4 space-y-3">
            <li v-for="(t, ti) in jubin" :key="t.label" :style="{ '--k': ti }"
                class="baris-geser flex items-center gap-3 rounded-2xl bg-white/70 dark:bg-[#1A1826] ring-1 ring-white dark:ring-white/[.06] p-3">
                <IkonHias :ikon="t.ikon" :tema="t.tema" :saiz="42" />
                <div class="flex-1 min-w-0">
                    <div class="flex items-baseline justify-between gap-2">
                        <p class="text-[13px] font-medium text-[#3A3556] dark:text-[#C9C4DE] first-letter:uppercase truncate">
                            {{ t.label }}</p>
                        <p v-kira="t.nilai" class="text-[22px] font-semibold leading-none tabular-nums">{{ nombor(t.nilai)
                            }}</p>
                    </div>
                    <div class="mt-2 h-1.5 rounded-full bg-[#EEE9FB] dark:bg-white/10 overflow-hidden">
                        <div :class="['h-full rounded-full transition-[width] duration-500 bar-tumbuh', t.bar]"
                            :style="{ width: `${t.peratus}%` }"></div>
                    </div>
                </div>
            </li>
        </ul>
    </section>
</template>
