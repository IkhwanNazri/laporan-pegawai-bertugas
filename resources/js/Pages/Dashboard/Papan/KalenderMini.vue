<script setup>
/**
 * Kalendar bulanan ringkas: titik pada hari bertugas, klik hari untuk lihat senarai.
 * acara: [{ id, tarikh: 'Y-m-d', tajuk, sub, jenis: harian|mingguan, status }]
 */
import { computed, ref } from 'vue'

const props = defineProps({ acara: { type: Array, default: () => [] } })

const HARI = ['I', 'S', 'R', 'K', 'J', 'S', 'A']
const kunci = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const hariIni = new Date(); hariIni.setHours(0, 0, 0, 0)

const bulan = ref(new Date(hariIni.getFullYear(), hariIni.getMonth(), 1))
const dipilih = ref(kunci(hariIni))

const ikutHari = computed(() => {
    const peta = new Map()
    props.acara.forEach(a => peta.set(a.tarikh, [...(peta.get(a.tarikh) ?? []), a]))
    return peta
})

const tajukBulan = computed(() => bulan.value.toLocaleDateString('ms-MY', { month: 'long', year: 'numeric' }))

const sel = computed(() => {
    const awal = bulan.value
    const anjak = (awal.getDay() + 6) % 7 // Isnin = 0
    const mula = new Date(awal.getFullYear(), awal.getMonth(), 1 - anjak)
    return Array.from({ length: 42 }, (_, i) => {
        const d = new Date(mula.getFullYear(), mula.getMonth(), mula.getDate() + i)
        const k = kunci(d)
        return { k, hari: d.getDate(), luar: d.getMonth() !== awal.getMonth(), hariIni: k === kunci(hariIni), acara: ikutHari.value.get(k) ?? [] }
    })
})
// Buang baris terakhir jika semuanya bulan lain
const selPapar = computed(() => (sel.value.slice(35).every(s => s.luar) ? sel.value.slice(0, 35) : sel.value))

const tukarBulan = (n) => { bulan.value = new Date(bulan.value.getFullYear(), bulan.value.getMonth() + n, 1) }
const acaraDipilih = computed(() => ikutHari.value.get(dipilih.value) ?? [])
const labelDipilih = computed(() => {
    const [y, m, d] = dipilih.value.split('-').map(Number)
    return new Date(y, m - 1, d).toLocaleDateString('ms-MY', { weekday: 'long', day: 'numeric', month: 'long' })
})
</script>

<template>
    <div class="flex flex-col h-full">
        <div class="flex items-center justify-between">
            <p class="text-[15px] font-semibold text-[#1E1B3A] dark:text-[#EEEBFA] capitalize">{{ tajukBulan }}</p>
            <div class="flex items-center gap-1">
                <button type="button" @click="tukarBulan(-1)" aria-label="Bulan sebelum"
                    class="w-8 h-8 grid place-items-center rounded-lg text-[#1E1B3A] dark:text-[#EEEBFA] hover:bg-[#F1EDFB]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                </button>
                <button type="button" @click="tukarBulan(1)" aria-label="Bulan seterusnya"
                    class="w-8 h-8 grid place-items-center rounded-lg text-[#1E1B3A] dark:text-[#EEEBFA] hover:bg-[#F1EDFB]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                </button>
            </div>
        </div>

        <div class="mt-3 grid grid-cols-7 text-center text-[11px] font-medium text-[#A9A4BF] dark:text-[#8F8AA8]">
            <span v-for="(h, i) in HARI" :key="i" class="py-1">{{ h }}</span>
        </div>
        <div class="grid grid-cols-7 gap-y-0.5 text-center" role="grid">
            <button v-for="s in selPapar" :key="s.k" type="button" @click="dipilih = s.k"
                :aria-label="`${s.k}${s.acara.length ? `, ${s.acara.length} tugasan` : ''}`" :aria-pressed="dipilih === s.k"
                :class="['relative mx-auto w-9 h-9 rounded-xl text-[13px] tabular-nums transition-colors',
                    dipilih === s.k ? 'bg-[#4B2E91] text-white font-semibold shadow-[0_6px_14px_-6px_rgba(75,46,145,.8)]'
                        : s.hariIni ? 'text-[#4B2E91] dark:text-[#C4B5FD] font-semibold ring-1 ring-[#CFC4F2] dark:ring-white/[.06]'
                        : s.luar ? 'text-[#CCC8DA] dark:text-[#8F8AA8] hover:bg-[#F6F3FD]' : 'text-[#2B2547] dark:text-[#EEEBFA] hover:bg-[#F6F3FD]']">
                {{ s.hari }}
                <span v-if="s.acara.length" class="absolute left-1/2 -translate-x-1/2 bottom-1 flex gap-0.5">
                    <span v-for="(a, i) in s.acara.slice(0, 3)" :key="i"
                        :class="['w-1 h-1 rounded-full', dipilih === s.k ? 'bg-white dark:bg-[#1A1826]' : a.jenis === 'mingguan' ? 'bg-[#3FC1CF]' : 'bg-[#4B2E91]']"></span>
                </span>
            </button>
        </div>

        <!-- Senarai hari dipilih -->
        <div class="mt-4 pt-4 border-t border-dashed border-[#E4DEF5] dark:border-white/[.06] flex-1 min-h-0">
            <p class="text-[12px] font-medium text-[#A9A4BF] dark:text-[#8F8AA8] capitalize">{{ labelDipilih }}</p>
            <ul v-if="acaraDipilih.length" class="mt-2 space-y-2 max-h-[132px] overflow-y-auto pr-1">
                <li v-for="a in acaraDipilih" :key="a.id" class="flex items-start gap-2.5">
                    <span :class="['mt-1.5 w-1.5 h-1.5 shrink-0 rounded-full', a.jenis === 'mingguan' ? 'bg-[#3FC1CF]' : 'bg-[#4B2E91]']"></span>
                    <div class="min-w-0">
                        <p class="text-[13px] font-medium text-[#1E1B3A] dark:text-[#EEEBFA] truncate">{{ a.tajuk }}</p>
                        <p class="text-[11px] text-[#A9A4BF] dark:text-[#8F8AA8] truncate">{{ a.sub }} · {{ a.status }}</p>
                    </div>
                </li>
            </ul>
            <p v-else class="mt-2 text-[12px] text-[#C3BED6] dark:text-[#8F8AA8]">Tiada tugasan pada hari ini.</p>
        </div>
    </div>
</template>
