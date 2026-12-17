<script setup>
/**
 * PPKJ: isu belum selesai (Demo SPB 9/12/2026 perkara 8).
 * Isu = perkara senarai semak bertanda X dalam laporan bahagian PPKJ yang belum selesai.
 */
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import LaporanPaparan from '../Laporan/LaporanPaparan.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import Pagination from '../Components/Pagination.vue'
import { formatTarikh } from '../Laporan/statusLaporan.js'

defineProps({
    laporans: Object,
    jumlahIsu: { type: Number, default: 0 },
})

const STATUS = {
    dihantar_ppkj: { label: 'Menunggu pengesahan anda', kelas: 'bg-blue-100 text-blue-800' },
    disahkan: { label: 'Disahkan', kelas: 'lencana-sah' },
    menunggu_tindakan_user: { label: 'Menunggu tindakan pegawai', kelas: 'bg-amber-100 text-amber-800' },
    dalam_proses: { label: 'Dalam proses', kelas: 'bg-gray-100 text-gray-700' },
    menunggu_pka: { label: 'Menunggu PKA', kelas: 'bg-gray-100 text-gray-700' },
}
const status = (s) => STATUS[s] ?? { label: s, kelas: 'bg-gray-100 text-gray-700' }

// Laporan dipilih untuk paparan penuh (format sama seperti borang)
const dilihat = ref(null)
const lihat = (l) => (dilihat.value = { ...l.jadual, laporan: l })
</script>

<template>
    <AppLayout title="Isu Belum Selesai">
        <div class="kad-kaca p-6">
            <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-base font-bold text-gray-800 uppercase">Isu belum selesai</h3>
                    <p class="text-sm text-gray-500">Perkara senarai semak yang ditanda <strong class="text-white bg-red-500  px-5" >X(Isu & Aduan)</strong>
                        dalam laporan yang belum diselesaikan.</p>
                </div>
                <p class="text-sm font-semibold butang-oren  rounded-full px-4 py-1.5">
                    {{ jumlahIsu }} isu · {{ laporans.total }} laporan</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-sm text-gray-500 uppercase bg-white/40">
                            <th class="p-3">Laporan</th>
                            <th class="p-3 w-2/5">Isu</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <tr v-for="l in laporans.data" :key="l.id" class="hover:bg-white/50 align-top">
                            <td class="p-3">
                                <p class="font-bold text-purple-900">{{ l.kod_laporan }}</p>
                                <p class="text-gray-600">{{ formatTarikh(l.tarikh_laporan ?? l.jadual?.tarikh) }} · Aras {{ l.jadual?.aras ?? '-' }}</p>
                                <p class="text-gray-600 uppercase font-medium">{{ l.jadual?.pegawai?.name ?? '-' }}</p>
                                <p v-if="l.penghantar && l.penghantar.id !== l.jadual?.user_id" class="text-xs text-gray-500">
                                    Dihantar oleh wakil: {{ l.penghantar.name }}</p>
                            </td>
                            <td class="p-3">
                                <ul class="space-y-1.5">
                                    <li v-for="(i, k) in l.isu" :key="k" class="flex gap-2">
                                        <span class="mt-0.5 grid place-items-center w-4 h-4 shrink-0 rounded bg-red-500 text-white text-[10px] font-bold">X</span>
                                        <span>
                                            <span class="text-gray-800">{{ i.perkara }}</span>
                                            <span v-if="i.catatan" class="block text-xs text-gray-500">Catatan: {{ i.catatan }}</span>
                                        </span>
                                    </li>
                                </ul>
                                <p v-if="l.tindakan_ppkj === 'perlu'" class="inline-flex px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-100 text-amber-800">
                                    Perlu tindakan (ditanda PPKJ)</p>
                                <p v-if="!l.isu.length" class="text-xs text-gray-500">Tiada perkara bertanda X; dihantar atas keputusan PPKJ.</p>
                                <p v-if="l.ulasan_ppkj" class="mt-2 text-xs text-gray-500">Ulasan PPKJ: {{ l.ulasan_ppkj }}</p>
                            </td>
                            <td class="p-3">
                                <span :class="['inline-flex px-10 py-1 text-xs font-semibold rounded-full', status(l.status_pengesahan).kelas]">
                                    {{ status(l.status_pengesahan).label }}</span>
                            </td>
                            <td class="p-3 text-right space-y-1.5">
                                <button type="button" @click="lihat(l)"
                                    class="inline-flex px-3 py-1 gap-3 items-center text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg">
                                    <span class="text-gray-500"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
                                        <path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" />
                                        <path fill-rule="evenodd" d="M1.323 11.447C2.811 6.976 7.028 3.75 12.001 3.75c4.97 0 9.185 3.223 10.675 7.69.12.362.12.752 0 1.113-1.487 4.471-5.705 7.697-10.677 7.697-4.97 0-9.186-3.223-10.675-7.69a1.762 1.762 0 0 1 0-1.113ZM17.25 12a5.25 5.25 0 1 1-10.5 0 5.25 5.25 0 0 1 10.5 0Z" clip-rule="evenodd" />
                                        </svg>

                                    </span>
                                    Lihat laporan</button>
                                <Link v-if="l.status_pengesahan === 'dihantar_ppkj'" href="/ppkj/pengesahan"
                                    class="block text-xs font-semibold text-purple-700 hover:underline">Sahkan →</Link>
                            </td>
                        </tr>
                        <tr v-if="!laporans.data.length">
                            <td colspan="4" class="p-8 text-center text-gray-400 font-medium">Tiada isu belum selesai</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="laporans.links" />
        </div>

        <!-- Paparan penuh laporan -->
        <div v-if="dilihat" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @click.self="dilihat = null">
            <div class="max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-xl">
                <div class="flex justify-end p-3">
                    <button type="button" @click="dilihat = null" class="px-3 py-1 text-sm text-gray-600 hover:text-gray-900">Tutup ✕</button>
                </div>
                <LaporanPaparan :jadual="dilihat" />
            </div>
        </div>
    </AppLayout>
</template>
