<script setup>
// Tolok separuh bulatan untuk kad donut terakhir
import { faChartPie } from '@fortawesome/free-solid-svg-icons'
import IkonHias from './IkonHias.vue'
import TolokSeparuh from './TolokSeparuh.vue'
import { KAD_PUTIH } from './utiliti'

defineProps({
    tolok: { type: Object, required: true }, // dari kiraTolok()
})
</script>

<template>
    <section :class="KAD_PUTIH">
        <div class="flex items-center gap-3">
            <IkonHias :ikon="faChartPie" tema="jambu" :saiz="38" />
            <h2 class="text-[16px] font-semibold">{{ tolok.tajuk }}</h2>
        </div>
        <div class="mt-6">
            <TolokSeparuh :siri="tolok" :label-utama="tolok.utama" />
        </div>
    </section>
</template>
