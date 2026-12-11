<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import PanelKalendar from './PanelKalendar.vue'

const model = defineModel({ type: String, default: '' })
defineProps({ label: { type: String, default: 'Tarikh' } })

const NAMA_BULAN = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember']

const buka = ref(false)
const akar = ref(null)

const paparan = computed(() => {
    if (!model.value) return null
    const [t, b, h] = model.value.split('-').map(Number)
    return h ? `${h} ${NAMA_BULAN[b - 1].slice(0, 3)} ${t}` : `${NAMA_BULAN[b - 1]} ${t}`
})

const klikLuar = (e) => { if (!akar.value?.contains(e.target)) buka.value = false }
onMounted(() => document.addEventListener('click', klikLuar))
onBeforeUnmount(() => document.removeEventListener('click', klikLuar))
</script>

<template>
    <div ref="akar" class="relative" @keydown.esc="buka = false">
        <div
            :class="['inline-flex items-center h-9 rounded-full ring-1 text-[13px] font-medium transition-colors',
                model ? 'bg-purple-50 ring-purple-200 text-purple-900' : 'bg-white ring-gray-200 text-gray-600 hover:ring-gray-300']">
            <button type="button" @click="buka = !buka" :aria-expanded="buka" aria-haspopup="dialog"
                :class="['inline-flex items-center gap-1.5 h-full pl-3.5', model ? 'pr-1' : 'pr-3']">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                </svg>
                {{ paparan ?? label }}
            </button>
            <button v-if="model" type="button" @click="model = ''" :aria-label="`Buang tapisan ${label}`"
                class="grid place-items-center w-6 h-6 mr-1.5 rounded-full text-xs hover:bg-purple-100">✕</button>
        </div>

        <div v-if="buka" class="absolute left-0 top-full mt-2 z-30">
            <PanelKalendar v-model="model" boleh-pilih-bulan @pilih="buka = false" />
        </div>
    </div>
</template>
