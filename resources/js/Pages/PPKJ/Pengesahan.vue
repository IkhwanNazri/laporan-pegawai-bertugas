<script setup>
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import LaporanPaparan from '../Laporan/LaporanPaparan.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import Pagination from '../Components/Pagination.vue'
import { formatTarikh } from '../Laporan/statusLaporan.js'
import ModalMuatTurun from '../Laporan/Komponen/ModalMuatTurun.vue'

defineProps({
    laporans: Object,
    muatTurun: { type: Object, default: null }, // pilihan section muat turun laporan
})

const bukaMuatTurun = ref(false)
const forms = {}
const ulasanForm = (id) => (forms[id] ??= useForm({ ulasan_ppkj: '' }))
// Laporan dipilih untuk paparan penuh (format sama seperti borang)
const dilihat = ref(null)
const lihat = (l) => (dilihat.value = { ...l.jadual, laporan: l })

const sahkan = (id) => ulasanForm(id).post(`/ppkj/pengesahan/${id}`, { preserveScroll: true })
</script>

<template>
    <AppLayout title="Semakan Akhir PPKJ (Bahagian C)">
        <div v-if="muatTurun" class="flex justify-end mb-4">
            <button type="button" @click="bukaMuatTurun = true"
                class="inline-flex px-5 py-2.5 text-sm font-medium butang-merah hover:bg-purple-50 shadow-md">
                ⤓ Muat Turun Laporan
            </button>
        </div>
        <div class="kad-kaca p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-sm text-gray-500 uppercase bg-white/40">
                            <th class="p-3">Maklumat Laporan</th>
                            <th class="p-3">Ulasan Pegawai</th>
                            <th class="p-3">Catatan Kerosakan / Isu</th>
                            <th class="p-3 w-1/3">Tindakan / Ulasan PPKJ (Bahagian C)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <tr v-for="l in laporans.data" :key="l.id" class="hover:bg-white/50 align-top">
                            <td class="p-3">
                                <p class="font-bold text-purple-900 mb-1">{{ l.kod_laporan }}</p>
                                <p class="text-gray-600">Tarikh: <span class="font-semibold">{{ formatTarikh(l.tarikh_laporan ?? l.jadual?.tarikh) }}</span></p>
                                <p class="text-gray-600">Aras: <span class="font-semibold">{{ l.jadual?.aras ?? '-' }}</span></p>
                                <p class="text-gray-600">Pegawai: <span class="font-semibold uppercase">{{ l.jadual?.pegawai?.name ?? '-' }}</span></p>
                                <p v-if="l.penghantar && l.penghantar.id !== l.jadual?.user_id" class="text-xs text-gray-500">Dihantar oleh wakil: {{ l.penghantar.name }}</p>
                                <button @click="lihat(l)" class="mt-2 px-3 py-1 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg">Lihat Laporan</button>
                            </td>
                            <td class="p-3 text-gray-700">
                                <p class="italic">"{{ l.ulasan ?? 'Tiada ulasan ditinggalkan.' }}"</p>
                                <p class="mt-2 text-xs text-blue-600 font-bold">✓ Telah disahkan oleh PKA (Penyelia)</p>
                            </td>
                            <td class="p-3 text-gray-700">
                                <ul v-if="l.isu?.length" class="space-y-1.5">
                                    <li v-for="(i, k) in l.isu" :key="k" class="flex gap-2">
                                        <span class="mt-0.5 grid h-4 w-4 shrink-0 place-items-center rounded bg-red-500 text-[10px] font-bold text-white">X</span>
                                        <span>
                                            <span class="text-gray-800">{{ i.perkara }}</span>
                                            <span class="block text-xs" :class="i.catatan ? 'text-gray-600' : 'text-gray-400'">
                                                Catatan: {{ i.catatan || 'Tiada catatan' }}</span>
                                        </span>
                                    </li>
                                </ul>
                                <p v-else class="text-xs font-semibold text-green-700">✓ Tiada kerosakan atau isu dilaporkan</p>
                                <p v-if="l.catatan_tambahan" class="mt-2 text-xs text-gray-600"><span class="font-semibold">Catatan tambahan:</span> {{ l.catatan_tambahan }}</p>
                            </td>
                            <td class="p-3">
                                <form v-if="l.status_pengesahan === 'dihantar_ppkj'" @submit.prevent="sahkan(l.id)" class="space-y-2">
                                    <textarea v-model="ulasanForm(l.id).ulasan_ppkj" rows="3"
                                        class="w-full text-xs rounded-lg border-gray-300 p-2" placeholder="Ulasan PPKJ (jika ada)..." />
                                    <p v-if="ulasanForm(l.id).errors.ulasan_ppkj" class="text-xs text-red-600">{{ ulasanForm(l.id).errors.ulasan_ppkj }}</p>
                                    <button type="submit" :disabled="ulasanForm(l.id).processing"
                                        class="px-3 py-1.5 bg-blue-600 text-white text-xs font-bold rounded-lg hover:bg-blue-700 disabled:opacity-50">
                                        Sahkan Laporan
                                    </button>
                                </form>
                                <div v-else class="text-xs text-gray-700 bg-white/40 p-2 rounded border">
                                    <template v-if="l.ulasan_ppkj">
                                        <p class="font-semibold text-gray-500">Ulasan PPKJ:</p>
                                        <p class="italic">"{{ l.ulasan_ppkj }}"</p>
                                    </template>
                                    <span class="text-green-600 font-bold text-[10px]">✓ Laporan Telah Disahkan</span>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!laporans.data.length">
                            <td colspan="4" class="p-8 text-center text-gray-500 font-medium">
                                Tiada laporan yang menunggu semakan PPKJ pada masa ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="laporans.links" />
        </div>

        <ModalMuatTurun v-if="muatTurun" v-model="bukaMuatTurun" :bahagians="muatTurun.bahagians" :lalai="muatTurun.lalai" />

        <Teleport to="body">
            <div v-if="dilihat" class="fixed inset-0 z-[9999] flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/50" @click="dilihat = null"></div>
                <div class="relative w-full max-w-4xl max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-2xl">
                    <div class="sticky top-0 z-10 flex justify-end p-3 bg-white border-b">
                        <button @click="dilihat = null" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600">✕</button>
                    </div>
                    <div class="p-4"><LaporanPaparan :jadual="dilihat" /></div>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
