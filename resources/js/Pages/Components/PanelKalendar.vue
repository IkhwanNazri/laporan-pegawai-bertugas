<script setup>
import { computed, ref } from 'vue'

const model = defineModel({ type: String, default: '' }) // '' | 'YYYY-MM' | 'YYYY-MM-DD'
defineProps({
    bolehPilihBulan: { type: Boolean, default: false }, // 🆕 klik tajuk = pilih sebulan (untuk tapisan saja)
})
const emit = defineEmits(['pilih']) // 🆕 beritahu parent: "user dah pilih", supaya parent tutup popover

const NAMA_BULAN = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember']
const NAMA_HARI = ['Is', 'Se', 'Ra', 'Kh', 'Ju', 'Sa', 'Ah']

const pad = (n) => String(n).padStart(2, '0')
const kunciBulan = (t, b) => `${t}-${pad(b + 1)}`
const kunciHari = (t, b, h) => `${kunciBulan(t, b)}-${pad(h)}`

const kini = new Date()
const kunciHariIni = kunciHari(kini.getFullYear(), kini.getMonth(), kini.getDate())

// Bulan yang sedang dilihat. 🆕 Mula di bulan yang dipilih (kalau ada)
const [t0, b0] = model.value ? model.value.split('-').map(Number) : [kini.getFullYear(), kini.getMonth() + 1]
const tahun = ref(t0)
const bulan = ref(b0 - 1)

const gerak = (langkah) => {
    const t = new Date(tahun.value, bulan.value + langkah, 1)
    tahun.value = t.getFullYear()
    bulan.value = t.getMonth()
}

const sel = computed(() => {
    const kosong = (new Date(tahun.value, bulan.value, 1).getDay() + 6) % 7
    const jumlah = new Date(tahun.value, bulan.value + 1, 0).getDate()
    return [...Array(kosong).fill(null), ...Array.from({ length: jumlah }, (_, i) => i + 1)]
})

const pilih = (nilai) => { model.value = nilai; emit('pilih') }

const gayaHari = (h) => {
    const k = kunciHari(tahun.value, bulan.value, h)
    if (model.value === k) return 'bg-purple-900 text-white font-semibold'
    if (model.value === kunciBulan(tahun.value, bulan.value)) return 'bg-purple-100 text-purple-900'
    if (k === kunciHariIni) return 'ring-1 ring-purple-300 text-purple-900 font-semibold'
    return 'text-gray-700 hover:bg-gray-100'
}
</script>

<template>
    <div class="w-72 rounded-2xl bg-white p-3 shadow-xl ring-1 ring-black/5">
        <div class="flex items-center justify-between mb-2">
            <button type="button" @click="gerak(-1)" aria-label="Bulan sebelum"
                class="grid place-items-center w-8 h-8 rounded-full text-gray-500 hover:bg-gray-100">‹</button>

            <button v-if="bolehPilihBulan" type="button" @click="pilih(kunciBulan(tahun, bulan))"
                title="Tapis sebulan penuh"
                :class="['px-3 h-8 rounded-full text-sm font-semibold transition-colors',
                    model === kunciBulan(tahun, bulan) ? 'bg-purple-900 text-white' : 'text-gray-800 hover:bg-purple-50']">
                {{ NAMA_BULAN[bulan] }} {{ tahun }}
            </button>
            <span v-else class="text-sm font-semibold text-gray-800">{{ NAMA_BULAN[bulan] }} {{ tahun }}</span>

            <button type="button" @click="gerak(1)" aria-label="Bulan seterusnya"
                class="grid place-items-center w-8 h-8 rounded-full text-gray-500 hover:bg-gray-100">›</button>
        </div>

        <div class="grid grid-cols-7 gap-1 text-center">
            <span v-for="h in NAMA_HARI" :key="h" class="text-[11px] font-semibold text-gray-400 py-1">{{ h }}</span>
            <template v-for="(h, i) in sel" :key="i">
                <span v-if="!h"></span>
                <button v-else type="button" @click="pilih(kunciHari(tahun, bulan, h))"
                    :class="['h-8 rounded-lg text-[13px] tabular-nums transition-colors', gayaHari(h)]">
                    {{ h }}
                </button>
            </template>
        </div>

        <div class="flex justify-between mt-3 pt-3 border-t border-gray-100">
            <button type="button" @click="pilih('')"
                class="text-xs font-medium text-gray-500 hover:text-gray-800">Kosongkan</button>
            <button type="button" @click="pilih(kunciHariIni)"
                class="text-xs font-semibold text-purple-700 hover:underline">Hari ini</button>
        </div>
    </div>
</template>
