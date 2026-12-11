<script setup>
import { ref, computed, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import Pagination from '../../Components/Pagination.vue'
import { roles } from '../roles.js'
import { useSahkan } from '../../../composables/useSahkan.js'

const props = defineProps({ users: Object, tapis: Object, bilPeranan: Object })

// ---- Tapis & susun (disimpan dalam URL) ----
const cari = ref(props.tapis.cari)
const peranan = ref(props.tapis.peranan)
const susun = ref(props.tapis.susun)

const muatSemula = () => router.get('/admin/pengguna',
    { cari: cari.value || undefined, peranan: peranan.value || undefined, susun: susun.value === 'terbaru' ? undefined : susun.value },
    { preserveState: true, preserveScroll: true, replace: true })

let tangguh
watch(cari, () => { clearTimeout(tangguh); tangguh = setTimeout(muatSemula, 350) })
watch([peranan, susun], muatSemula)

const jumlahSemua = computed(() => Object.values(props.bilPeranan).reduce((a, b) => a + Number(b), 0))
const tabPeranan = computed(() => [
    { kunci: '', label: 'Semua', bil: jumlahSemua.value },
    { kunci: 'pegawai_keselamatan_aras', label: 'PKA' },
    { kunci: 'penolong_pegawai_keselamatan_jabatan', label: 'PPKJ' },
    { kunci: 'pegawai_bertugas', label: 'Pegawai Bertugas' },
    { kunci: 'admin', label: 'Admin' },
    { kunci: 'superadmin', label: 'Superadmin' },
].map(t => ({ ...t, bil: t.bil ?? Number(props.bilPeranan[t.kunci] ?? 0) })))

const pilihanSusun = [
    { kunci: 'terbaru', label: 'Terbaru' },
    { kunci: 'lama', label: 'Terlama' },
    { kunci: 'nama', label: 'Nama A-Z' },
    { kunci: 'nama_za', label: 'Nama Z-A' },
]

// ---- Tukar peranan: PKA <-> Pegawai Bertugas sahaja ----
const PERANAN_BOLEH_TUKAR = ['pegawai_keselamatan_aras', 'pegawai_bertugas']
const bolehTukar = (u) => PERANAN_BOLEH_TUKAR.includes(u.role)
const labelRingkas = { pegawai_keselamatan_aras: 'PKA', pegawai_bertugas: 'Pegawai Bertugas' }

const { sahkan } = useSahkan()
const padam = async (id) => {
    const ok = await sahkan({ tajuk: 'Padam pengguna ini?', mesej: 'Akaun pengguna akan dipadam. Tindakan ini tidak boleh dibatalkan.', butang: 'Padam', bahaya: true })
    if (ok) router.delete(`/admin/pengguna/${id}`, { preserveScroll: true })
}

// Sandaran untuk pegawai tanpa e-mel: kata laluan sementara dipaparkan sekali di atas halaman
const resetKataLaluan = async (u) => {
    const ok = await sahkan({
        tajuk: `Reset kata laluan ${u.name}?`,
        mesej: 'Kata laluan sementara akan dijana dan dipaparkan sekali sahaja. Serahkan sendiri kepada pegawai; mereka wajib menukarnya selepas log masuk.',
        butang: 'Jana kata laluan',
    })
    if (ok) router.post(`/admin/pengguna/${u.id}/reset-kata-laluan`, {}, { preserveScroll: false })
}

const tukarPeranan = async (u, event) => {
    const baru = event.target.value
    const ok = await sahkan({
        tajuk: `Tukar peranan ${u.name}?`,
        mesej: `${labelRingkas[u.role]} → ${labelRingkas[baru]}`,
        butang: 'Tukar',
    })
    if (!ok) { event.target.value = u.role; return }
    router.patch(`/admin/pengguna/${u.id}/peranan`, { role: baru }, { preserveScroll: true, preserveState: true })
}

const bolehUrus = (u, page) => page.props.auth.user.role === 'superadmin' || u.role !== 'superadmin'

const statusAkaun = (u) => {
    if (!u.diaktifkan_pada) return { label: 'Belum aktif', class: 'bg-gray-100 text-gray-600' }
    if (u.wajib_tukar_kata_laluan) return { label: 'Kata laluan sementara', class: 'bg-amber-100 text-amber-700' }
    return { label: 'Aktif', class: 'bg-green-100 text-green-700' }
}
</script>

<template>
    <AppLayout title="Pengurusan Pengguna">
        <div class="flex justify-end">
            <Link href="/admin/pengguna/create" class="px-5 py-2.5 bg-purple-900 text-white text-sm font-medium rounded-full hover:bg-purple-800 shadow-md">
                + Tambah Pengguna
            </Link>
        </div>

        <!-- ============ TAPIS & SUSUN ============ -->
        <div class="kad-kaca p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <input v-model="cari" type="search" placeholder="Cari nama atau No. KP..."
                    class="w-full sm:w-72 rounded-xl border-gray-200 text-sm focus:border-purple-700 focus:ring-purple-700">
                <label class="flex items-center gap-2 text-xs text-gray-500">
                    Susun
                    <select v-model="susun" class="rounded-xl border-gray-200 text-sm focus:border-purple-700 focus:ring-purple-700">
                        <option v-for="s in pilihanSusun" :key="s.kunci" :value="s.kunci">{{ s.label }}</option>
                    </select>
                </label>
            </div>
            <div role="tablist" aria-label="Tapis peranan" class="flex flex-wrap gap-2">
                <button v-for="t in tabPeranan" :key="t.kunci" type="button" role="tab" :aria-selected="peranan === t.kunci"
                    @click="peranan = t.kunci"
                    :class="['px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors',
                        peranan === t.kunci
                            ? 'bg-purple-900 border-purple-900 text-white shadow'
                            : 'bg-white border-gray-200 text-gray-700 hover:border-purple-300 hover:bg-purple-50']">
                    {{ t.label }} <span class="opacity-60">({{ t.bil }})</span>
                </button>
            </div>
        </div>

        <div class="kad-kaca p-6 overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 text-sm text-gray-500 uppercase bg-white/40">
                        <th class="p-3">Nama Lengkap</th>
                        <th class="p-3">No. Kad Pengenalan</th>
                        <th class="p-3">Peranan</th>
                        <th class="p-3">Bahagian</th>
                        <th class="p-3">Status Akaun</th>
                        <th class="p-3 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    <tr v-for="u in users.data" :key="u.id" class="hover:bg-white/40">
                        <td class="p-3 font-semibold text-gray-900">{{ u.name }}</td>
                        <td class="p-3 text-gray-600">{{ u.no_ic }}</td>
                        <td class="p-3">
                            <select v-if="bolehTukar(u)" :value="u.role" @change="tukarPeranan(u, $event)"
                                :aria-label="`Peranan ${u.name}`"
                                :class="['py-1 pl-2 pr-7 text-xs rounded-full font-semibold border-0 focus:ring-2 focus:ring-purple-700', roles[u.role]?.class]">
                                <option v-for="r in PERANAN_BOLEH_TUKAR" :key="r" :value="r">{{ labelRingkas[r] }}</option>
                            </select>
                            <span v-else :class="['px-2 py-1 text-xs rounded-full font-semibold', roles[u.role]?.class ?? 'bg-gray-100 text-gray-700']">
                                {{ u.role?.replaceAll('_', ' ').toUpperCase() }}
                            </span>
                            <span v-if="u.role === 'pegawai_keselamatan_aras' && u.aras" class="ml-2 text-xs text-gray-500">Aras {{ u.aras }}</span>
                        </td>
                        <td class="p-3">{{ u.bahagian?.kod_bahagian ?? '-' }}</td>
                        <td class="p-3">
                            <span :class="['px-2 py-1 text-xs rounded-full font-semibold whitespace-nowrap', statusAkaun(u).class]">{{ statusAkaun(u).label }}</span>
                        </td>
                        <td class="p-3 text-right whitespace-nowrap">
                            <template v-if="u.id !== $page.props.auth.user.id && bolehUrus(u, $page)">
                                <button @click="resetKataLaluan(u)" class="text-purple-700 hover:text-purple-900 font-medium text-xs mr-3">Reset kata laluan</button>
                                <button @click="padam(u.id)" class="text-red-600 hover:text-red-900 font-medium text-xs">Padam</button>
                            </template>
                        </td>
                    </tr>
                    <tr v-if="!users.data.length">
                        <td colspan="6" class="p-4 text-center text-gray-400">Tiada rekod pengguna ditemui.</td>
                    </tr>
                </tbody>
            </table>
            <Pagination :links="users.links" />
        </div>
    </AppLayout>
</template>
