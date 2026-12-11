<script setup>
/** Satu kad tersuai papan pemuka (juga dipakai sebagai pratonton dalam Tetapan). */
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import IkonHias from '../Dashboard/Papan/IkonHias.vue'
import { ikonKad, warnaKad } from './kadTersuai.js'

const props = defineProps({
    kad: { type: Object, required: true }, // { tajuk, teks, ikon, warna, pautan }
    bolehKlik: { type: Boolean, default: true },
})

const warna = computed(() => warnaKad(props.kad.warna))
const luaran = computed(() => /^https?:\/\//.test(props.kad.pautan ?? ''))
const komponen = computed(() => {
    if (!props.bolehKlik || !props.kad.pautan) return 'article'
    return luaran.value ? 'a' : Link
})
</script>

<template>
    <component :is="komponen" :href="bolehKlik ? kad.pautan || undefined : undefined"
        :target="luaran && bolehKlik ? '_blank' : undefined" :rel="luaran && bolehKlik ? 'noopener' : undefined"
        draggable="false"
        :class="['group relative block h-full overflow-hidden bentuk-kad-tersuai bg-white/85 dark:bg-[#1A1826] ring-1 ring-white/80 dark:ring-white/[.06] p-5 shadow-[0_12px_30px_-22px_rgba(60,35,130,.4)]',
            komponen !== 'article' && 'transition-transform hover:-translate-y-0.5']">
        <span :class="['absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r', warna.latar]" aria-hidden="true"></span>
        <div class="flex items-start gap-3">
            <IkonHias :ikon="ikonKad(kad.ikon)" :tema="warna.tema" :saiz="42" />
            <div class="min-w-0 flex-1">
                <h3 class="text-[15px] font-semibold text-[#1E1B3A] dark:text-[#EEEBFA] break-words">{{ kad.tajuk || 'Tajuk kad' }}</h3>
                <p v-if="kad.teks" class="mt-1 text-[13px] leading-relaxed text-[#6B6680] dark:text-[#8F8AA8] whitespace-pre-line break-words">{{ kad.teks }}</p>
            </div>
        </div>
        <p v-if="kad.pautan" class="mt-4 inline-flex items-center gap-1.5 text-[12px] font-medium text-[#4B2E91] dark:text-[#C4B5FD] group-hover:underline">
            {{ luaran ? 'Buka pautan' : 'Pergi' }}
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
        </p>
    </component>
</template>

<style scoped>
.bentuk-kad-tersuai { border-radius: 30px; }
@supports (corner-shape: squircle) {
    .bentuk-kad-tersuai { border-radius: 56px; corner-shape: squircle; }
}
</style>
