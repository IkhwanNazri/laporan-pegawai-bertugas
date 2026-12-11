<script setup>
import { computed, ref, watch } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import Pagination from '../../Components/Pagination.vue'
import LaporanPaparan from '../LaporanPaparan.vue'
import { formatTarikh, ringkas } from '../statusLaporan.js'
import { useSahkan } from '../../../composables/useSahkan.js'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import { faTrashCan, faPenToSquare, faEye } from '@fortawesome/free-solid-svg-icons'
import ChipPilihan from '../../Components/ChipPilihan.vue'
import ChipKalendar from '../../Components/ChipKalendar.vue'

const props = defineProps({
    laporans: { type: Object, required: true },
    kiraan: { type: Object, default: () => ({}) },
    tapis: { type: Object, default: () => ({ tab: 'semua', cari: '' }) },
    bahagians: { type: Array, default: () => [] },
})

const { sahkan: sahkanModal } = useSahkan()

// ---------------- Tab & carian ----------------
const TAB = [
    { kunci: 'semua', label: 'Semua' },
    { kunci: 'menunggu_ppkj', label: 'Menunggu PPKJ' },
    { kunci: 'perlu_tindakan', label: 'Perlu tindakan' },
    { kunci: 'belum_bertindak', label: 'Belum bertindak' },
    { kunci: 'selesai', label: 'Selesai' },
]
const cari = ref(props.tapis.cari ?? '')
const bulan = ref(props.tapis.bulan ?? '')
const bahagian = ref(props.tapis.bahagian ?? '')
const susun = ref(props.tapis.susun ?? 'tarikh_desc')

const SUSUNAN = [
    { nilai: 'tarikh_desc', label: 'Tarikh tugas (terbaru)' },
    { nilai: 'tarikh_asc', label: 'Tarikh tugas (terlama)' },
    { nilai: 'dibuat_desc', label: 'Dihantar (terbaru)' },
    { nilai: 'dibuat_asc', label: 'Dihantar (terlama)' },
    { nilai: 'nama_asc', label: 'Nama pegawai (A-Z)' },
    { nilai: 'nama_desc', label: 'Nama pegawai (Z-A)' },
]
const pilihanBahagian = computed(() => [
    { nilai: '', label: 'Semua bahagian' },
    ...props.bahagians.map(b => ({ nilai: String(b.id), label: b.nama_bahagian })),
])

// 12 bulan terakhir, cth { nilai: '2026-12', label: 'Disember 2026' }
const pilihanBulan = [
    { nilai: '', label: 'Semua bulan' },
    ...Array.from({ length: 12 }, (_, i) => {
        const t = new Date()
        t.setDate(1)
        t.setMonth(t.getMonth() - i)
        const nilai = `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}`
        return { nilai, label: t.toLocaleDateString('ms-MY', { month: 'long', year: 'numeric' }) }
    }),
]
const muatSemula = (tab = props.tapis.tab) => router.get('/pka/laporan', {
    ...(tab !== 'semua' && { tab }),
    ...(cari.value.trim() && { cari: cari.value.trim() }),
    ...(bulan.value && { bulan: bulan.value }),
    ...(bahagian.value && { bahagian: bahagian.value }),
    ...(susun.value !== 'tarikh_desc' && { susun: susun.value }),
}, { preserveState: true, preserveScroll: true, replace: true })

let tangguh
watch(cari, () => { clearTimeout(tangguh); tangguh = setTimeout(() => muatSemula(), 400) })
watch([bulan, bahagian, susun], () => muatSemula())
const adaTapisan = computed(() => bulan.value || bahagian.value || cari.value || susun.value !== 'tarikh_desc')

const setSemula = () => {
    cari.value = ''
    bulan.value = ''
    bahagian.value = ''
    susun.value = 'tarikh_desc'
}

// ---------------- Pilihan pukal ----------------
const dipilih = ref([])
const idHalaman = computed(() => props.laporans.data.map(l => l.id))
const pilihSemua = computed({
    get: () => idHalaman.value.length > 0 && idHalaman.value.every(id => dipilih.value.includes(id)),
    set: (ya) => { dipilih.value = ya ? [...idHalaman.value] : [] },
})
watch(() => props.laporans.data, () => { dipilih.value = dipilih.value.filter(id => idHalaman.value.includes(id)) })

const padamPukal = async () => {
    const n = dipilih.value.length
    if (!n) return
    const ok = await sahkanModal({ tajuk: `Padam ${n} laporan?`, mesej: 'Laporan yang dipilih akan dipadam terus dan tidak boleh dipulihkan.', butang: 'Padam', bahaya: true })
    if (ok) router.post('/pka/laporan/bulk-delete', { ids: dipilih.value }, { preserveScroll: true, onSuccess: () => { dipilih.value = [] } })
}

const padam = async (l) => {
    const ok = await sahkanModal({ tajuk: `Padam laporan ${l.kod_laporan}?`, mesej: 'Laporan ini akan dipadam terus dan tidak boleh dipulihkan.', butang: 'Padam', bahaya: true })
    if (ok) router.delete(`/pka/laporan/${l.id}`, { preserveScroll: true })
}

// ---------------- Pratonton (modal) ----------------
// LaporanPaparan perlukan bentuk jadual { ..., laporan }
const dilihat = ref(null)
const bukaPratonton = (l) => { dilihat.value = { ...(l.jadual ?? {}), laporan: l } }
const tutupPratonton = () => { dilihat.value = null }

// ---------------- Edit (modal) ----------------
const diedit = ref(null)
const STATUS_TINDAKAN = ['Tiada', 'Sudah Bertindak', 'Belum Bertindak']
const borangEdit = useForm({ ulasan: '', catatan_tambahan: '', nama_pegawai_terakhir: '', ulasan_ppkj: '', status_tindakan_pka: '' })
const bukaEdit = (l) => {
    diedit.value = l
    borangEdit.defaults({ ulasan: l.ulasan ?? '', catatan_tambahan: l.catatan_tambahan ?? '', nama_pegawai_terakhir: l.nama_pegawai_terakhir ?? '', ulasan_ppkj: l.ulasan_ppkj ?? '', status_tindakan_pka: l.status_tindakan_pka ?? '' })
    borangEdit.reset()
    borangEdit.clearErrors()
}
const tutupEdit = () => { diedit.value = null }
const simpanEdit = () => borangEdit.patch(`/pka/laporan/${diedit.value.id}`, { preserveScroll: true, onSuccess: tutupEdit })

// ---------------- Tindakan aliran ----------------
const hantarPpkj = async (id) => {
    const ok = await sahkanModal({ tajuk: 'Hantar laporan kepada PPKJ?', mesej: 'Laporan akan dihantar kepada PPKJ untuk pengesahan.', butang: 'Hantar' })
    if (ok) router.patch(`/pka/laporan/${id}/hantar-ppkj`, {}, { preserveScroll: true })
}
const forms = {}
const tindakanForm = (id) => (forms[id] ??= useForm({ status_tindakan_pka: '' }))
const sahkan = (id) => tindakanForm(id).patch(`/pka/laporan/${id}/selesai`, { preserveScroll: true })
</script>

<template>
    <AppLayout title="Senarai Laporan">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <!-- Tab status -->
            <div class="flex flex-wrap gap-1 p-1 rounded-2xl bg-white/70 ring-1 ring-white" role="tablist"
                aria-label="Tapis status laporan">
                <button v-for="t in TAB" :key="t.kunci" type="button" role="tab" :aria-selected="tapis.tab === t.kunci"
                    @click="muatSemula(t.kunci)" :class="['inline-flex items-center gap-2 h-9 px-4 rounded-xl text-[13px] font-medium transition-colors',
                        tapis.tab === t.kunci ? 'bg-purple-900 text-white shadow' : 'text-gray-600 hover:bg-white']">
                    {{ t.label }}
                    <span :class="['min-w-[22px] h-5 px-1.5 rounded-full text-[11px] font-semibold grid place-items-center tabular-nums',
                        tapis.tab === t.kunci ? 'bg-white/20' : 'bg-gray-100 text-gray-500']">{{ kiraan[t.kunci] ?? 0
                        }}</span>
                </button>
        </div>
            <Link href="/pka/jadual"
                class="inline-flex px-5 py-2.5 butang-kilat text-sm font-medium rounded-full hover:bg-purple-800 shadow-md">
                + Tambah Laporan
            </Link>
        </div>

        <div class="kad-kaca p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <label class="relative w-full sm:w-80">
                    <span class="sr-only">Cari laporan</span>
                    <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none"
                        viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" />
                    </svg>
                    <input v-model="cari" type="search" placeholder="Cari kod, pegawai, bahagian…"
                        class="kawalan-elok !pl-10" />
                </label>

                <div v-if="dipilih.length" class="flex items-center gap-3" role="status">
                    <span class="text-[13px] text-gray-600">{{ dipilih.length }} dipilih</span>
                    <button type="button" @click="padamPukal"
                        class="inline-flex items-center gap-2 h-9 px-4 rounded-full bg-red-600 text-white text-[13px] font-medium hover:bg-red-700">
                        <FontAwesomeIcon :icon="faTrashCan" /> Padam dipilih
                    </button>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <!-- filter tab atas -->
                    <div class="flex flex-wrap items-center gap-2">
                        <ChipKalendar v-model="bulan" label="Tarikh" />
                        <ChipPilihan v-model="bahagian" label="Bahagian" :pilihan="pilihanBahagian" />
                        <ChipPilihan v-model="susun" label="Susun" ikon="↕" :pilihan="SUSUNAN"
                            nilai-asal="tarikh_desc" />
                        <button v-if="adaTapisan" type="button" @click="setSemula"
                            class="h-9 px-3 text-[13px] font-medium text-gray-500 hover:text-purple-800">
                            ✕ Set semula
                        </button>
                    </div>

                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-sm text-gray-500 uppercase bg-white/40">
                            <th class="p-3 w-10"><input v-model="pilihSemua" type="checkbox"
                                    aria-label="Pilih semua laporan"
                                    class="rounded border-gray-300 text-purple-700 focus:ring-purple-500" /></th>
                            <th class="p-3">Kod Laporan</th>
                            <th class="p-3">Tarikh Tugas</th>
                            <th class="p-3">Pegawai</th>
                            <th class="p-3">Bahagian / Aras</th>
                            <th class="p-3 w-1/4">Ulasan Pegawai</th>
                            <th class="p-3 text-center text-red-500">Tindakan Lanjut Diperlukan?</th>
                            <th class="p-3 text-right"><span class="sr-only">Urus</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <tr v-for="l in laporans.data" :key="l.id"
                            :class="['hover:bg-white/40', dipilih.includes(l.id) && 'bg-purple-50/60']">
                            <td class="p-3 align-top"><input v-model="dipilih" type="checkbox" :value="l.id"
                                    :aria-label="`Pilih ${l.kod_laporan}`"
                                    class="rounded border-gray-300 text-purple-700 focus:ring-purple-500" /></td>
                            <td class="p-3 align-top font-semibold text-purple-900 whitespace-nowrap">{{ l.kod_laporan
                            }}</td>
                            <td class="p-3 align-top whitespace-nowrap">{{ formatTarikh(l.jadual?.tarikh) }}</td>
                            <td class="p-3 align-top">{{ l.jadual?.pegawai?.name ?? '-' }}</td>
                            <td class="p-3 align-top">{{ l.jadual?.bahagian?.kod_bahagian ?? '-' }} ({{ l.jadual?.aras
                            }})</td>
                            <td class="p-3 align-top text-gray-600">{{ ringkas(l.ulasan) }}</td>

                            <td class="p-3 text-center align-top border-l border-gray-100">
                                <button v-if="['dalam_proses', 'menunggu_pka'].includes(l.status_pengesahan)"
                                    @click="hantarPpkj(l.id)"
                                    class="px-3 py-1.5 text-xs font-medium text-white bg-purple-900 rounded-lg hover:bg-purple-800 shadow-sm">
                                    Hantar ke PPKJ
                                </button>

                                <span v-else-if="['dihantar_ppkj', 'dihantar'].includes(l.status_pengesahan)"
                                    class="inline-flex px-2.5 py-0.5 text-xs font-medium text-yellow-800 bg-yellow-50 border border-yellow-200 rounded-full">
                                    Menunggu PPKJ
                                </span>

                                <template v-else-if="l.status_pengesahan === 'disahkan'">
                                    <div
                                        class="text-left bg-blue-50/50 p-3 rounded-lg border border-blue-100 mb-2 text-xs">
                                        <span class="font-bold text-blue-900">Ulasan PPKJ:</span>
                                        <p class="italic text-gray-700 mt-1">"{{ l.ulasan_ppkj }}"</p>
                                    </div>
                                    <form @submit.prevent="sahkan(l.id)" class="flex flex-col gap-2">
                                        <select v-model="tindakanForm(l.id).status_tindakan_pka" required
                                            class="text-xs border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                                            <option value="">-- Pilih Tindakan --</option>
                                            <option v-for="s in STATUS_TINDAKAN" :key="s">{{ s }}</option>
                                        </select>
                                        <button type="submit" :disabled="tindakanForm(l.id).processing"
                                            class="px-3 py-1.5 bg-green-600 text-white text-xs font-bold rounded-lg hover:bg-green-700 disabled:opacity-50">
                                            Sahkan Tindakan
                                        </button>
                                    </form>
                                </template>

                                <div v-else-if="['menunggu_tindakan_user', 'ditolak'].includes(l.status_pengesahan)"
                                    class="flex flex-col items-center gap-1.5">
                                    <span
                                        class="px-2.5 py-1 text-xs bg-amber-100 text-amber-800 border border-amber-300 rounded-full font-semibold">Belum
                                        Bertindak</span>
                                    <span class="text-[10px] text-gray-500">Menunggu Pegawai Bertugas kemas kini &amp;
                                        hantar semula</span>
                                </div>

                                <div v-else-if="l.status_pengesahan === 'selesai'"
                                    class="flex flex-col items-center gap-1">
                                    <span
                                        class="px-3 py-1 text-xs bg-green-100 text-green-700 rounded-full font-bold border border-green-200">✓
                                        Selesai</span>
                                    <span class="text-[10px] text-gray-500 font-semibold uppercase">Tindakan PKA: {{
                                        l.status_tindakan_pka }}</span>
                                </div>
                            </td>

                            <td class="p-3 align-top text-right whitespace-nowrap">
                                <button type="button" @click="bukaPratonton(l)" :aria-label="`Lihat ${l.kod_laporan}`"
                                    title="Lihat laporan penuh"
                                    class="inline-grid place-items-center w-8 h-8 rounded-full text-gray-600 hover:bg-gray-100">
                                    <FontAwesomeIcon :icon="faEye" />
                                </button>
                                <button type="button" @click="bukaEdit(l)" :aria-label="`Edit ${l.kod_laporan}`"
                                    class="inline-grid place-items-center w-8 h-8 rounded-full text-purple-800 hover:bg-purple-100">
                                    <FontAwesomeIcon :icon="faPenToSquare" />
                                </button>
                                <button type="button" @click="padam(l)" :aria-label="`Padam ${l.kod_laporan}`"
                                    class="inline-grid place-items-center w-8 h-8 rounded-full text-red-600 hover:bg-red-50">
                                    <FontAwesomeIcon :icon="faTrashCan" />
                                </button>
                            </td>
                        </tr>

                        <tr v-if="!laporans.data.length">
                            <td colspan="8" class="p-6 text-center text-gray-400">Tiada rekod laporan ditemui.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="laporans.links" />
        </div>

        <!-- Modal pratonton laporan penuh -->
        <Teleport to="body">
            <div v-if="dilihat" class="fixed inset-0 z-[70] flex items-center justify-center p-4"
                @keydown.esc="tutupPratonton">
                <div class="absolute inset-0 bg-black/50" @click="tutupPratonton"></div>
                <div role="dialog" aria-modal="true" :aria-label="`Laporan ${dilihat.laporan?.kod_laporan}`"
                    class="relative w-full max-w-4xl max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-2xl">
                    <div class="sticky top-0 z-10 flex items-center justify-between gap-3 px-5 py-3 bg-white border-b">
                        <p class="font-semibold text-purple-900">{{ dilihat.laporan?.kod_laporan }}</p>
                        <button type="button" @click="tutupPratonton" aria-label="Tutup"
                            class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600">✕</button>
                    </div>
                    <div class="p-4">
                        <LaporanPaparan :jadual="dilihat" />
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Modal edit -->
        <Teleport to="body">
            <div v-if="diedit" class="fixed inset-0 z-[70] grid place-items-center bg-black/40 p-4"
                @click.self="tutupEdit" @keydown.esc="tutupEdit">
                <form @submit.prevent="simpanEdit" role="dialog" aria-modal="true" aria-labelledby="tajuk-edit"
                    class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl">

                    <h2 id="tajuk-edit" class="text-lg font-semibold text-gray-900">Edit laporan {{ diedit.kod_laporan
                    }}</h2>
                    <p class="mt-1 text-[13px] text-gray-500">{{ diedit.jadual?.pegawai?.name ?? '-' }} · {{
                        formatTarikh(diedit.jadual?.tarikh) }}</p>

                    <label class="block mt-4 text-[13px] font-medium text-gray-700">Status tindakan PKA
                        <select v-model="borangEdit.status_tindakan_pka"
                            class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:border-purple-600 focus:ring-purple-600">
                            <option value="">-- Belum ditetapkan --</option>
                            <option v-for="s in STATUS_TINDAKAN" :key="s">{{ s }}</option>
                        </select>
                    </label>

                    <label class="block mt-5 text-[13px] font-medium text-gray-700">Ulasan pegawai
                        <textarea v-model="borangEdit.ulasan" rows="3"
                            class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:border-purple-600 focus:ring-purple-600"></textarea>
                    </label>
                    <p v-if="borangEdit.errors.ulasan" class="text-xs text-red-600">{{ borangEdit.errors.ulasan }}</p>

                    <label class="block mt-4 text-[13px] font-medium text-gray-700">Catatan tambahan (Bahagian B)
                        <textarea v-model="borangEdit.catatan_tambahan" rows="2"
                            class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:border-purple-600 focus:ring-purple-600"></textarea>
                    </label>

                    <label class="block mt-4 text-[13px] font-medium text-gray-700">Pegawai terakhir meninggalkan
                        pejabat
                        <input v-model="borangEdit.nama_pegawai_terakhir" type="text" class="kawalan-elok mt-1" />
                    </label>

                    <div class="mt-5 pt-5 border-t border-gray-100">
                        <label class="block text-[13px] font-medium text-gray-700">Ulasan PPKJ
                            <textarea v-model="borangEdit.ulasan_ppkj" rows="2"
                                class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:border-purple-600 focus:ring-purple-600"></textarea>
                        </label>
                        <p v-if="borangEdit.errors.ulasan_ppkj" class="text-xs text-red-600">{{
                            borangEdit.errors.ulasan_ppkj }}
                        </p>


                        <p v-if="borangEdit.errors.status_tindakan_pka" class="text-xs text-red-600">{{
                            borangEdit.errors.status_tindakan_pka }}</p>
                    </div>

                    <div class="mt-6 flex justify-end gap-2">
                        <button type="button" @click="tutupEdit"
                            class="h-10 px-5 rounded-full text-sm font-medium text-gray-700 hover:bg-gray-100">Batal</button>
                        <button type="submit" :disabled="borangEdit.processing || !borangEdit.isDirty"
                            class="h-10 px-5 rounded-full bg-purple-900 text-white text-sm font-medium hover:bg-purple-800 disabled:opacity-50">Simpan</button>
                    </div>
                </form>
            </div>
        </Teleport>
    </AppLayout>
</template>
