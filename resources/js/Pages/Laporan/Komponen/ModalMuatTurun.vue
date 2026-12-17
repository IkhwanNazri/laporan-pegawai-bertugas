<script setup>
// Tetingkap muat turun laporan (dibuka dari butang "Muat Turun Laporan" di halaman Laporan)
import { onBeforeUnmount, watch } from 'vue'
import PanelMuatTurun from './PanelMuatTurun.vue'

const buka = defineModel({ type: Boolean, default: false })
defineProps({
    bahagians: { type: Array, default: () => [] },
    lalai: { type: Object, required: true },
    papar: { type: String, default: 'semua' }, // semua | pematuhan | harian
})

const tekan = (e) => { if (e.key === 'Escape') buka.value = false }
watch(buka, (b) => (b ? window.addEventListener('keydown', tekan) : window.removeEventListener('keydown', tekan)))
onBeforeUnmount(() => window.removeEventListener('keydown', tekan))
</script>

<template>
    <Teleport to="body">
        <div v-if="buka" class="fixed inset-0 z-[70] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="buka = false"></div>
            <div role="dialog" aria-modal="true" aria-label="Muat turun laporan"
                class="relative w-full max-w-5xl max-h-[90vh] overflow-y-auto rounded-2xl bg-[#F6F3FD] p-5 shadow-2xl">
                <button type="button" @click="buka = false" aria-label="Tutup"
                    class="absolute right-4 top-4 w-8 h-8 rounded-full bg-white hover:bg-gray-100 text-gray-600">✕</button>
                <PanelMuatTurun :bahagians="bahagians" :lalai="lalai" :papar="papar" />
            </div>
        </div>
    </Teleport>
</template>
