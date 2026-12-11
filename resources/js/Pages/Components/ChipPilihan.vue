<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

// ① v-model: nilai yang dipilih (datang dari parent, dihantar balik bila berubah)
const model = defineModel({ type: [String, Number], default: '' })

// ② props: setting yang parent hantar
const props = defineProps({
    label: { type: String, required: true },            // cth "Bahagian"
    ikon: { type: String, default: '' },                // cth "🏢"
    pilihan: { type: Array, default: () => [] },        // [{ nilai, label }]
    nilaiAsal: { type: [String, Number], default: '' }, // nilai bila "tiada tapisan"
})

// ③ state dalaman
const buka = ref(false)
const akar = ref(null) // rujukan ke <div> paling luar

const sama = (a, b) => String(a) === String(b)
const dipilih = computed(() => props.pilihan.find(p => sama(p.nilai, model.value)))
const aktif = computed(() => !sama(model.value, props.nilaiAsal))

const pilih = (nilai) => { model.value = nilai; buka.value = false }
const kosongkan = () => { model.value = props.nilaiAsal }

// ④ tutup bila klik di luar
const klikLuar = (e) => { if (!akar.value?.contains(e.target)) buka.value = false }
onMounted(() => document.addEventListener('click', klikLuar))
onBeforeUnmount(() => document.removeEventListener('click', klikLuar))
</script>

<template>
    <div ref="akar" class="relative" @keydown.esc="buka = false">
        <!-- Chip -->
        <div
            :class="['inline-flex items-center h-9 rounded-full ring-1 text-[13px] font-medium transition-colors',
                aktif ? 'bg-purple-50 ring-purple-200 text-purple-900' : 'bg-white ring-gray-200 text-gray-600 hover:ring-gray-300']">
            <button type="button" @click="buka = !buka" :aria-expanded="buka" aria-haspopup="listbox"
                :class="['inline-flex items-center gap-1.5 h-full pl-3.5', aktif ? 'pr-1' : 'pr-3']">
                <span v-if="ikon" aria-hidden="true">{{ ikon }}</span>
                <span class="max-w-[180px] truncate">{{ dipilih?.label ?? label }}</span>
                <svg v-if="!aktif" class="w-3.5 h-3.5 text-gray-400" viewBox="0 0 20 20" fill="currentColor"
                    aria-hidden="true">
                    <path fill-rule="evenodd"
                        d="M5.2 7.2a.75.75 0 0 1 1.06 0L10 10.94l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.26a.75.75 0 0 1 0-1.06Z"
                        clip-rule="evenodd" />
                </svg>
            </button>
            <button v-if="aktif" type="button" @click="kosongkan" :aria-label="`Buang tapisan ${label}`"
                class="grid place-items-center w-6 h-6 mr-1.5 rounded-full text-xs hover:bg-purple-100">✕</button>
        </div>

        <!-- Popover -->
        <ul v-if="buka" role="listbox" :aria-label="label"
            class="absolute left-0 top-full mt-2 z-30 min-w-[220px] max-h-72 overflow-y-auto rounded-2xl bg-white p-1.5 shadow-xl ring-1 ring-black/5">
            <li v-for="p in pilihan" :key="p.nilai">
                <button type="button" role="option" :aria-selected="sama(p.nilai, model)" @click="pilih(p.nilai)"
                    :class="['flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-[13px] hover:bg-gray-50',
                        sama(p.nilai, model) ? 'font-semibold text-purple-900' : 'text-gray-700']">
                    <span class="w-4 text-purple-700" aria-hidden="true">{{ sama(p.nilai, model) ? '✓' : '' }}</span>
                    {{ p.label }}
                </button>
            </li>
        </ul>
    </div>
</template>
