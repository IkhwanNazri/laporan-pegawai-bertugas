<script setup>
// Panel sisi: tajuk + senarai ringkas (amaran diserlahkan kuning)
import { faTriangleExclamation } from '@fortawesome/free-solid-svg-icons'
import { Link } from '@inertiajs/vue3'
import IkonHias from './IkonHias.vue'
import { temaAvatar } from './utiliti'

defineProps({
    panel: { type: Object, required: true }, // { tajuk, sub, href?, senarai: [{ nama, sub, inisial, amaran? }] }
})
</script>

<template>
    <section>
        <div class="text-center px-2">
            <p class="text-[12px] font-medium text-[#6E4FC4] dark:text-[#C4B5FD] uppercase tracking-wider">
                {{ panel.tajuk }}</p>
            <p class="mt-1 text-[18px] font-semibold leading-snug">{{ panel.sub }}</p>
        </div>
        <ul class="mt-4 space-y-2">
            <li v-for="(o, i) in panel.senarai" :key="i" :style="{ '--k': i }"
                :class="['baris-masuk flex items-center gap-3 rounded-2xl px-3 py-2.5 ring-1', o.amaran ? 'bg-red-500 ring-red-400' : 'bg-white/70 dark:bg-[#1A1826] ring-white/80 dark:ring-white/[.06]']">
                <IkonHias :ikon="o.amaran ? faTriangleExclamation : o.inisial" :tema="o.amaran ? 'kuning' : temaAvatar(i)"
                    :saiz="36" />
                <div class="min-w-0">
                    <p :class="['text-[13px] font-semibold truncate', o.amaran && 'text-white']">
                        {{ o.nama }}</p>
                    <p class="text-[11px] text-white dark:text-[#8F8AA8] truncate">{{ o.sub }}</p>
                </div>
            </li>
            <li v-if="!panel.senarai.length"
                class="rounded-2xl bg-white/70 dark:bg-[#1A1826] px-4 py-6 text-center text-[13px] text-[#8E89A6] dark:text-[#8F8AA8]">
                Tiada rekod.</li>
        </ul>
        <Link v-if="panel.href && panel.senarai.length" :href="panel.href"
            class="mt-3 block text-center text-[12px] font-semibold text-[#6E4FC4] dark:text-[#C4B5FD] hover:underline">Lihat semua →</Link>
    </section>
</template>
