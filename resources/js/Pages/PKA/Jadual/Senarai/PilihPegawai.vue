<script setup>
/**
 * Penapis pegawai tanpa dropdown: cari nama, kemudian tekan pil nama (satu baris, tatal ke tepi).
 * Tekan pil yang sama sekali lagi untuk kembali ke "Semua pegawai".
 */
import { computed, ref } from 'vue'

const props = defineProps({
    pegawais: { type: Array, default: () => [] }, // [{ id, name }] (sudah ditapis ikut bahagian)
})
const pilihan = defineModel({ type: [Number, String], default: '' }) // id pegawai | ''

const carian = ref('')
const inputCari = ref(null)

const kata = computed(() => carian.value.trim().toLowerCase())
const sepadan = computed(() => (kata.value
    ? props.pegawais.filter(p => p.name.toLowerCase().includes(kata.value))
    : props.pegawais))
const dipilih = computed(() => props.pegawais.find(p => p.id === pilihan.value) ?? null)

const pilih = (p) => { pilihan.value = pilihan.value === p.id ? '' : p.id }
const kosongkan = () => { pilihan.value = '' }

// Butang cari / Enter: satu padanan = terus pilih; jika tiada teks, fokus ke kotak carian
const cari = () => {
    if (!kata.value) { inputCari.value?.focus(); return }
    if (sepadan.value.length === 1) {
        pilihan.value = sepadan.value[0].id
        carian.value = ''
    }
}

// Serlah bahagian nama yang sepadan dengan carian
const pecahNama = (nama) => {
    const i = kata.value ? nama.toLowerCase().indexOf(kata.value) : -1
    if (i < 0) return [{ teks: nama, sepadan: false }]
    return [
        { teks: nama.slice(0, i), sepadan: false },
        { teks: nama.slice(i, i + kata.value.length), sepadan: true },
        { teks: nama.slice(i + kata.value.length), sepadan: false },
    ].filter(b => b.teks)
}
</script>

<template>
    <div>
        <div class="mb-1 flex items-center justify-between gap-3">
            <p id="label-pegawai" class="text-xs font-semibold text-gray-500 dark:text-white">
                Pegawai <span class="font-normal text-gray-400 dark:text-white ">({{ pegawais.length }})</span>
            </p>
            <button v-if="dipilih" type="button" @click="kosongkan"
                class="text-[11px] font-semibold text-purple-700 hover:underline">Semua pegawai</button>
        </div>

        <form role="search" class="flex items-center gap-2" @submit.prevent="cari">
            <label class="relative min-w-0 flex-1">
                <span class="sr-only">Cari nama pegawai</span>
                <input ref="inputCari" v-model="carian" type="search" placeholder="Cari nama pegawai"
                    class="kawalan-elok pr-3 rounded-full">
            </label>
            <button type="submit" aria-label="Cari"
                class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[#7A3FD1] text-white hover:bg-[#6B33C2] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#7A3FD1]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
            </button>
        </form>

        <div class="jalur-pil mt-2 flex gap-1.5 overflow-x-auto" role="radiogroup" aria-labelledby="label-pegawai">
            <button type="button" role="radio" :aria-checked="!dipilih" @click="kosongkan"
                :class="['pil', { aktif: !dipilih }]">Semua</button>
            <button v-for="p in sepadan" :key="p.id" type="button" role="radio" :aria-checked="pilihan === p.id"
                :title="pilihan === p.id ? 'Tekan sekali lagi untuk nyahpilih' : p.name" @click="pilih(p)"
                :class="['pil', { aktif: pilihan === p.id }]">
                <svg v-if="pilihan === p.id" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
                <span class="truncate"><template v-for="(b, i) in pecahNama(p.name)" :key="i"><mark v-if="b.sepadan"
                            class="sorot">{{ b.teks }}</mark><template v-else>{{ b.teks }}</template></template></span>
            </button>
            <p v-if="kata && !sepadan.length" class="shrink-0 py-1.5 text-[13px] text-gray-500">Tiada pegawai sepadan dengan
                "{{ carian.trim() }}".</p>
        </div>

        <!-- Pegawai dipilih tetapi tersembunyi oleh carian -->
        <p v-if="dipilih && !sepadan.some(p => p.id === dipilih.id)" class="mt-1.5 text-[12px] text-gray-500">
            Dipilih: <span class="font-semibold text-gray-700">{{ dipilih.name }}</span>
        </p>
    </div>
</template>

<style scoped>
.pil {
    display: inline-flex; flex-shrink: 0; align-items: center; gap: 6px; max-width: 16rem; min-height: 32px; padding: 0 12px;
    border-radius: 999px; border: 1px solid #E6E3EA; background: #fff;
    font-size: 13px; font-weight: 500; color: #3A3546;
    transition: background-color .15s ease, border-color .15s ease, color .15s ease, transform .1s ease;
}
.pil:hover { border-color: #DCCDEA; background: #F8F5FC; }
.pil:active { transform: scale(.97); }
.pil:focus-visible { outline: 2px solid #7A3FD1; outline-offset: 2px; }
.pil.aktif { background: #7A3FD1; border-color: #7A3FD1; color: #fff; }
.jalur-pil { scrollbar-width: none; padding-bottom: 2px; mask-image: linear-gradient(90deg, #000 calc(100% - 24px), transparent); }
.jalur-pil::-webkit-scrollbar { display: none; }
.sorot { background: #F3E8FF; color: inherit; border-radius: 3px; padding: 0 1px; }
.pil.aktif .sorot { background: rgba(255, 255, 255, .25); }
@media (prefers-reduced-motion: reduce) { .pil { transition: none; } }
</style>
