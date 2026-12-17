<script setup>
/**
 * Seksyen Lantikan dalam Pengurusan: lantik PPKJ / PKA ikut bahagian, urus surat lantikan.
 * Data datang dari PengurusanController (seksyen=lantikan&jenis=ppkj|pka).
 */
import { ref, computed, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { roles } from '../../Admin/roles.js'
import { useSahkan } from '../../../composables/useSahkan.js'

const props = defineProps({
    jenis: Object,
    bahagians: Array,
    akaunTest: Array,
    senaraiAras: Array,
    templatAktif: { type: Object, default: null }, // templat surat aktif bagi jenis ini
})

// Tab jenis lantikan (PPKJ | PKA)
const JENIS_TAB = [
    { kod: 'ppkj', label: 'PPKJ' },
    { kod: 'pka', label: 'PKA' },
]
const tukarJenis = (kod) => {
    if (kod !== props.jenis.kod) router.get('/pengurusan', { seksyen: 'lantikan', jenis: kod }, { preserveScroll: true, replace: true })
}

// Tab TEST (akaun dari jadual users yang tiada dalam pegawai): diletak selepas semua bahagian
const ID_TEST = 'test'
const semuaTab = computed(() => [
    ...props.bahagians,
    { id: ID_TEST, test: true, singkatan: 'TEST', nama: 'Akaun Test (jadual users)', pegawai: props.akaunTest },
])

const baseUrl = computed(() => `/admin/lantikan/${props.jenis.kod}`)

const dilantikDalam = (bahagian) => bahagian.pegawai.filter(p => p.role === props.jenis.role)
const bolehDilantik = (p) => !p.role || p.role === 'pegawai_bertugas'
const dicadangkan = (p) => props.jenis.jawatan_dicadangkan && p.jawatan === props.jenis.jawatan_dicadangkan

const jumlahLengkap = computed(() => props.bahagians.filter(b => dilantikDalam(b).length).length)

// ---- Bahagian dipilih (diingat dalam URL supaya kekal bila refresh) ----
const idAwal = new URLSearchParams(window.location.search).get('bahagian')
const dipilihId = ref(semuaTab.value.find(b => String(b.id) === idAwal)?.id ?? semuaTab.value[0]?.id)
const dipilih = computed(() => semuaTab.value.find(b => b.id === dipilihId.value))

const pilihBahagian = (id) => {
    dipilihId.value = id
    cariPegawai.value = ''
    batalPilih()
    const url = new URL(window.location)
    url.searchParams.set('bahagian', id)
    window.history.replaceState(window.history.state, '', url)
}

// ---- Carian ----
const cariBahagian = ref('')
const bahagianDitapis = computed(() => {
    const q = cariBahagian.value.trim().toLowerCase()
    if (!q) return semuaTab.value
    return semuaTab.value.filter(b =>
        b.nama.toLowerCase().includes(q)
        || b.singkatan.toLowerCase().includes(q)
        || b.pegawai.some(p => p.name.toLowerCase().includes(q)),
    )
})

const cariPegawai = ref('')
watch(cariBahagian, (q) => { cariPegawai.value = q })

// ---- Tapis kelayakan bertugas ----
// kecuali_gred: gred 48 ke atas (automatik, garis panduan); dikecualikan: ditanda manual oleh Admin
const tidakLayak = (p) => p.kecuali_gred || p.dikecualikan
const tapisKelayakan = ref('semua') // semua | layak | dikecualikan
const pilihanKelayakan = computed(() => {
    const semua = (dipilih.value?.pegawai ?? []).filter(p => p.role !== props.jenis.role)
    return [
        { kunci: 'semua', label: 'Semua', bil: semua.length },
        { kunci: 'layak', label: 'Layak bertugas', bil: semua.filter(p => !tidakLayak(p)).length },
        { kunci: 'dikecualikan', label: 'Dikecualikan', bil: semua.filter(tidakLayak).length },
    ]
})

const senaraiPegawai = computed(() => {
    if (!dipilih.value) return []
    const q = cariPegawai.value.trim().toLowerCase()
    return dipilih.value.pegawai
        .filter(p => p.role !== props.jenis.role)
        .filter(p => !q || p.name.toLowerCase().includes(q) || (p.jawatan ?? '').toLowerCase().includes(q))
        .filter(p => tapisKelayakan.value === 'semua' || (tapisKelayakan.value === 'layak' ? !tidakLayak(p) : tidakLayak(p)))
        .sort((a, b) => dicadangkan(b) - dicadangkan(a))
})

// ---- Tindakan ----
const { sahkan } = useSahkan()

// PKA: pilih nama dahulu, kemudian pilih aras di bawah sebelum dilantik
const perluAras = computed(() => props.jenis.kod === 'pka')
const calon = ref(null)
const arasDipilih = ref('')
const sayapDipilih = ref('')
const SAYAP = [{ nilai: 'kiri', label: 'Kiri' }, { nilai: 'kanan', label: 'Kanan' }]
const pilihCalon = (p) => {
    if (!perluAras.value) return lantik(p)
    calon.value = calon.value?.nokp === p.nokp ? null : p
    arasDipilih.value = ''
    sayapDipilih.value = ''
}
const batalPilih = () => { calon.value = null; arasDipilih.value = ''; sayapDipilih.value = '' }

const lantik = async (p, aras = null, sayap = null) => {
    const sedia = dilantikDalam(dipilih.value)
    if (sedia.length) {
        const nama = sedia.map(s => s.name).join(', ')
        const ok = await sahkan({
            tajuk: `Tambah ${props.jenis.singkatan} lagi?`,
            mesej: `${dipilih.value.singkatan} sudah ada ${props.jenis.singkatan}: ${nama}.\n${p.name} akan dilantik juga.`,
            butang: 'Lantik',
        })
        if (!ok) return
    }
    router.post(baseUrl.value, { nokp: p.nokp, aras, sayap }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: batalPilih,
    })
}

const kecualikan = async (p) => {
    const ok = await sahkan({
        tajuk: `Kecualikan ${p.name}?`,
        mesej: 'Nama ini tidak akan muncul dalam borang jadual dan laporan Pegawai Bertugas. Boleh dibatalkan kemudian.',
        butang: 'Kecualikan',
        bahaya: true,
    })
    if (ok) router.post('/admin/pengecualian', { nokp: p.nokp }, { preserveScroll: true, preserveState: true })
}
const batalKecuali = (p) => router.delete(`/admin/pengecualian/${encodeURIComponent(p.nokp)}`, { preserveScroll: true, preserveState: true })

// ---- Surat lantikan: Admin muat naik, PKA/PPKJ muat naik semula pengesahan ----
// Jana surat lantikan (PDF) daripada templat aktif
const janaSurat = async (p) => {
    const ok = await sahkan({
        tajuk: `Jana surat lantikan ${p.name}?`,
        mesej: `Surat akan dijana daripada templat "${props.templatAktif.nama}" dan dihantar melalui e-mel.${p.surat ? ' Surat sedia ada akan diganti.' : ''}`,
        butang: 'Jana & hantar',
    })
    if (ok) router.post(`/admin/lantikan/${props.jenis.kod}/${p.user_id}/surat/jana`, {}, { preserveScroll: true, preserveState: true })
}

// Padam surat lantikan (dan surat ditandatangani): kad kembali ke "Belum dihantar"
const padamSurat = async (p) => {
    const ok = await sahkan({
        tajuk: `Padam surat lantikan ${p.name}?`,
        mesej: 'Surat lantikan dan surat ditandatangani (jika ada) akan dipadam. Lantikan pegawai tidak terjejas.',
        butang: 'Padam',
        bahaya: true,
    })
    if (ok) router.delete(`/admin/lantikan/${props.jenis.kod}/${p.user_id}/surat`, { preserveScroll: true, preserveState: true })
}

// Modal pratonton penuh surat lantikan
// { name, user_id, tajuk, url, jana }: templat (boleh Jana & hantar) atau fail surat (papar sahaja, tanpa muat turun)
const pratonton = ref(null)
const bukaTemplat = (p) => { pratonton.value = { ...p, tajuk: 'Pratonton surat lantikan', url: `/admin/lantikan/${props.jenis.kod}/${p.user_id}/surat/pratonton`, jana: true } }
const bukaFail = (p, tajuk, url) => { pratonton.value = { ...p, tajuk, url: `${url}#toolbar=0&navpanes=0`, jana: false } }

// Status 3 langkah surat lantikan untuk kad nama
const langkahSurat = (p) => [
    { label: 'Dilantik', siap: true },
    { label: 'Surat dihantar (e-mel)', siap: !!p.surat, masa: p.surat?.dimuat_naik_pada },
    { label: 'Ditandatangani & dihantar semula', siap: p.surat?.status === 'disahkan', masa: p.surat?.disahkan_pada },
]

const muatNaikSurat = async (p, event) => {
    const fail = event.target.files?.[0]
    event.target.value = ''
    if (!fail) return
    if (p.surat) {
        const ok = await sahkan({
            tajuk: 'Ganti surat lantikan?',
            mesej: `Surat lama ${p.name} akan diganti${p.surat.status === 'disahkan' ? ' dan pengesahannya dibatalkan' : ''}. E-mel baharu akan dihantar.`,
            butang: 'Ganti',
        })
        if (!ok) return
    }
    router.post(`/admin/lantikan/${props.jenis.kod}/${p.user_id}/surat`, { fail }, { forceFormData: true, preserveScroll: true, preserveState: true })
}

const gugurkan = async (userId, nama) => {
    const ok = await sahkan({
        tajuk: `Gugurkan ${nama}?`,
        mesej: `${nama} tidak lagi ${props.jenis.singkatan}. Peranan akan kembali kepada Pegawai Bertugas.`,
        butang: 'Gugurkan',
        bahaya: true,
    })
    if (ok) router.delete(`${baseUrl.value}/${userId}`, { preserveScroll: true, preserveState: true })
}
</script>

<template>
    <div class="space-y-6 pb-10 font-['Poppins']">
        <p class="text-sm text-gray-500">
            {{ jenis.nama }}: <span class="font-semibold text-gray-800">{{ jumlahLengkap }} / {{ bahagians.length }}</span>
            bahagian sudah ada lantikan.
        </p>

        <p v-if="$page.props.errors.fail" class="p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">{{ $page.props.errors.fail }}</p>

        <!-- ============ TAB JENIS (PPKJ | PKA) ============ -->
        <div role="tablist" aria-label="Jenis lantikan" class="flex flex-wrap gap-2">
            <button v-for="t in JENIS_TAB" :key="t.kod" type="button" role="tab" :aria-selected="jenis.kod === t.kod"
                @click="tukarJenis(t.kod)"
                :class="['px-4 py-2 rounded-full text-sm font-semibold border transition-colors',
                    jenis.kod === t.kod ? 'bg-purple-900 border-purple-900 text-white shadow' : 'bg-white border-gray-200 text-gray-700 hover:border-purple-300 hover:bg-purple-50']">
                {{ t.label }}
            </button>
        </div>

        <!-- ============ TAB BAHAGIAN ============ -->
        <nav class="kad-kaca p-3">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3 px-1">
                <div class="flex items-center gap-4 text-xs text-gray-500">
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-green-500"></span>Ada {{ jenis.singkatan }}</span>
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-400"></span>Belum dilantik</span>
                </div>
                <input v-model="cariBahagian" type="search" placeholder="Cari bahagian atau nama pegawai..."
                    class="w-full sm:w-72 rounded-xl border-gray-200 text-sm focus:border-purple-700 focus:ring-purple-700">
            </div>

            <div role="tablist" class="flex flex-wrap gap-2">
                <button v-for="b in bahagianDitapis" :key="b.id" role="tab" :aria-selected="b.id === dipilihId"
                    :title="b.nama" @click="pilihBahagian(b.id)"
                    :class="['flex items-center gap-2 px-3.5 py-2 rounded-full text-sm font-semibold border transition-colors',
                        b.test
                            ? (b.id === dipilihId
                                ? 'bg-orange-600 border-orange-600 text-white shadow'
                                : 'bg-orange-50 border-dashed border-orange-400 text-orange-700 hover:bg-orange-100')
                            : b.id === dipilihId
                                ? 'bg-purple-900 border-purple-900 text-white shadow'
                                : 'bg-white border-gray-200 text-gray-700 hover:border-purple-300 hover:bg-purple-50']">
                    <span :class="['w-2 h-2 rounded-full', dilantikDalam(b).length ? 'bg-green-500' : 'bg-amber-400']"></span>
                    {{ b.singkatan }}
                </button>
                <p v-if="!bahagianDitapis.length" class="px-2 py-2 text-sm text-gray-400">Tiada padanan.</p>
            </div>
        </nav>

        <!-- ============ BUTIRAN BAHAGIAN ============ -->
        <section v-if="dipilih" class="space-y-6 min-w-0">
            <div class="kad-kaca p-6">
                <p class="text-xs font-semibold text-purple-700 uppercase flex items-center gap-2">
                    {{ dipilih.singkatan }}
                    <span v-if="dipilih.test"
                        class="text-[10px] px-2 py-0.5 rounded-full bg-orange-100 text-orange-700 normal-case">Untuk ujian sahaja</span>
                </p>
                <h2 class="text-lg font-bold text-gray-900">{{ dipilih.nama }}</h2>
                <p class="text-xs text-gray-500 mb-4">{{ dipilih.pegawai.length }} pegawai aktif</p>

                <p class="text-xs font-semibold text-gray-400 uppercase mb-2">{{ jenis.singkatan }} Semasa</p>
                <div v-if="dilantikDalam(dipilih).length" class="space-y-4">
                    <div v-for="p in dilantikDalam(dipilih)" :key="p.nokp" class="grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] gap-3">
                        <!-- Kad nama pemegang lantikan -->
                        <div class="kad-kaca-kecil p-4 flex flex-col">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-sm text-gray-900">{{ p.name }}</p>
                                    <p class="text-xs text-gray-600">{{ p.jawatan }} <span v-if="p.gred">· {{ p.gred }}</span></p>
                                    <p class="mt-2 inline-flex px-2.5 py-0.5 rounded-full bg-green-200 text-[11px] font-semibold text-green-900">
                                        {{ jenis.singkatan }}<template v-if="p.aras"> · Aras {{ p.aras }}<template v-if="p.sayap"> · {{ p.sayap === 'kiri' ? 'Kiri' : 'Kanan' }}</template></template>
                                    </p>
                                </div>
                                <button @click="gugurkan(p.user_id, p.name)"
                                    class="shrink-0 text-xs font-medium text-red-600 hover:text-red-800">Gugurkan</button>
                            </div>

                            <!-- Langkah surat lantikan -->
                            <ol class="mt-auto pt-4 space-y-2 text-xs">
                                <li v-for="(l, i) in langkahSurat(p)" :key="i" class="flex items-center gap-2">
                                    <span :class="['grid place-items-center w-5 h-5 rounded-full text-[10px] font-bold',
                                        l.siap ? 'bg-green-600 text-white' : 'bg-white text-gray-400 ring-1 ring-gray-300']">{{ l.siap ? '✓' : i + 1 }}</span>
                                    <span :class="l.siap ? 'text-gray-800 font-medium' : 'text-gray-500'">{{ l.label }}</span>
                                    <span v-if="l.masa" class="ml-auto text-[10px] text-gray-400">{{ l.masa }}</span>
                                </li>
                            </ol>
                        </div>

                        <!-- Kad surat lantikan: pratonton + tindakan -->
                        <div class="kad-kaca-kecil overflow-hidden flex flex-col sm:flex-row p-2 gap-2">
                            <div class="relative sm:w-[190px] shrink-0 h-[240px] rounded-[18px] bg-[#EEEAF6] overflow-hidden ring-1 ring-white">
                                <iframe v-if="templatAktif" :src="`/admin/lantikan/${jenis.kod}/${p.user_id}/surat/pratonton`"
                                    :title="`Pratonton surat lantikan ${p.name}`" loading="lazy" tabindex="-1"
                                    class="absolute left-0 top-0 w-[794px] h-[1123px] origin-top-left scale-[0.24] pointer-events-none bg-white"></iframe>
                                <div v-else class="h-full grid place-items-center p-4 text-center text-xs text-gray-400">Tiada templat aktif untuk pratonton</div>
                                <button v-if="templatAktif" type="button" @click="bukaTemplat(p)"
                                    class="absolute inset-x-2 bottom-2 h-8 grid place-items-center rounded-lg bg-white/95 text-[11px] font-semibold text-purple-900 shadow hover:bg-purple-50">Buka pratonton penuh</button>
                            </div>

                            <div class="flex-1 min-w-0 p-4 flex flex-col">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-700">Surat lantikan</p>
                                <p class="mt-1 font-semibold text-sm text-gray-900">{{ p.name }}</p>
                                <p class="text-xs text-gray-600">{{ jenis.nama }}<template v-if="p.aras"> · Aras {{ p.aras }}<template v-if="p.sayap"> · {{ p.sayap === 'kiri' ? 'Kiri' : 'Kanan' }}</template></template></p>
                                <p class="mt-1 text-[11px] text-gray-400">{{ templatAktif ? `Templat: ${templatAktif.nama}` : 'Belum ada templat aktif' }}</p>

                                <p class="mt-3">
                                    <span v-if="p.surat?.status === 'disahkan'" class="px-2 py-0.5 rounded-full bg-green-100 text-green-800 text-[11px] font-semibold">Disahkan oleh pegawai</span>
                                    <span v-else-if="p.surat" class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-semibold">Dihantar · menunggu pengesahan</span>
                                    <span v-else class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-[11px] font-semibold">Belum dihantar</span>
                                </p>

                                <div class="mt-auto pt-4 flex flex-wrap gap-2">
                                    <button v-if="templatAktif" type="button" @click="janaSurat(p)"
                                        class="h-9 px-4 rounded-full bg-purple-900 text-white text-xs font-semibold hover:bg-purple-800">
                                        {{ p.surat ? 'Jana semula & hantar' : 'Jana & hantar' }}
                                    </button>
                                    <a v-else href="/pengurusan?seksyen=surat"
                                        class="h-9 px-4 inline-flex items-center rounded-full bg-purple-900 text-white text-xs font-semibold hover:bg-purple-800">Sediakan templat</a>
                                    <label class="h-9 px-4 inline-flex items-center cursor-pointer rounded-full ring-1 ring-purple-300 text-purple-900 text-xs font-semibold hover:bg-purple-50">
                                        {{ p.surat ? 'Ganti (muat naik)' : 'Muat naik sendiri' }}
                                        <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="sr-only" @change="muatNaikSurat(p, $event)">
                                    </label>
                                    <button v-if="p.surat" type="button" @click="bukaFail(p, 'Surat dihantar', p.surat.lihat_lantikan)" class="h-9 px-3 inline-flex items-center text-xs font-semibold text-purple-800 hover:underline">Surat dihantar</button>
                                    <button v-if="p.surat?.lihat_pengesahan" type="button" @click="bukaFail(p, 'Surat ditandatangani', p.surat.lihat_pengesahan)" class="h-9 px-3 inline-flex items-center text-xs font-semibold text-green-800 hover:underline">Surat ditandatangani</button>
                                    <button v-if="p.surat" type="button" @click="padamSurat(p)" :aria-label="`Padam surat lantikan ${p.name}`"
                                        class="h-9 px-3 inline-flex items-center gap-1.5 rounded-full text-xs font-semibold text-red-600 hover:bg-red-50">Padam surat</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <p v-else
                    class="p-3 rounded-xl border border-dashed border-amber-300 bg-amber-50 text-sm text-amber-800">
                    Belum ada {{ jenis.singkatan }} untuk bahagian ini. Pilih pegawai dari senarai di bawah.
                </p>
            </div>

            <div class="kad-kaca p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                    <p class="font-semibold text-gray-900">Senarai Pegawai</p>
                    <input v-model="cariPegawai" type="search" placeholder="Tapis nama atau jawatan..."
                        class="w-full sm:w-64 rounded-xl border-gray-200 text-sm focus:border-purple-700 focus:ring-purple-700">
                </div>

                <!-- Tapis kelayakan bertugas -->
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    <div class="flex gap-1 p-1 bg-gray-100 rounded-xl" role="tablist" aria-label="Kelayakan bertugas">
                        <button v-for="t in pilihanKelayakan" :key="t.kunci" type="button" role="tab"
                            :aria-selected="tapisKelayakan === t.kunci" @click="tapisKelayakan = t.kunci"
                            :class="['px-3 py-1.5 text-xs font-semibold rounded-lg transition-colors',
                                tapisKelayakan === t.kunci ? 'bg-white text-purple-900 shadow-sm' : 'text-gray-500 hover:text-gray-800']">
                            {{ t.label }} <span class="opacity-60">({{ t.bil }})</span>
                        </button>
                    </div>
                    <p class="text-xs text-gray-500">
                        Pegawai dikecualikan tidak muncul dalam borang jadual dan laporan. Gred 48 ke atas
                        dikecualikan secara automatik.
                    </p>
                </div>

                <ul class="grid sm:grid-cols-2 xl:grid-cols-3 gap-2">
                    <li v-for="p in senaraiPegawai" :key="p.nokp" :class="['flex items-center justify-between gap-3 p-3 rounded-xl border',
                        calon?.nokp === p.nokp ? 'border-purple-700 ring-2 ring-purple-700 bg-purple-50'
                            : dicadangkan(p) ? 'border-purple-200 bg-purple-50/50' : 'border-gray-100']">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-900 flex flex-wrap items-center gap-2">
                                {{ p.name }}
                                <span v-if="dicadangkan(p)"
                                    class="text-[11px] px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 font-semibold">Dicadangkan</span>
                                <span v-if="p.role && !bolehDilantik(p)"
                                    :class="['text-[11px] px-2 py-0.5 rounded-full font-semibold', roles[p.role]?.class]">
                                    {{ roles[p.role]?.label ?? p.role }}
                                </span>
                            </p>
                            <p class="text-xs text-gray-500 truncate">{{ p.jawatan ?? '-' }} <span v-if="p.gred">· {{ p.gred }}</span></p>
                            <p class="mt-1 flex flex-wrap gap-1">
                                <span v-if="p.kecuali_gred"
                                    class="text-[10px] px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 font-semibold">Dikecualikan · gred 48+</span>
                                <span v-else-if="p.dikecualikan"
                                    class="text-[10px] px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-semibold">Dikecualikan bertugas</span>
                            </p>
                        </div>
                        <div class="shrink-0 flex flex-col items-end gap-1.5">
                            <button v-if="bolehDilantik(p)" @click="pilihCalon(p)" :aria-pressed="calon?.nokp === p.nokp"
                                :class="['px-4 py-1.5 text-xs font-semibold rounded-full border border-purple-900 transition-colors',
                                    calon?.nokp === p.nokp ? 'bg-purple-900 text-white' : 'text-purple-900 hover:bg-purple-900 hover:text-white']">
                                {{ !perluAras ? 'Lantik' : calon?.nokp === p.nokp ? 'Dipilih' : 'Pilih' }}
                            </button>
                            <template v-if="!p.kecuali_gred && !dipilih.test">
                                <button v-if="p.dikecualikan" @click="batalKecuali(p)" type="button"
                                    class="text-[11px] font-semibold text-emerald-700 hover:underline">Batal kecuali</button>
                                <button v-else @click="kecualikan(p)" type="button"
                                    class="text-[11px] font-semibold text-gray-500 hover:text-red-700 hover:underline">Kecualikan</button>
                            </template>
                        </div>
                    </li>
                    <li v-if="!senaraiPegawai.length" class="col-span-full py-6 text-center text-sm text-gray-400">
                        Tiada pegawai ditemui.
                    </li>
                </ul>
            </div>

            <!-- PKA: pilih aras untuk pegawai yang dipilih -->
            <div v-if="perluAras && calon"
                class="sticky bottom-4 z-10 bg-white shadow-lg rounded-2xl border-2 border-purple-700 p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-purple-700 uppercase">Lantik sebagai PKA</p>
                        <p class="font-bold text-gray-900 truncate">{{ calon.name }}</p>
                    </div>
                    <button type="button" @click="batalPilih" class="text-xs font-medium text-gray-500 hover:text-gray-800">Batal</button>
                </div>
                <p class="mt-3 mb-2 text-sm text-gray-700">Pilih aras yang dijaga:</p>
                <div role="radiogroup" aria-label="Aras" class="flex flex-wrap gap-2">
                    <button v-for="a in senaraiAras" :key="a" type="button" role="radio" :aria-checked="arasDipilih === a"
                        @click="arasDipilih = a"
                        :class="['px-4 py-2 rounded-xl text-sm font-semibold border transition-colors',
                            arasDipilih === a ? 'bg-purple-900 border-purple-900 text-white' : 'border-gray-200 text-gray-700 hover:border-purple-300 hover:bg-purple-50']">
                        Aras {{ a }}
                    </button>
                </div>
                <template v-if="arasDipilih">
                    <p class="mt-4 mb-2 text-sm text-gray-700">Pilih sayap:</p>
                    <div role="radiogroup" aria-label="Sayap" class="flex flex-wrap gap-2">
                        <button v-for="y in SAYAP" :key="y.nilai" type="button" role="radio" :aria-checked="sayapDipilih === y.nilai"
                            @click="sayapDipilih = y.nilai"
                            :class="['px-4 py-2 rounded-xl text-sm font-semibold border transition-colors',
                                sayapDipilih === y.nilai ? 'bg-purple-900 border-purple-900 text-white' : 'border-gray-200 text-gray-700 hover:border-purple-300 hover:bg-purple-50']">
                            {{ y.label }}
                        </button>
                    </div>
                </template>
                <div class="mt-4 flex justify-end">
                    <button type="button" :disabled="!arasDipilih || !sayapDipilih" @click="lantik(calon, arasDipilih, sayapDipilih)"
                        class="px-5 py-2 text-sm font-semibold rounded-full bg-purple-900 text-white hover:bg-purple-800 disabled:opacity-40 disabled:cursor-not-allowed">
                        Lantik{{ arasDipilih ? ` · Aras ${arasDipilih}` : '' }}{{ sayapDipilih ? ` · ${sayapDipilih === 'kiri' ? 'Kiri' : 'Kanan'}` : '' }}
                    </button>
                </div>
            </div>
        </section>

        <!-- Modal pratonton penuh surat lantikan -->
        <Teleport to="body">
            <div v-if="pratonton" class="fixed inset-0 z-[80] grid place-items-center bg-[#1E1B3A]/30 backdrop-blur-md p-4" @click.self="pratonton = null"
                @keydown.esc="pratonton = null" role="dialog" aria-modal="true" :aria-label="`Pratonton surat lantikan ${pratonton.name}`">
                <div class="modal-kaca flex h-[92vh] w-full max-w-[880px] flex-col overflow-hidden p-2.5">
                    <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#6E4FC4]">{{ pratonton.tajuk }}</p>
                            <p class="truncate text-sm font-semibold text-[#1E1B3A]">{{ pratonton.name }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button v-if="pratonton.jana" type="button" @click="janaSurat(pratonton); pratonton = null"
                                class="h-9 px-4 rounded-full bg-[linear-gradient(160deg,#8B5CF6,#5B21B6)] text-white text-xs font-semibold shadow-[inset_0_1px_0_rgba(255,255,255,.4),0_10px_20px_-10px_rgba(91,33,182,.9)] hover:brightness-110">Jana &amp; hantar</button>
                            <button type="button" @click="pratonton = null" aria-label="Tutup"
                                class="grid h-9 w-9 place-items-center rounded-full bg-white/60 ring-1 ring-white text-[#4A4566] hover:bg-white">✕</button>
                        </div>
                    </div>
                    <iframe :key="pratonton.url" :src="pratonton.url" :title="`${pratonton.tajuk} ${pratonton.name}`"
                        class="flex-1 w-full rounded-[22px] bg-[#EEEAF6]"></iframe>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
/* Kad & modal kaca (glassmorphism) */
.kad-kaca-kecil {
    border-radius: 24px;
    background: linear-gradient(160deg, rgba(255, 255, 255, .78) 0%, rgba(243, 238, 255, .55) 100%);
    border: 1px solid rgba(255, 255, 255, .9);
    box-shadow: inset 0 1px 0 #fff, 0 16px 34px -24px rgba(60, 35, 130, .5);
    backdrop-filter: blur(14px);
}
.modal-kaca {
    border-radius: 32px;
    background: linear-gradient(160deg, rgba(255, 255, 255, .72) 0%, rgba(237, 231, 251, .55) 100%);
    border: 1px solid rgba(255, 255, 255, .85);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .95), 0 40px 90px -30px rgba(30, 20, 80, .55);
    backdrop-filter: blur(24px) saturate(1.3);
}
</style>
