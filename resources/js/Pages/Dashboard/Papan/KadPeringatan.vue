<script setup>
// Kad peringatan ungu gelap dengan corak garisan
import { Link } from '@inertiajs/vue3'
import { faBell } from '@fortawesome/free-solid-svg-icons'
import IkonHias from './IkonHias.vue'

defineProps({
    peringatan: { type: Object, default: null }, // { tajuk, teks, href? }
})
</script>

<template>
    <section
        class="relative overflow-hidden bentuk-kad bg-[#2B1A5C] dark:bg-[#24203A] dark:ring-1 dark:ring-[#8B5CF6]/20 p-5 text-white">
        <svg class="pointer-events-none absolute inset-0 w-full h-full opacity-40" viewBox="0 0 300 180"
            preserveAspectRatio="none" aria-hidden="true">
            <g fill="none" stroke="#7B5BD6" stroke-width="1">
                <path v-for="n in 9" :key="n"
                    :d="`M-20 ${150 - n * 10} C80 ${100 - n * 14} 180 ${210 - n * 12} 320 ${60 - n * 6}`" />
            </g>
        </svg>
        <div class="relative">
            <div class="flex items-center gap-3">
                <IkonHias :ikon="faBell" tema="kuning" :saiz="40" />
                <p class="text-[13px] text-white/70">Peringatan</p>
            </div>
            <template v-if="peringatan">
                <p class="mt-2 text-[18px] font-semibold leading-snug">{{ peringatan.tajuk }}</p>
                <p class="mt-1 text-[13px] text-white/70">{{ peringatan.teks }}</p>
                <Link v-if="peringatan.href" :href="peringatan.href"
                    class="mt-4 inline-flex items-center gap-2 h-10 px-5 rounded-full bg-white dark:bg-[#1A1826] text-[13px] font-semibold text-[#2B1A5C] hover:bg-[#EDE7FB] dark:text-white">
                    Pergi sekarang
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                    </svg>
                </Link>
            </template>
            <p v-else class="mt-2 text-[16px] font-semibold">Tiada peringatan. Semua berjalan lancar.</p>
        </div>
    </section>
</template>
