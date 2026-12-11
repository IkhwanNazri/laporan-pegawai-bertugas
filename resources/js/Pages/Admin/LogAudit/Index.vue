<script setup>
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import Pagination from '../../Components/Pagination.vue'
import { roles } from '../roles.js'

const props = defineProps({
    logs: Object,
    tapis: Object,
    labelModul: Object,
    labelTindakan: Object,
})

const borang = reactive({ ...props.tapis })
const dibuka = ref(null)

const cari = () => router.get('/admin/log-audit', borang, { preserveState: true, preserveScroll: true })
const reset = () => router.get('/admin/log-audit')
const togol = (id) => { dibuka.value = dibuka.value === id ? null : id }

const warnaTindakan = {
    cipta: 'bg-green-100 text-green-700',
    kemas_kini: 'bg-blue-100 text-blue-700',
    padam: 'bg-red-100 text-red-700',
    log_masuk: 'bg-gray-100 text-gray-700',
    log_keluar: 'bg-gray-100 text-gray-700',
    log_masuk_gagal: 'bg-orange-100 text-orange-700',
    hantar_emel: 'bg-purple-100 text-purple-700',
    lantik: 'bg-amber-100 text-amber-700',
    gugur_lantikan: 'bg-amber-100 text-amber-700',
    tukar_peranan: 'bg-blue-100 text-blue-700',
    muat_naik_surat: 'bg-purple-100 text-purple-700',
    sahkan_surat: 'bg-green-100 text-green-700',
    pilih_pengganti: 'bg-teal-100 text-teal-700',
}

const kolum = (log) => [...new Set([...Object.keys(log.nilai_lama ?? {}), ...Object.keys(log.nilai_baru ?? {})])]
const papar = (v) => (v === null || v === undefined || v === '') ? '—' : (typeof v === 'object' ? JSON.stringify(v) : String(v))

const input = 'mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-purple-500 focus:ring-purple-500'
</script>

<template>
    <AppLayout title="Log Audit">
        <p class="text-sm text-gray-500 -mt-2">Rekod tindakan pengguna dalam sistem. Log hanya boleh dibaca dan tidak boleh diubah atau dipadam.</p>

        <form @submit.prevent="cari" class="kad-kaca p-4 grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
            <div>
                <label class="text-xs font-medium text-gray-600">Dari</label>
                <input v-model="borang.dari" type="date" :class="input">
            </div>
            <div>
                <label class="text-xs font-medium text-gray-600">Hingga</label>
                <input v-model="borang.hingga" type="date" :class="input">
            </div>
            <div>
                <label class="text-xs font-medium text-gray-600">Modul</label>
                <select v-model="borang.modul" :class="input">
                    <option value="">Semua</option>
                    <option v-for="(label, kod) in labelModul" :key="kod" :value="kod">{{ label }}</option>
                </select>
            </div>
            <div>
                <label class="text-xs font-medium text-gray-600">Tindakan</label>
                <select v-model="borang.tindakan" :class="input">
                    <option value="">Semua</option>
                    <option v-for="(label, kod) in labelTindakan" :key="kod" :value="kod">{{ label }}</option>
                </select>
            </div>
            <div class="col-span-2 md:col-span-1">
                <label class="text-xs font-medium text-gray-600">Carian</label>
                <input v-model="borang.carian" type="text" placeholder="Nama, keterangan, IP" :class="input">
            </div>
            <div class="col-span-2 md:col-span-1 flex gap-2">
                <button type="submit" class="flex-1 py-2 bg-purple-900 text-white rounded-lg text-sm font-medium hover:bg-purple-800">Tapis</button>
                <button type="button" @click="reset" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm hover:bg-gray-200">Set semula</button>
            </div>
        </form>

        <div class="kad-kaca p-4 md:p-6 overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[720px]">
                <thead>
                    <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase bg-white/40">
                        <th class="p-3 whitespace-nowrap">Masa</th>
                        <th class="p-3">Pengguna</th>
                        <th class="p-3">Modul</th>
                        <th class="p-3">Tindakan</th>
                        <th class="p-3">Keterangan</th>
                        <th class="p-3">IP</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    <template v-for="log in logs.data" :key="log.id">
                        <tr @click="togol(log.id)" class="border-b border-gray-100 hover:bg-white/50 cursor-pointer align-top">
                            <td class="p-3 whitespace-nowrap text-gray-600 tabular-nums">{{ log.masa }}</td>
                            <td class="p-3">
                                <div class="font-semibold text-gray-900">{{ log.nama_pengguna }}</div>
                                <div v-if="log.peranan" class="text-xs text-gray-500">{{ roles[log.peranan]?.label ?? log.peranan }}</div>
                            </td>
                            <td class="p-3 text-gray-700">{{ labelModul[log.modul] ?? log.modul }}</td>
                            <td class="p-3">
                                <span :class="['px-2 py-1 text-xs rounded-full font-semibold whitespace-nowrap', warnaTindakan[log.tindakan] ?? 'bg-gray-100 text-gray-700']">
                                    {{ labelTindakan[log.tindakan] ?? log.tindakan }}
                                </span>
                            </td>
                            <td class="p-3 text-gray-700">
                                {{ log.keterangan ?? '-' }}
                                <span v-if="kolum(log).length" class="ml-1 text-xs text-purple-700">{{ dibuka === log.id ? 'Tutup' : 'Butiran' }}</span>
                            </td>
                            <td class="p-3 text-gray-500 tabular-nums">{{ log.ip ?? '-' }}</td>
                        </tr>
                        <tr v-if="dibuka === log.id" class="bg-gray-50 border-b border-gray-100">
                            <td colspan="6" class="p-4">
                                <table v-if="kolum(log).length" class="w-full text-xs">
                                    <thead>
                                        <tr class="text-gray-500 uppercase">
                                            <th class="p-2 text-left w-48">Medan</th>
                                            <th class="p-2 text-left">Sebelum</th>
                                            <th class="p-2 text-left">Selepas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="k in kolum(log)" :key="k" class="border-t border-gray-200">
                                            <td class="p-2 font-mono text-gray-700">{{ k }}</td>
                                            <td class="p-2 text-red-700 break-all">{{ papar(log.nilai_lama?.[k]) }}</td>
                                            <td class="p-2 text-green-700 break-all">{{ papar(log.nilai_baru?.[k]) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <p class="mt-2 text-xs text-gray-400">
                                    <span v-if="log.subjek">Rekod: {{ log.subjek }} · </span>{{ log.user_agent ?? '' }}
                                </p>
                            </td>
                        </tr>
                    </template>
                    <tr v-if="!logs.data.length">
                        <td colspan="6" class="p-6 text-center text-gray-400">Tiada log ditemui.</td>
                    </tr>
                </tbody>
            </table>
            <Pagination :links="logs.links" />
        </div>
    </AppLayout>
</template>
