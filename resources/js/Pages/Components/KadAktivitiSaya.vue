<script setup>
/**
 * Kad "Aktiviti saya" di sidebar (PKA & Admin): log audit akaun sendiri dalam bentuk garis masa.
 * Data: prop kongsi `aktivitiSaya` (HandleInertiaRequests).
 */
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import { faClockRotateLeft } from '@fortawesome/free-solid-svg-icons'

const aktiviti = computed(() => usePage().props.aktivitiSaya ?? [])
</script>

<template>
    <section aria-label="Aktiviti saya" class="kad-aktiviti bg-white p-4 text-[#1E1B3A]">
        <header class="flex items-center gap-2.5 pb-3 border-b border-[#F1EEF8]">
            <span class="grid place-items-center w-8 h-8 rounded-xl bg-[#F3EEFF] text-[#5B21B6]" aria-hidden="true">
                <FontAwesomeIcon :icon="faClockRotateLeft" class="text-[13px]" />
            </span>
            <div class="min-w-0">
                <p class="text-[13px] font-semibold leading-tight">Aktiviti saya</p>
                <p class="text-[11px] text-[#A6A1BA]">Log akaun anda</p>
            </div>
        </header>

        <ol v-if="aktiviti.length" class="relative mt-3 space-y-3 before:absolute before:left-[5px] before:top-1.5 before:bottom-1.5 before:w-px before:bg-[#E9E3F8]">
            <li v-for="(a, i) in aktiviti" :key="i" class="relative pl-5">
                <span :class="['absolute left-0 top-1 w-[11px] h-[11px] rounded-full ring-[3px] ring-white', i === 0 ? 'bg-[#7C4DFF]' : 'bg-[#D6CCF5]']" aria-hidden="true"></span>
                <div class="flex items-baseline justify-between gap-2">
                    <p class="min-w-0 truncate text-[12px] font-semibold">{{ a.tindakan }}</p>
                </div>
                <p v-if="a.keterangan" class="mt-0.5 text-[11px] leading-snug text-[#6B6680] line-clamp-2">{{ a.keterangan }}</p>
                <p class="mt-0.5 text-[10px] text-[#A6A1BA]">{{ a.masa }}</p>
            </li>
        </ol>
        <p v-else class="mt-3 text-[12px] text-[#8E89A6]">Belum ada aktiviti direkodkan.</p>
    </section>
</template>

<style scoped>
.kad-aktiviti {
    border-radius: 22px;
    border: 1px solid #EFEBF8;
    box-shadow: 0 1px 2px rgba(28, 26, 34, .04), 0 10px 24px -18px rgba(60, 35, 130, .35);
}
</style>
