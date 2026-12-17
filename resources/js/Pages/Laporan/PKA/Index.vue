<script setup>
import { computed, ref, watch } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import Pagination from '../../Components/Pagination.vue'
import LaporanPaparan from '../LaporanPaparan.vue'
import { formatTarikh } from '../statusLaporan.js'
import { useSahkan } from '../../../composables/useSahkan.js'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import { faTrashCan, faPenToSquare, faEye } from '@fortawesome/free-solid-svg-icons'
import ChipPilihan from '../../Components/ChipPilihan.vue'
import ChipKalendar from '../../Components/ChipKalendar.vue'
import SelTindakan from './SelTindakan.vue'
import ModalMuatTurun from '../Komponen/ModalMuatTurun.vue'

const props = defineProps({
    laporans: { type: Object, required: true },
    kiraan: { type: Object, default: () => ({}) },
    tapis: { type: Object, default: () => ({ tab: 'semua', cari: '' }) },
    bahagians: { type: Array, default: () => [] },
    muatTurun: { type: Object, default: null }, // pilihan section muat turun laporan
    bacaSahaja: { type: Boolean, default: false }, // Admin/Superadmin: lihat semua aras, tiada tindakan/ubah/padam
})

// Label status untuk paparan baca sahaja (tanpa butang tindakan PKA)
const LABEL_STATUS = {
    dalam_proses: 'Belum dihantar ke PPKJ', menunggu_pka: 'Belum dihantar ke PPKJ',
    dihantar_ppkj: 'Menunggu PPKJ', dihantar: 'Menunggu PPKJ',
    disahkan: 'Disahkan PPKJ', menunggu_tindakan_user: 'Belum bertindak', ditolak: 'Belum bertindak',
    selesai: 'Selesai',
}

const { sahkan: sahkanModal } = useSahkan()
const bukaMuatTurun = ref(false)

// ---------------- Tab & carian ----------------
const TAB = [
    { kunci: 'semua', label: 'Semua' },
    { kunci: 'menunggu_ppkj', label: 'Menunggu PPKJ' },
    // { kunci: 'sudah_bertindak', label: 'Sudah Bertindak' },
    { kunci: 'belum', label: 'Belum' },
    { kunci: 'selesai', label: 'Selesai' },
]
const cari = ref(props.tapis.cari ?? '')
const bulan = ref(props.tapis.bulan ?? '')
const bahagian = ref(props.tapis.bahagian ?? '')
const dari = ref(props.tapis.dari ?? '')
const hingga = ref(props.tapis.hingga ?? '')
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
    ...(dari.value && { dari: dari.value }),
    ...(hingga.value && { hingga: hingga.value }),
    ...(susun.value !== 'tarikh_desc' && { susun: susun.value }),
}, { preserveState: true, preserveScroll: true, replace: true })

let tangguh
watch(cari, () => { clearTimeout(tangguh); tangguh = setTimeout(() => muatSemula(), 400) })
watch([bulan, bahagian, dari, hingga, susun], () => muatSemula())
const adaTapisan = computed(() => bulan.value || bahagian.value || dari.value || hingga.value || cari.value || susun.value !== 'tarikh_desc')

// Pautan eksport Excel: penapis semasa (tab, carian, bahagian, tempoh)
const urlEksport = computed(() => '/pka/laporan/eksport?' + new URLSearchParams(Object.entries({
    tab: props.tapis.tab !== 'semua' ? props.tapis.tab : '',
    cari: cari.value.trim(), bulan: bulan.value, bahagian: bahagian.value, dari: dari.value, hingga: hingga.value,
}).filter(([, v]) => v)).toString())

const setSemula = () => {
    cari.value = ''
    bulan.value = ''
    bahagian.value = ''
    dari.value = ''
    hingga.value = ''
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
const STATUS_TINDAKAN = ['Tiada', 'Belum', 'Selesai']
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
</script>

<template>
    <AppLayout title="Senarai Laporan">
        <!-- Admin/Superadmin: kembali ke pilihan jenis laporan -->
        <div v-if="bacaSahaja" class="mb-4 flex items-center gap-3 px-1">
            <Link href="/laporan-admin"
                class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1.5 text-[13px] font-semibold text-[#7A3FD1] shadow-sm ring-1 ring-black/5 transition active:scale-95">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                Jenis laporan
            </Link>
            <h1 class="text-[22px] font-semibold tracking-[-0.02em]">Laporan Penuh</h1>
        </div>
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
        <div class="infline-flex gap-3 space-x-2">


            <Link v-if="!bacaSahaja" href="/pka/jadual"
                class="inline-flex px-5 py-2.5 butang-kilat text-sm font-medium rounded-full hover:bg-purple-800 shadow-md">
                + Tambah Laporan
            </Link>
            <!-- Demo SPB 9/12/2026 perkara 9: laporan pematuhan & laporan harian -->
            <button v-if="muatTurun" type="button" @click="bukaMuatTurun = true"
                class="inline-flex px-5 py-2.5 text-sm font-medium butang-merah hover:bg-purple-50 shadow-md">
                ⤓ {{ bacaSahaja ? 'Muat Turun Laporan Harian' : 'Muat Turun Laporan' }}
            </button>
            <!-- Excel: senarai ikut penapis semasa -->
            <a v-if="bacaSahaja" :href="urlEksport"
                class="inline-flex px-5 py-2.5 text-sm font-medium butang-hijau shadow-md">
                ⤓ Muat Turun Excel
            </a>
        </div>
        </div>

        <div class="kad-kaca p-6">
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 mb-4">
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
                        <label class="inline-flex h-9 items-center gap-2 rounded-full bg-white px-3.5 text-[13px] font-medium text-gray-600 ring-1 ring-gray-200">
                            Dari
                            <input v-model="dari" type="date" :max="hingga || undefined" aria-label="Tarikh dari"
                                class="border-0 bg-transparent p-0 text-[13px] text-gray-800 focus:ring-0" />
                        </label>
                        <label class="inline-flex h-9 items-center gap-2 rounded-full bg-white px-3.5 text-[13px] font-medium text-gray-600 ring-1 ring-gray-200">
                            Hingga
                            <input v-model="hingga" type="date" :min="dari || undefined" aria-label="Tarikh hingga"
                                class="border-0 bg-transparent p-0 text-[13px] text-gray-800 focus:ring-0" />
                        </label>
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
                            <th v-if="!bacaSahaja" class="p-3 w-10"><input v-model="pilihSemua" type="checkbox"
                                    aria-label="Pilih semua laporan"
                                    class="rounded border-gray-300 text-purple-700 focus:ring-purple-500" /></th>
                            <th class="p-3">Laporan</th>
                            <th class="p-3">Pegawai</th>
                            <th class="p-3">Bahagian / Aras</th>
                            <th class="p-3 min-w-[14rem]">Catatan Kerosakan / Isu</th>
                            <th class="p-3 text-center text-red-500">Tindakan Lanjut</th>
                            <th class="p-3 text-right"><span class="sr-only">Urus</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        <tr v-for="l in laporans.data" :key="l.id"
                            :class="['hover:bg-white/40', dipilih.includes(l.id) && 'bg-purple-50/60']">
                            <td v-if="!bacaSahaja" class="p-3 align-top"><input v-model="dipilih" type="checkbox" :value="l.id"
                                    :aria-label="`Pilih ${l.kod_laporan}`"
                                    class="rounded border-gray-300 text-purple-700 focus:ring-purple-500" /></td>
                            <td class="p-3 align-top whitespace-nowrap">
                                <p class="font-semibold text-purple-900">{{ l.kod_laporan }}</p>
                                <p class="text-xs text-gray-500">{{ formatTarikh(l.tarikh_laporan ?? l.jadual?.tarikh) }}</p>
                            </td>
                            <td class="p-3 align-top">{{ l.jadual?.pegawai?.name ?? '-' }}
                                <p v-if="l.penghantar && l.penghantar.id !== l.jadual?.user_id" class="text-xs text-gray-500">Dihantar oleh wakil: {{ l.penghantar.name }}</p></td>
                            <td class="p-3 align-top">
                                <p class="font-medium text-gray-800">{{ l.jadual?.bahagian?.kod_bahagian ?? '-' }}</p>
                                <p class="text-xs text-gray-500">Aras {{ l.jadual?.aras ?? '-' }}</p>
                            </td>
                            <td class="p-3 align-top text-gray-600">
                                <ul v-if="l.isu?.length" class="space-y-1.5">
                                    <li v-for="(i, k) in l.isu" :key="k" class="flex gap-2">
                                        <span class="mt-0.5 grid h-4 w-4 shrink-0 place-items-center rounded bg-red-500 text-[10px] font-bold text-white">X</span>
                                        <span>
                                            <span class="text-gray-800">{{ i.perkara }}</span>
                                            <span v-if="i.catatan" class="block text-xs text-gray-500">Catatan: {{ i.catatan }}</span>
                                        </span>
                                    </li>
                                </ul>
                                <p v-else class="text-gray-400">Tiada ulasan</p>
                            </td>

                            <td class="p-3 align-top border-l border-gray-100">
                                <p v-if="bacaSahaja" class="text-center text-[13px] font-medium text-gray-700">{{ LABEL_STATUS[l.status_pengesahan] ?? '-' }}</p>
                                <SelTindakan v-else :laporan="l" @hantar-ppkj="hantarPpkj" />
                            </td>
<!-- tundakan icon -->
                            <td class="p-3 align-top text-right whitespace-nowrap">
                                <button type="button" @click="bukaPratonton(l)" :aria-label="`Lihat ${l.kod_laporan}`"
                                    title="Lihat laporan penuh"
                                    class="inline-grid place-items-center w-8 h-8 rounded-full text-gray-600 hover:bg-gray-100">
                                    <FontAwesomeIcon :icon="faEye" />
                                </button>
                                <button v-if="!bacaSahaja" type="button" @click="bukaEdit(l)" :aria-label="`Edit ${l.kod_laporan}`"
                                    class="inline-grid place-items-center w-8 h-8 rounded-full text-purple-800 hover:bg-purple-100">
                                    <FontAwesomeIcon :icon="faPenToSquare" />
                                </button>
                                <button v-if="!bacaSahaja" type="button" @click="padam(l)" :aria-label="`Padam ${l.kod_laporan}`"
                                    class="inline-grid place-items-center w-8 h-8 rounded-full text-red-600 hover:bg-red-50">
                                    <FontAwesomeIcon :icon="faTrashCan" />
                                </button>
                            </td>
                        </tr>

                        <tr v-if="!laporans.data.length">
                            <td :colspan="bacaSahaja ? 6 : 7" class="p-6 text-center text-gray-400">Tiada rekod laporan ditemui.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :links="laporans.links" />
        </div>

        <ModalMuatTurun v-if="muatTurun" v-model="bukaMuatTurun" :bahagians="muatTurun.bahagians" :lalai="muatTurun.lalai"
            :papar="bacaSahaja ? 'harian' : 'semua'" />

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
                        formatTarikh(diedit.tarikh_laporan ?? diedit.jadual?.tarikh) }}</p>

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
