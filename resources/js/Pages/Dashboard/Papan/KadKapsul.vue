<script setup>
// Kad oren: bilangan tugasan minggu ini + jalur 7 hari
import { computed } from 'vue'
import JalurMinggu from './JalurMinggu.vue'
import { kiraAcaraMingguIni, labelJulatMinggu, nombor } from './utiliti'
import { vKira } from './vKira'

const props = defineProps({
    kalender: { type: Array, required: true },
})

const julatMinggu = labelJulatMinggu()
const jumlahMinggu = computed(() => kiraAcaraMingguIni(props.kalender))
</script>

<template>
    <section class="kad-oren h-full bentuk-kad p-5 text-white">
        <div class="relative flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-[16px] font-semibold">Tugasan minggu ini</h2>
                <p class="mt-0.5 text-[12px] text-white/65">{{ julatMinggu }}</p>
            </div>
            <div class="text-right">
                <p v-kira="jumlahMinggu" class="text-[28px] font-semibold leading-none tabular-nums">{{
                    nombor(jumlahMinggu) }}</p>
                <p class="mt-1 text-[11px] text-white/65">tugasan · 7 hari</p>
            </div>
        </div>
        <div class="relative mt-5">
            <JalurMinggu :acara="kalender" />
        </div>
    </section>
</template>
