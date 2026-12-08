<script setup>
/**
 * Senarai jadual bertugas (PKA).
 * Tapis: bulan, bahagian -> pegawai, jenis (harian/mingguan), status e-mel. Susun: tarikh / dibuat / nama.
 * Penapis dihantar ke server (query string) supaya pagination kekal betul.
 */
import { computed, reactive, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import { useSahkan } from '../../../composables/useSahkan.js'

const props = defineProps({
    jaduals: { type: Object, default: () => ({ data: [], links: [] }) },
    tapis: { type: Object, default: () => ({}) },
    bahagians: { type: Array, default: () => [] }, // [{ id, nama_bahagian }]
    pegawais: { type: Array, default: () => [] }, // [{ id, name, bahagian_ids }]
})

// ---------------- Penapis ----------------
const tapis = reactive({
    bulan: props.tapis.bulan ?? '',
    bahagian: props.tapis.bahagian ?? '',
    pegawai: props.tapis.pegawai ? Number(props.tapis.pegawai) : '',
    jenis: props.tapis.jenis ?? '',
    emel: props.tapis.emel ?? '',
    susun: props.tapis.susun ?? 'tarikh_asc',
})

const pilihanJenis = [
    { kunci: '', label: 'Semua' },
    { kunci: 'harian', label: 'Harian' },
    { kunci: 'mingguan', label: 'Mingguan' },
]

const pilihanSusunan = [
    { kunci: 'tarikh_asc', label: 'Tarikh tugas (awal - lewat)' },
    { kunci: 'tarikh_desc', label: 'Tarikh tugas (lewat - awal)' },
    { kunci: 'dibuat_desc', label: 'Dicipta (terbaru)' },
    { kunci: 'dibuat_asc', label: 'Dicipta (terawal)' },
    { kunci: 'nama_asc', label: 'Nama (A - Z)' },
    { kunci: 'nama_desc', label: 'Nama (Z - A)' },
]

// Pilih bahagian -> hanya nama pegawai bahagian itu
const senaraiPegawai = computed(() =>
    tapis.bahagian ? props.pegawais.filter(p => p.bahagian_ids.includes(tapis.bahagian)) : props.pegawais
)

const muat = () => {
    const query = Object.fromEntries(Object.entries(tapis).map(([k, v]) => [k, v ?? '']))
    router.get('/pka/jadual', query, { preserveState: true, preserveScroll: true, replace: true })
}

watch(() => tapis.bahagian, () => {
    if (tapis.pegawai && !senaraiPegawai.value.some(p => p.id === tapis.pegawai)) tapis.pegawai = ''
})
watch(tapis, muat)

// Lihat / Export PDF ikut bulan, bahagian & jenis yang sedang ditapis (bulan wajib untuk lampiran)
const urlCetak = computed(() => {
    const bulan = tapis.bulan || new Date().toISOString().slice(0, 7)
    return new URLSearchParams(Object.entries({ bulan, bahagian: tapis.bahagian, jenis: tapis.jenis }).filter(([, v]) => v)).toString()
})

const adaTapisan = computed(() => tapis.bahagian || tapis.pegawai || tapis.jenis || tapis.emel)
const setSemula = () => Object.assign(tapis, { bahagian: '', pegawai: '', jenis: '', emel: '', susun: 'tarikh_asc' })

const labelBulan = computed(() => {
    if (!tapis.bulan) return 'Semua bulan'
    const [y, m] = tapis.bulan.split('-')
    return new Intl.DateTimeFormat('ms-MY', { month: 'long', year: 'numeric' }).format(new Date(y, m - 1, 1))
})

// ---------------- Pilihan baris ----------------
const jadualList = computed(() => props.jaduals?.data ?? [])
const selectedIds = ref([])
const selectAll = computed({
    get: () => jadualList.value.length > 0 && selectedIds.value.length === jadualList.value.length,
    set: (v) => { selectedIds.value = v ? jadualList.value.map(j => j.id) : [] },
})
watch(jadualList, () => { selectedIds.value = [] })

// ---------------- Format ----------------
const formatDate = (date) => date
    ? new Intl.DateTimeFormat('ms-MY', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(new Date(date))
    : '-'
const formatDay = (date) => date
    ? new Intl.DateTimeFormat('ms-MY', { weekday: 'long' }).format(new Date(date))
    : '-'
const isMingguan = (j) => String(j.jenis ?? '').toLowerCase() === 'mingguan'
const tarikhJadual = (j) => isMingguan(j) ? `${formatDate(j.tarikh_mula)} - ${formatDate(j.tarikh_tamat)}` : formatDate(j.tarikh)
const hariJadual = (j) => isMingguan(j) ? `${formatDay(j.tarikh_mula)} - ${formatDay(j.tarikh_tamat)}` : formatDay(j.tarikh)

const STATUS_EMEL = {
    dihantar: { label: 'Dihantar', kelas: 'bg-emerald-100 text-emerald-700' },
    gagal: { label: 'Gagal', kelas: 'bg-red-100 text-red-700' },
    tiada_emel: { label: 'Tiada e-mel', kelas: 'bg-gray-100 text-gray-500' },
}
const statusEmel = (j) => STATUS_EMEL[j.emel_status] ?? { label: 'Belum dihantar', kelas: 'bg-amber-100 text-amber-700' }

// ---------------- Tindakan ----------------
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')

const { sahkan, maklum } = useSahkan()
const hantarBorang = (id) => document.getElementById(id)?.submit()

const sendReminder = async (j) => {
    const ok = await sahkan({
        tajuk: j.emel_status === 'dihantar' ? 'Hantar semula e-mel jadual?' : 'Hantar e-mel jadual?',
        mesej: `E-mel jadual ${tarikhJadual(j)} akan dihantar kepada ${j.pegawai?.name ?? 'pegawai'} (${j.email}).`,
        butang: 'Hantar',
    })
    if (ok) hantarBorang(`reminder-form-${j.id}`)
}

const deleteJadual = async (j) => {
    const ok = await sahkan({
        tajuk: 'Padam jadual ini?',
        mesej: `Jadual ${tarikhJadual(j)} untuk ${j.pegawai?.name ?? 'pegawai'} akan dipadam. Tindakan ini tidak boleh dibatalkan.`,
        butang: 'Padam',
        bahaya: true,
    })
    if (ok) hantarBorang(`delete-form-${j.id}`)
}

const hantarPukal = async (idBorang, opsyen) => {
    if (!selectedIds.value.length) {
        await maklum({ tajuk: 'Tiada jadual dipilih', mesej: 'Tanda sekurang-kurangnya satu jadual dalam senarai terlebih dahulu.' })
        return
    }
    if (!(await sahkan(opsyen))) return

    const borang = document.getElementById(idBorang)
    borang.querySelectorAll('.bulk-id').forEach(el => el.remove())
    selectedIds.value.forEach(id => {
        const input = Object.assign(document.createElement('input'), { type: 'hidden', name: 'ids[]', value: id, className: 'bulk-id' })
        borang.appendChild(input)
    })
    borang.submit()
}

const submitBulkEmail = () => hantarPukal('bulkEmailForm', {
    tajuk: `Hantar e-mel kepada ${selectedIds.value.length} pegawai?`,
    mesej: 'E-mel jadual dihantar ke alamat e-mel dalam rekod personel. Pegawai tanpa e-mel akan dilangkau.',
    butang: 'Hantar',
})
const submitBulkDelete = () => hantarPukal('bulkDeleteForm', {
    tajuk: `Padam ${selectedIds.value.length} jadual?`,
    mesej: 'Jadual yang dipilih akan dipadam. Tindakan ini tidak boleh dibatalkan.',
    butang: 'Padam',
    bahaya: true,
})

const pilih = 'block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-purple-500 focus:ring-purple-500'
</script>

<template>
    <AppLayout>
        <div class="space-y-6 font-['Poppins']">
            <!-- HEADER -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Jadual Sistem Pegawai Bertugas</h1>
                    <p class="text-sm text-gray-500 mt-1">Senarai jadual, status e-mel dan tarikh dicipta</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a :href="`/pka/jadual/cetak?${urlCetak}`"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-white text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        Lihat
                    </a>
                    <a :href="`/pka/jadual/cetak/pdf?${urlCetak}`"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Export PDF
                    </a>
                    <a href="/pka/jadual/pilihan"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-purple-700 text-white rounded-lg hover:bg-purple-800 transition">
                        <span class="text-lg">+</span> Tambah Jadual
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <!-- CARD HEADER -->
                <div
                    class="px-6 py-5 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">Jadual Bulanan</h2>
                            <p class="text-sm text-gray-500 mt-0.5 capitalize">{{ labelBulan }}</p>
                        </div>

                        <!-- Tab jenis -->
                        <div class="flex gap-1 p-1 bg-gray-100 rounded-lg" role="tablist" aria-label="Jenis jadual">
                            <button v-for="j in pilihanJenis" :key="j.kunci" type="button" role="tab"
                                :aria-selected="tapis.jenis === j.kunci" @click="tapis.jenis = j.kunci"
                                :class="['px-3 py-1.5 text-sm font-semibold rounded-md transition-colors',
                                    tapis.jenis === j.kunci ? 'bg-white text-purple-900 shadow-sm' : 'text-gray-500 hover:text-gray-800']">
                                {{ j.label }}
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <form id="bulkEmailForm" action="/pka/jadual/bulk-email" method="POST">
                            <input type="hidden" name="_token" :value="csrfToken">
                            <button type="button" @click="submitBulkEmail"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-purple-700 text-white rounded-lg hover:bg-purple-800 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                Hantar Emel<span v-if="selectedIds.length"> ({{ selectedIds.length }})</span>
                            </button>
                        </form>
                        <form id="bulkDeleteForm" action="/pka/jadual/bulk-delete" method="POST">
                            <input type="hidden" name="_token" :value="csrfToken">
                            <button type="button" @click="submitBulkDelete"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3m-7 0h10" />
                                </svg>
                                Padam
                            </button>
                        </form>
                    </div>
                </div>

                <!-- PENAPIS -->
                <div
                    class="px-6 py-4 border-b border-gray-200 bg-gray-50/60 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Bulan</label>
                        <div class="flex gap-1">
                            <input v-model="tapis.bulan" type="month" :class="pilih">
                            <button v-if="tapis.bulan" type="button" @click="tapis.bulan = ''" title="Semua bulan"
                                class="shrink-0 px-2 text-xs font-semibold text-gray-500 border border-gray-300 rounded-lg bg-white hover:bg-gray-100">Semua</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Bahagian</label>
                        <select v-model="tapis.bahagian" :class="pilih">
                            <option value="">Semua bahagian</option>
                            <option v-for="b in bahagians" :key="b.id" :value="b.id">{{ b.nama_bahagian }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Pegawai</label>
                        <select v-model="tapis.pegawai" :class="pilih">
                            <option value="">Semua pegawai ({{ senaraiPegawai.length }})</option>
                            <option v-for="p in senaraiPegawai" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Status e-mel</label>
                        <select v-model="tapis.emel" :class="pilih">
                            <option value="">Semua status</option>
                            <option value="dihantar">Dihantar</option>
                            <option value="belum">Belum dihantar</option>
                            <option value="gagal">Gagal / tiada e-mel</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Susun</label>
                        <select v-model="tapis.susun" :class="pilih">
                            <option v-for="s in pilihanSusunan" :key="s.kunci" :value="s.kunci">{{ s.label }}</option>
                        </select>
                    </div>
                    <div v-if="adaTapisan" class="sm:col-span-2 lg:col-span-5 -mt-1">
                        <button type="button" @click="setSemula"
                            class="text-xs font-semibold text-purple-700 hover:underline">
                            ✕ Set semula penapis
                        </button>
                    </div>
                </div>

                <!-- TABLE -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left">
                                    <input v-model="selectAll" type="checkbox" aria-label="Pilih semua"
                                        class="rounded border-gray-300 text-purple-700 focus:ring-purple-500">
                                </th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Tarikh / Hari</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Jenis</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Nama</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Emel</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Status Emel</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Dicipta</th>
                                <th
                                    class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Hantar Emel</th>
                                <th
                                    class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                    Tindakan</th>
                            </tr>
                        </thead>

                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="jadual in jadualList" :key="jadual.id"
                                class="hover:bg-gray-50 transition align-top">
                                <td class="px-4 py-4">
                                    <input v-model="selectedIds" type="checkbox" :value="jadual.id"
                                        class="rounded border-gray-300 text-purple-700 focus:ring-purple-500">
                                </td>

                                <td class="px-4 py-4 whitespace-nowrap">
                                    <p class="text-sm font-medium text-gray-800">{{ tarikhJadual(jadual) }}</p>
                                    <p class="text-xs text-gray-500">{{ hariJadual(jadual) }} · Aras {{ jadual.aras }}
                                    </p>
                                </td>

                                <td class="px-4 py-4">
                                    <span
                                        :class="['inline-block px-2 py-0.5 rounded-full text-xs font-semibold capitalize',
                                            isMingguan(jadual) ? 'bg-emerald-100 text-emerald-700' : 'bg-purple-100 text-purple-700']">
                                        {{ jadual.jenis }}
                                    </span>
                                </td>

                                <td class="px-4 py-4 min-w-[220px]">
                                    <p class="text-sm font-medium text-gray-800">{{ jadual.pegawai?.name ?? '-' }}</p>
                                    <p class="text-xs text-gray-500">{{ jadual.bahagian ?? '-' }}</p>
                                    <p v-if="jadual.pegawai_ganti" class="text-xs text-gray-400">Ganti: {{
                                        jadual.pegawai_ganti }}</p>
                                </td>

                                <td class="px-4 py-4 text-sm text-gray-600 whitespace-nowrap">{{ jadual.email ?? '-' }}
                                </td>

                                <td class="px-4 py-4 whitespace-nowrap">
                                    <span
                                        :class="['inline-block px-2 py-0.5 rounded-full text-xs font-semibold', statusEmel(jadual).kelas]">
                                        {{ statusEmel(jadual).label }}
                                    </span>
                                    <p v-if="jadual.emel_dihantar_pada" class="mt-1 text-xs text-gray-500">
                                        {{ jadual.emel_dihantar_pada }}
                                        <span v-if="jadual.emel_bilangan > 1" class="text-gray-400">({{
                                            jadual.emel_bilangan }} kali)</span>
                                    </p>
                                </td>

                                <td class="px-4 py-4 whitespace-nowrap text-xs text-gray-600">{{ jadual.dibuat_pada ??
                                    '-' }}</td>

                                <td class="px-4 py-4 text-center">
                                    <form v-if="jadual.email" :id="`reminder-form-${jadual.id}`"
                                        :action="`/pka/jadual/${jadual.id}/reminder`" method="POST" class="inline">
                                        <input type="hidden" name="_token" :value="csrfToken">
                                        <button type="button" @click="sendReminder(jadual)"
                                            class="inline-flex items-center px-3 py-1.5 bg-purple-700 text-white text-sm rounded-lg hover:bg-purple-800 transition">
                                            {{ jadual.emel_status === 'dihantar' ? 'Hantar semula' : 'Hantar' }}
                                        </button>
                                    </form>
                                    <span v-else class="text-sm text-gray-400">Tiada Emel</span>
                                </td>

                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-center gap-1">
                                        <a :href="`/pka/jadual/${jadual.id}/edit`"
                                            class="p-2 text-yellow-600 hover:bg-yellow-50 rounded-lg transition"
                                            title="Edit">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.5-8.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 8.5-8.5z" />
                                            </svg>
                                        </a>
                                        <form :id="`delete-form-${jadual.id}`" :action="`/pka/jadual/${jadual.id}`"
                                            method="POST" class="inline">
                                            <input type="hidden" name="_token" :value="csrfToken">
                                            <input type="hidden" name="_method" value="DELETE">
                                            <button type="button" @click="deleteJadual(jadual)"
                                                class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition"
                                                title="Padam">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4h10M10 11v6m4-6v6M9 7V4h6v3" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="jadualList.length === 0">
                                <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                                    Tiada rekod jadual ditemui<span v-if="adaTapisan"> untuk penapis ini</span>.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div v-if="jaduals?.links?.length > 3"
                    class="px-6 py-4 border-t border-gray-200 flex flex-wrap items-center gap-2">
                    <template v-for="(link, index) in jaduals.links" :key="index">
                        <a v-if="link.url" :href="link.url" v-html="link.label"
                            class="px-3 py-2 text-sm rounded-lg border border-gray-200 hover:bg-gray-50 transition"
                            :class="{ 'bg-purple-700 text-white border-purple-700': link.active }"></a>
                        <span v-else v-html="link.label"
                            class="px-3 py-2 text-sm rounded-lg border border-gray-200 text-gray-400"></span>
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
