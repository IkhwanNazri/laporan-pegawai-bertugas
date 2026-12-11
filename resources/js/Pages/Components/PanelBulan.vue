<script setup>
import { ref } from 'vue'

const model = defineModel({ type: String, default: '' }) // 'YYYY-MM'
const emit = defineEmits(['pilih'])

const SINGKATAN = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis']

const pad = (n) => String(n).padStart(2, '0')
const kini = new Date()
const kunciKini = `${kini.getFullYear()}-${pad(kini.getMonth() + 1)}`

// Tahun yang sedang dilihat: mula di tahun yang dipilih, atau tahun ni
const tahun = ref(model.value ? Number(model.value.slice(0, 4)) : kini.getFullYear())

const kunci = (b) => `${tahun.value}-${pad(b + 1)}` // b: 0–11
const pilih = (nilai) => { model.value = nilai; emit('pilih') }

const gaya = (b) => {
    const k = kunci(b)
    if (model.value === k) return 'bg-purple-900 text-white font-semibold'
    if (k === kunciKini) return 'ring-1 ring-purple-300 text-purple-900 font-semibold'
    return 'text-gray-700 hover:bg-gray-100'
}
</script>

<template>
    <div class="w-72 rounded-2xl bg-white p-3 shadow-xl ring-1 ring-black/5">
        <div class="flex items-center justify-between mb-3">
            <button type="button" @click="tahun--" aria-label="Tahun sebelum"
                class="grid place-items-center w-8 h-8 rounded-full text-gray-500 hover:bg-gray-100">‹</button>
            <span class="text-sm font-semibold text-gray-800 tabular-nums">{{ tahun }}</span>
            <button type="button" @click="tahun++" aria-label="Tahun seterusnya"
                class="grid place-items-center w-8 h-8 rounded-full text-gray-500 hover:bg-gray-100">›</button>
        </div>

        <div class="grid grid-cols-3 gap-2">
            <button v-for="(nama, b) in SINGKATAN" :key="b" type="button" @click="pilih(kunci(b))"
                :class="['h-10 rounded-xl text-[13px] transition-colors', gaya(b)]">
                {{ nama }}
            </button>
        </div>

        <div class="flex justify-between mt-3 pt-3 border-t border-gray-100">
            <button type="button" @click="pilih('')"
                class="text-xs font-medium text-gray-500 hover:text-gray-800">Kosongkan</button>
            <button type="button" @click="pilih(kunciKini)"
                class="text-xs font-semibold text-purple-700 hover:underline">Bulan ini</button>
        </div>
    </div>
</template>
