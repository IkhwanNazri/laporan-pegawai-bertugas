<script setup>
/**
 * Lihat & eksport jadual mengikut format rasmi (Lampiran A harian / Lampiran B mingguan).
 * Pratonton = templat Blade yang sama dengan PDF (resources/views/jadual/lampiran.blade.php).
 */
import { computed, reactive, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'

const props = defineProps({
    tapis: { type: Object, default: () => ({}) },
    bahagians: { type: Array, default: () => [] },
    senaraiAras: { type: Array, default: () => [] },
    bilanganLampiran: { type: Number, default: 0 },
})

const tapis = reactive({
    bulan: props.tapis.bulan ?? '',
    bahagian: props.tapis.bahagian ?? '',
    aras: props.tapis.aras ?? '',
    jenis: props.tapis.jenis ?? '',
})

const query = computed(() => new URLSearchParams(Object.entries(tapis).filter(([, v]) => v)).toString())
const urlPratonton = computed(() => `/pka/jadual/cetak/pratonton?${query.value}`)
const urlPdf = computed(() => `/pka/jadual/cetak/pdf?${query.value}`)

// Kemas kini URL & bilangan lampiran tanpa muat semula halaman penuh
watch(tapis, () => router.get('/pka/jadual/cetak', { ...tapis }, {
    only: ['bilanganLampiran', 'tapis'], preserveState: true, preserveScroll: true, replace: true,
}))

const pilih = 'block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-purple-500 focus:ring-purple-500'
</script>

<template>
    <AppLayout>
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Lihat Jadual</h1>
                    <p class="text-sm text-gray-500 mt-1">Format rasmi Garis Panduan: Lampiran A (harian) dan Lampiran B (mingguan)</p>
                </div>
                <div class="flex gap-2">
                    <Link href="/pka/jadual" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">← Kembali</Link>
                    <a :href="urlPdf"
                        :class="['inline-flex items-center gap-2 px-4 py-2 text-white rounded-lg transition',
                            bilanganLampiran ? 'bg-red-600 hover:bg-red-700' : 'bg-red-300 pointer-events-none']">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Muat Turun PDF
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Bulan</label>
                        <input v-model="tapis.bulan" type="month" :class="pilih">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Bahagian / Unit</label>
                        <select v-model="tapis.bahagian" :class="pilih">
                            <option value="">Semua bahagian</option>
                            <option v-for="b in bahagians" :key="b.id" :value="b.id">{{ b.nama_bahagian }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Aras</label>
                        <select v-model="tapis.aras" :class="pilih">
                            <option value="">Semua aras</option>
                            <option v-for="a in senaraiAras" :key="a" :value="a">Aras {{ a }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Jenis</label>
                        <select v-model="tapis.jenis" :class="pilih">
                            <option value="">Harian &amp; Mingguan</option>
                            <option value="harian">Harian (Lampiran A)</option>
                            <option value="mingguan">Mingguan (Lampiran B)</option>
                        </select>
                    </div>
                    <p class="sm:col-span-2 lg:col-span-4 text-xs text-gray-500">
                        <strong class="text-gray-700">{{ bilanganLampiran }}</strong> lampiran (satu halaman bagi setiap bahagian, aras dan jenis).
                        Pilih bahagian, aras dan jenis untuk mencetak borang kosong.
                    </p>
                </div>

                <iframe :src="urlPratonton" title="Pratonton jadual" class="w-full h-[80vh] border-0 bg-gray-200"></iframe>
            </div>
        </div>
    </AppLayout>
</template>
