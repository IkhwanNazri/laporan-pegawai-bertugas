<script setup>
// Kad statistik (4 di atas). Indeks 0 = kad ungu penuh.
import { Link } from '@inertiajs/vue3'
import IkonHias from './IkonHias.vue'
import { ikonKad, nombor } from './utiliti'
import { vKira } from './vKira'

defineProps({
    kad: { type: Object, required: true }, // { tajuk, nilai, unit, href?, nota?: { arah, nilai, teks } }
    indeks: { type: Number, required: true },
})

const KELAS_UNGU = 'bg-[linear-gradient(150deg,#6D45D9_0%,#4B2E91_55%,#2B1A5C_100%)] dark:bg-[linear-gradient(150deg,#3A2A68_0%,#2A2050_55%,#1F1A36_100%)] dark:ring-1 dark:ring-[#8B5CF6]/25 dark:shadow-none text-white shadow-[0_22px_40px_-22px_rgba(75,46,145,.95)]'
const KELAS_PUTIH = 'kad-boleh-gelap bg-white/80 dark:bg-[#1A1826] ring-1 ring-white/80 dark:ring-white/[.06] shadow-[0_12px_30px_-22px_rgba(60,35,130,.4)] dark:shadow-none hover:text-white'
const kelasNota = (arah) => (arah === 'naik' ? 'nota-naik' : arah === 'turun' ? 'nota-turun' : 'nota-sama')
</script>

<template>
    <component :is="kad.href ? Link : 'article'" :href="kad.href" draggable="false"
        :class="['group relative overflow-hidden bentuk-kad p-5 h-full block transition-transform',
            kad.href && 'hover:-translate-y-0.5', indeks === 0 ? KELAS_UNGU : KELAS_PUTIH]">
        <span v-if="indeks === 0"
            class="pointer-events-none absolute -right-10 -top-16 w-48 h-48 rounded-full bg-[#7B5BD6]/45 blur-2xl"
            aria-hidden="true"></span>
        <div class="relative flex items-start justify-between gap-2">
            <IkonHias v-bind="ikonKad(kad.tajuk, indeks)" :saiz="46" />
            <span :class="['panah-kad w-9 h-9 shrink-0 grid place-items-center rounded-full transition-colors',
                indeks === 0 ? 'bg-white dark:bg-[#1A1826] text-[#4B2E91] dark:text-[#C4B5FD]' : 'ring-1 ring-[#1E1B3A] text-[#1E1B3A] dark:text-[#EEEBFA] group-hover:bg-white group-hover:text-[#4B2E91] group-hover:ring-white']"
                aria-hidden="true">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />
                </svg>
            </span>
        </div>
        <h2
            :class="['relative mt-4 text-[15px] font-medium', indeks === 0 ? 'text-white/90' : 'text-[#3A3556] dark:text-[#C9C4DE] group-hover:text-white/90']">
            {{ kad.tajuk }}</h2>
        <p class="relative mt-1 flex items-baseline gap-2">
            <span v-kira="kad.nilai" class="text-[40px] font-semibold leading-none tracking-tight tabular-nums">{{
                nombor(kad.nilai) }}</span>
            <span
                :class="['text-[13px]', indeks === 0 ? 'text-white/70' : 'text-[#9C97B3] dark:text-[#8F8AA8] group-hover:text-white/70']">{{
                kad.unit }}</span>
        </p>
        <p v-if="kad.nota"
            :class="['nota-baris relative mt-4 flex min-w-0 items-center gap-2 whitespace-nowrap', indeks === 0 ? 'text-white/75' : 'text-[#8E89A6] dark:text-[#8F8AA8] group-hover:text-white/75']">
            <span
                :class="['inline-flex shrink-0 items-center gap-1 h-6 pl-1.5 pr-2 rounded-full text-[11px] font-semibold tabular-nums',
                    kelasNota(kad.nota.arah), indeks === 0 && 'nota-atas-ungu']">
                <svg v-if="kad.nota.arah === 'naik'" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke-width="3"
                    stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                </svg>
                <svg v-else-if="kad.nota.arah === 'turun'" class="w-3 h-3" fill="none" viewBox="0 0 24 24"
                    stroke-width="3" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
                {{ kad.nota.nilai }}
            </span>
            <span class="sr-only">{{ kad.nota.arah === 'naik' ? 'Meningkat' : kad.nota.arah === 'turun' ? 'Menurun' : ''
                }}</span>
            <span class="nota-teks">{{ kad.nota.teks }}</span>
        </p>
        <p v-else
            :class="['relative mt-4 text-[12px]', indeks === 0 ? 'text-white/60' : 'text-[#B4AFC8] dark:text-[#8F8AA8] group-hover:text-white/60']">
            Tiada perbandingan</p>
    </component>
</template>
