<script setup>
import { ref, computed, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import { roles } from '../roles.js'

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

const senaraiPegawai = computed(() => {
    if (!dipilih.value) return []
    const q = cariPegawai.value.trim().toLowerCase()
    return dipilih.value.pegawai
        .filter(p => p.role !== props.jenis.role)
        .filter(p => !q || p.name.toLowerCase().includes(q) || (p.jawatan ?? '').toLowerCase().includes(q))
        .sort((a, b) => dicadangkan(b) - dicadangkan(a))
})

// ---- Tindakan ----
const lantik = (p) => {
    const sedia = dilantikDalam(dipilih.value)
    if (sedia.length) {
        const nama = sedia.map(s => s.name).join(', ')
        if (!confirm(`${dipilih.value.singkatan} sudah ada ${props.jenis.singkatan} (${nama}). Tambah ${p.name} juga?`)) return
    }
    router.post(baseUrl.value, { nokp: p.nokp }, { preserveScroll: true, preserveState: true })
}

const gugurkan = (userId, nama) => {
    if (confirm(`Gugurkan ${nama} daripada ${props.jenis.singkatan}? Peranan akan jadi Pegawai Bertugas.`)) {
        router.delete(`${baseUrl.value}/${userId}`, { preserveScroll: true, preserveState: true })
    }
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
                            </div>
                            <button v-if="bolehDilantik(p)" @click="lantik(p)"
                                class="shrink-0 px-4 py-1.5 text-xs font-semibold rounded-full border border-purple-900 text-purple-900 hover:bg-purple-900 hover:text-white transition-colors">
                                Lantik
                            </button>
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
