<script setup>
/**
 * Tolok separuh bulatan: segmen pertama = utama (peratus dipapar), selebihnya bertindan;
 * segmen terakhir berjalur (belum / menunggu).
 * siri: { label: [], nilai: [] }
 */
import { computed, useId } from 'vue'

const props = defineProps({ siri: { type: Object, default: () => ({ label: [], nilai: [] }) }, labelUtama: { type: String, default: 'selesai' } })

const pid = `jalur-${useId()}`
const R = 80
const LILIT = Math.PI * R // separuh bulatan
const WARNA = ['#4B2E91', '#2B1A5C', '#9B85DE', `url(#${pid})`]

const segmen = computed(() => {
    const nilai = (props.siri.nilai ?? []).map(Number)
    const jumlah = nilai.reduce((a, b) => a + b, 0)
    let offset = 0
    return nilai.map((v, i) => {
        const panjang = jumlah ? (v / jumlah) * LILIT : 0
        const s = { label: props.siri.label?.[i], nilai: v, panjang, offset, warna: i === nilai.length - 1 && nilai.length > 1 ? WARNA[3] : WARNA[i % 3] }
        offset += panjang
        return s
    })
})
const peratus = computed(() => {
    const nilai = (props.siri.nilai ?? []).map(Number)
    const jumlah = nilai.reduce((a, b) => a + b, 0)
    return jumlah ? Math.round(((nilai[0] ?? 0) / jumlah) * 100) : 0
})
</script>

<template>
    <div>
        <div class="relative mx-auto w-full max-w-[240px]">
            <svg viewBox="0 0 200 112" class="w-full" role="img" :aria-label="`${peratus}% ${labelUtama}`">
                <defs>
                    <pattern :id="pid" width="7" height="7" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                        <rect width="7" height="7" fill="#EEE9FB" />
                        <rect width="3" height="7" fill="#B9A8EA" />
                    </pattern>
                </defs>
                <path d="M20 100 A80 80 0 0 1 180 100" fill="none" stroke="#F0ECFA" stroke-width="26" stroke-linecap="round" />
                <path v-for="(s, i) in segmen" v-show="s.panjang > 0" :key="i" d="M20 100 A80 80 0 0 1 180 100" fill="none"
                    :stroke="s.warna" stroke-width="26" :stroke-linecap="segmen.length === 1 ? 'round' : 'butt'"
                    :stroke-dasharray="`${s.panjang} ${LILIT * 2}`" :stroke-dashoffset="-s.offset" />
            </svg>
            <div class="absolute inset-x-0 bottom-0 text-center">
                <p class="text-[34px] font-bold leading-none tabular-nums text-[#1E1B3A] dark:text-[#EEEBFA]">{{ peratus }}%</p>
                <p class="mt-1 text-[12px] text-[#8E89A6] dark:text-[#8F8AA8] capitalize">{{ labelUtama }}</p>
            </div>
        </div>
        <ul class="mt-5 flex flex-wrap justify-center gap-x-4 gap-y-1.5 text-[12px] text-[#6B6680] dark:text-[#8F8AA8]">
            <li v-for="(s, i) in segmen" :key="i" class="flex items-center gap-1.5">
                <span class="w-3 h-3 rounded-full" :style="{ background: s.warna.startsWith('url') ? 'repeating-linear-gradient(135deg,#B9A8EA 0 2px,#EEE9FB 2px 5px)' : s.warna }"></span>
                {{ s.label }} <span class="font-semibold text-[#1E1B3A] dark:text-[#EEEBFA] tabular-nums">{{ s.nilai }}</span>
            </li>
            <li v-if="!segmen.length">Tiada data</li>
        </ul>
    </div>
</template>
