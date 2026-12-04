<script setup>
import { ref, computed, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import { roles } from '../roles.js'
import { useSahkan } from '../../../composables/useSahkan.js'

const props = defineProps({
    jenis: Object,
    bahagians: Array,
    luarPersonel: Array,
})

const baseUrl = computed(() => `/admin/lantikan/${props.jenis.kod}`)

const dilantikDalam = (bahagian) => bahagian.pegawai.filter(p => p.role === props.jenis.role)
const bolehDilantik = (p) => !p.role || p.role === 'pegawai_bertugas'
const dicadangkan = (p) => props.jenis.jawatan_dicadangkan && p.jawatan === props.jenis.jawatan_dicadangkan

const jumlahLengkap = computed(() => props.bahagians.filter(b => dilantikDalam(b).length).length)

// ---- Bahagian dipilih (diingat dalam URL supaya kekal bila refresh) ----
const idAwal = Number(new URLSearchParams(window.location.search).get('bahagian'))
const dipilihId = ref(props.bahagians.some(b => b.id === idAwal) ? idAwal : props.bahagians[0]?.id)
const dipilih = computed(() => props.bahagians.find(b => b.id === dipilihId.value))

const pilihBahagian = (id) => {
    dipilihId.value = id
    cariPegawai.value = ''
    const url = new URL(window.location)
    url.searchParams.set('bahagian', id)
    window.history.replaceState(window.history.state, '', url)
}

// ---- Carian ----
const cariBahagian = ref('')
const bahagianDitapis = computed(() => {
    const q = cariBahagian.value.trim().toLowerCase()
    if (!q) return props.bahagians
    return props.bahagians.filter(b =>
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

const lantik = async (p) => {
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
    router.post(baseUrl.value, { nokp: p.nokp }, { preserveScroll: true, preserveState: true })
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
    <AppLayout :title="`Lantikan ${jenis.singkatan}`">
        <p class="-mt-4 text-sm text-gray-500">
            {{ jenis.nama }}: <span class="font-semibold text-gray-800">{{ jumlahLengkap }} / {{ bahagians.length }}</span> bahagian sudah ada lantikan.
        </p>

        <div class="space-y-6 pb-10">

            <!-- ============ TAB BAHAGIAN ============ -->
            <nav class="bg-white shadow-sm rounded-2xl border border-gray-100 p-3">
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
                            b.id === dipilihId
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
                <div class="bg-white shadow-sm rounded-2xl border border-gray-100 p-6">
                    <p class="text-xs font-semibold text-purple-700 uppercase">{{ dipilih.singkatan }}</p>
                    <h2 class="text-lg font-bold text-gray-900">{{ dipilih.nama }}</h2>
                    <p class="text-xs text-gray-500 mb-4">{{ dipilih.pegawai.length }} pegawai aktif</p>

                    <p class="text-xs font-semibold text-gray-400 uppercase mb-2">{{ jenis.singkatan }} Semasa</p>
                    <div v-if="dilantikDalam(dipilih).length" class="grid sm:grid-cols-2 gap-3">
                        <div v-for="p in dilantikDalam(dipilih)" :key="p.nokp"
                            class="flex items-center justify-between gap-3 p-3 rounded-xl border border-green-200 bg-green-50">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-gray-900 truncate">{{ p.name }}</p>
                                <p class="text-xs text-gray-600 truncate">{{ p.jawatan }} <span v-if="p.gred">· {{ p.gred }}</span></p>
                            </div>
                            <button @click="gugurkan(p.user_id, p.name)"
                                class="shrink-0 text-xs font-medium text-red-600 hover:text-red-800">Gugurkan</button>
                        </div>
                    </div>
                    <p v-else class="p-3 rounded-xl border border-dashed border-amber-300 bg-amber-50 text-sm text-amber-800">
                        Belum ada {{ jenis.singkatan }} untuk bahagian ini. Pilih pegawai dari senarai di bawah.
                    </p>
                </div>

                <div class="bg-white shadow-sm rounded-2xl border border-gray-100 p-6">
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
                            Pegawai dikecualikan tidak muncul dalam borang jadual dan laporan. Gred 48 ke atas dikecualikan secara automatik.
                        </p>
                    </div>

                    <ul class="grid sm:grid-cols-2 xl:grid-cols-3 gap-2">
                        <li v-for="p in senaraiPegawai" :key="p.nokp"
                            :class="['flex items-center justify-between gap-3 p-3 rounded-xl border',
                                dicadangkan(p) ? 'border-purple-200 bg-purple-50/50' : 'border-gray-100']">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900 flex flex-wrap items-center gap-2">
                                    {{ p.name }}
                                    <span v-if="dicadangkan(p)" class="text-[11px] px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 font-semibold">Dicadangkan</span>
                                    <span v-if="p.role && !bolehDilantik(p)"
                                        :class="['text-[11px] px-2 py-0.5 rounded-full font-semibold', roles[p.role]?.class]">
                                        {{ roles[p.role]?.label ?? p.role }}
                                    </span>
                                </p>
                                <p class="text-xs text-gray-500 truncate">{{ p.jawatan ?? '-' }} <span v-if="p.gred">· {{ p.gred }}</span></p>
                                <p class="mt-1 flex flex-wrap gap-1">
                                    <span v-if="p.kecuali_gred" class="text-[10px] px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 font-semibold">Dikecualikan · gred 48+</span>
                                    <span v-else-if="p.dikecualikan" class="text-[10px] px-2 py-0.5 rounded-full bg-red-100 text-red-700 font-semibold">Dikecualikan bertugas</span>
                                </p>
                            </div>
                            <div class="shrink-0 flex flex-col items-end gap-1.5">
                                <button v-if="bolehDilantik(p)" @click="lantik(p)"
                                    class="px-4 py-1.5 text-xs font-semibold rounded-full border border-purple-900 text-purple-900 hover:bg-purple-900 hover:text-white transition-colors">
                                    Lantik
                                </button>
                                <template v-if="!p.kecuali_gred">
                                    <button v-if="p.dikecualikan" @click="batalKecuali(p)" type="button"
                                        class="text-[11px] font-semibold text-emerald-700 hover:underline">Batal kecuali</button>
                                    <button v-else @click="kecualikan(p)" type="button"
                                        class="text-[11px] font-semibold text-gray-500 hover:text-red-700 hover:underline">Kecualikan</button>
                                </template>
                            </div>
                        </li>
                        <li v-if="!senaraiPegawai.length" class="col-span-full py-6 text-center text-sm text-gray-400">Tiada pegawai ditemui.</li>
                    </ul>
                </div>
            </section>
        </div>

        <!-- Pemegang lantikan yang tiada dalam personel aktif -->
        <section v-if="luarPersonel.length" class="bg-white shadow-sm rounded-2xl border border-gray-100 p-6 mb-10">
            <p class="font-semibold text-gray-900">{{ jenis.singkatan }} tiada dalam rekod personel aktif</p>
            <p class="text-xs text-gray-500 mb-3">Akaun ujian atau pegawai yang sudah tidak aktif.</p>
            <ul class="divide-y divide-gray-100">
                <li v-for="u in luarPersonel" :key="u.id" class="flex items-center justify-between py-2 text-sm">
                    <span class="text-gray-800">{{ u.name }}</span>
                    <button @click="gugurkan(u.id, u.name)" class="text-xs font-medium text-red-600 hover:text-red-800">Gugurkan</button>
                </li>
            </ul>
        </section>
    </AppLayout>
</template>
