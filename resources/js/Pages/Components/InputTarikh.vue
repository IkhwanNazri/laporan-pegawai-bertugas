<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import PanelKalendar from './PanelKalendar.vue'
import PanelBulan from './PanelBulan.vue'

const model = defineModel({ type: String, default: '' }) // 'YYYY-MM-DD'
const props = defineProps({
    jenis: { type: String, default: 'hari' }, // 'hari' | 'bulan'
    placeholder: { type: String, default: '' },
    required: { type: Boolean, default: false },
})

const NAMA_BULAN = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember']
const NAMA_HARI_PENUH = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu']

const buka = ref(false)
const akar = ref(null)

// "Rabu, 9 Disember 2026"
// "Rabu, 9 Disember 2026" atau "Disember 2026"
const paparan = computed(() => {
    if (!model.value) return null
    const [t, b, h] = model.value.split('-').map(Number)
    if (!h) return `${NAMA_BULAN[b - 1]} ${t}`
    const hari = NAMA_HARI_PENUH[new Date(t, b - 1, h).getDay()]
    return `${hari}, ${h} ${NAMA_BULAN[b - 1]} ${t}`
})

const teksKosong = computed(() => props.placeholder || (props.jenis === 'bulan' ? 'Pilih bulan' : 'Pilih tarikh'))

const klikLuar = (e) => { if (!akar.value?.contains(e.target)) buka.value = false }
onMounted(() => document.addEventListener('click', klikLuar))
onBeforeUnmount(() => document.removeEventListener('click', klikLuar))
</script>

<template>
    <div ref="akar" class="relative mt-1" @keydown.esc="buka = false">
        <button type="button" @click="buka = !buka" :aria-expanded="buka" aria-haspopup="dialog" :class="['flex w-full items-center gap-2 rounded-md border bg-white px-3 py-2 text-left text-sm shadow-sm transition-colors',
            buka ? 'border-purple-500 ring-1 ring-purple-500' : 'border-gray-300 hover:border-gray-400']">
            <svg class="w-4 h-4 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
            </svg>
            <span :class="paparan ? 'text-gray-900' : 'text-gray-400'">{{ paparan ?? teksKosong }}</span>
        </button>

        <!-- Input tersembunyi supaya validation 'required' browser masih jalan -->
        <input :value="model" :required="required" tabindex="-1" aria-hidden="true"
            class="absolute inset-x-0 bottom-0 h-px opacity-0 pointer-events-none" />

        <div v-if="buka" class="absolute left-0 top-full mt-2 z-30">
            <component :is="jenis === 'bulan' ? PanelBulan : PanelKalendar" v-model="model" @pilih="buka = false" />
        </div>
    </div>
</template>
