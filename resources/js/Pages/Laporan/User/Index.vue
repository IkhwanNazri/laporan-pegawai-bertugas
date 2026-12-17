<script setup>
import { computed } from 'vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import Pagination from '../../Components/Pagination.vue'
import LaporanMobile from './LaporanMobile.vue'
import { useIsMobile } from '../../../composables/useIsMobile.js'
import { formatTarikh, ringkas } from '../statusLaporan.js'

defineProps({
    laporans: { type: Object, required: true },
    senarai: { type: Array, default: () => [] }, // semua laporan, untuk versi mobile
})

// Pegawai Bertugas di telefon dapat senarai laporan versi mobile
const isMobile = useIsMobile()
const paparanMobile = computed(() => usePage().props.auth?.user?.role === 'pegawai_bertugas' && isMobile.value)

const forms = {}
const ulasanForm = (laporan) => (forms[laporan.id] ??= useForm({ ulasan: laporan.ulasan ?? '' }))

const hantarSemula = (laporan) =>
    ulasanForm(laporan).patch(`/user/laporan/${laporan.id}/update-ulasan`, { preserveScroll: true })

const badge = {
    pka: 'text-yellow-800 bg-yellow-100 border-yellow-200',
    ppkj: 'text-blue-800 bg-blue-100 border-blue-200',
}
</script>

<template>
    <LaporanMobile v-if="paparanMobile" :senarai="senarai" />

    <AppLayout v-else title="Senarai Laporan Saya">
        <div class="kad-kaca p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-sm text-gray-500 uppercase bg-white/40">
                            <th class="p-3">Kod Laporan</th>
                            <th class="p-3">Tarikh Tugas</th>
                            <th class="p-3">Bahagian / Aras</th>
                            <th class="p-3">Pegawai / Dihantar oleh</th>
                            <th class="p-3 w-1/3">Ulasan Saya</th>
                            <th class="p-3 text-center">Status Laporan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <tr v-for="l in laporans.data" :key="l.id" class="hover:bg-white/40">
                            <td class="p-3 font-semibold text-purple-900">{{ l.kod_laporan }}</td>
                            <td class="p-3">{{ formatTarikh(l.tarikh_laporan ?? l.jadual?.tarikh) }}</td>
                            <td class="p-3">{{ l.jadual?.bahagian?.kod_bahagian ?? '-' }} (Aras {{ l.jadual?.aras }})</td>
                            <!-- Wakil menghantar bagi pihak pegawai bertugas: nama pegawai asal kekal sebagai yang bertugas -->
                            <td class="p-3">
                                <p class="font-medium uppercase">{{ l.jadual?.pegawai?.name ?? '-' }}</p>
                                <p v-if="l.penghantar && l.penghantar.id !== l.jadual?.user_id" class="text-xs text-gray-500">
                                    Dihantar oleh wakil: {{ l.penghantar.name }}</p>
                            </td>
                            <td class="p-3 text-gray-600">{{ ringkas(l.ulasan) }}</td>

                            <td class="p-3 text-center align-middle border-l border-gray-100">
                                <div v-if="l.status_pengesahan === 'draf'" class="flex flex-col items-center gap-1.5">
                                    <span class="inline-flex px-3 py-1 text-xs font-medium border rounded-full text-gray-700 bg-gray-100 border-gray-200">Draf (belum dihantar)</span>
                                    <Link :href="`/user/laporan/${l.id}/edit`"
                                        class="inline-flex items-center gap-1 px-3 py-1 text-xs font-bold text-white bg-purple-600 rounded-full hover:bg-purple-700">
                                        Sambung &amp; hantar →</Link>
                                </div>

                                <span v-else-if="['dalam_proses', 'menunggu_pka'].includes(l.status_pengesahan)"
                                    :class="['inline-flex px-3 py-1 text-xs font-medium border rounded-full', badge.pka]">
                                    Sedang Disemak (PKA)
                                </span>

                                <span v-else-if="['dihantar_ppkj', 'dihantar'].includes(l.status_pengesahan)"
                                    :class="['inline-flex px-3 py-1 text-xs font-medium border rounded-full', badge.ppkj]">
                                    Dalam Semakan PPKJ
                                </span>
                                <Link v-if="l.status_pengesahan === 'dihantar_ppkj'" :href="`/user/laporan/${l.id}/edit`"
                                    class="mt-1.5 block text-xs font-medium text-purple-700 underline">Kemas kini</Link>

                                <span v-else-if="l.status_pengesahan === 'disahkan'"
                                    class="inline-flex px-3 py-1 text-xs font-medium text-indigo-800 bg-indigo-100 border border-indigo-200 rounded-full">
                                    Tindakan PKA
                                </span>

                                <span v-else-if="l.status_pengesahan === 'selesai'"
                                    class="px-3 py-1 text-xs bg-green-100 text-green-700 rounded-full font-bold border border-green-200">
                                    ✓ Selesai
                                </span>

                                <form v-else-if="l.status_pengesahan === 'menunggu_tindakan_user'" @submit.prevent="hantarSemula(l)"
                                    class="flex flex-col gap-2 p-2 bg-amber-50 border border-amber-200 rounded-xl text-left">
                                    <label class="text-[11px] font-bold text-amber-900">Kemaskini Ulasan / Tindakan Lanjut:</label>
                                    <textarea v-model="ulasanForm(l).ulasan" rows="2" required
                                        class="w-full text-xs p-2 border-amber-300 rounded-lg focus:ring-amber-500 focus:border-amber-500"
                                        placeholder="Taip ulasan/tindakan terkini di sini..." />
                                    <button type="submit" :disabled="ulasanForm(l).processing"
                                        class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-lg disabled:opacity-50">
                                        Hantar Semula
                                    </button>
                                </form>
                            </td>
                        </tr>

                        <tr v-if="!laporans.data.length">
                            <td colspan="6" class="p-8 text-center text-gray-400 font-medium">Tiada rekod laporan ditemui.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="laporans.links" />
        </div>
    </AppLayout>
</template>
