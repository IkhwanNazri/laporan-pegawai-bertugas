<script setup>
import { ref, computed, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import Pagination from '../Components/Pagination.vue'
import { roles } from '../Admin/roles.js'
import { useSahkan } from '../../composables/useSahkan.js'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import { faPlus } from '@fortawesome/free-solid-svg-icons'

/**
 * Pengurusan pengguna (Admin). Digunakan dalam Tetapan > Pengguna dan halaman Pengguna Superadmin.
 * `laluan` & `parameter` menentukan ke mana tapisan dihantar (contoh: /tetapan + seksyen=pengguna).
 */
const props = defineProps({
    users: { type: Object, required: true },
    tapis: { type: Object, required: true },
    bilPeranan: { type: Object, default: () => ({}) },
    laluan: { type: String, default: '/admin/pengguna' },
    parameter: { type: Object, default: () => ({}) },
})

// ---- Tapis & susun (disimpan dalam URL) ----
const cari = ref(props.tapis.cari)
const peranan = ref(props.tapis.peranan)
const susun = ref(props.tapis.susun)

const muatSemula = () => router.get(props.laluan,
    { ...props.parameter, cari: cari.value || undefined, peranan: peranan.value || undefined, susun: susun.value === 'terbaru' ? undefined : susun.value },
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
const labelRingkas = { pegawai_keselamatan_aras: 'PKA', pegawai_bertugas: 'Pegawai' }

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

const tukarPeranan = async (u, baru) => {
    if (baru === u.role) return
    const ok = await sahkan({
        tajuk: `Tukar peranan ${u.name}?`,
        mesej: `${labelRingkas[u.role]} → ${labelRingkas[baru]}`,
        butang: 'Tukar',
    })
    if (!ok) return
    router.patch(`/admin/pengguna/${u.id}/peranan`, { role: baru }, { preserveScroll: true, preserveState: true })
}

const bolehUrus = (u, page) => page.props.auth.user.role === 'superadmin' || u.role !== 'superadmin'

// Status akaun: titik berwarna + teks (garis panduan UI: bukan pil)
const statusAkaun = (u) => {
    if (!u.diaktifkan_pada) return { label: 'Belum aktif', titik: 'bg-[#B4AFC0]' }
    if (u.wajib_tukar_kata_laluan) return { label: 'Kata laluan sementara', titik: 'bg-[#FF9500]' }
    return { label: 'Aktif', titik: 'bg-[#34C759]' }
}

// Peranan: label pendek + warna titik; nama penuh dalam tooltip
const PERANAN = {
    superadmin: { label: 'Superadmin', titik: 'bg-[#FF3B30]' },
    admin: { label: 'Admin', titik: 'bg-[#FF9500]' },
    pegawai_keselamatan_aras: { label: 'PKA', titik: 'bg-[#007AFF]' },
    penolong_pegawai_keselamatan_jabatan: { label: 'PPKJ', titik: 'bg-[#34C759]' },
    pegawai_bertugas: { label: 'Pegawai bertugas', titik: 'bg-[#8E8E93]' },
}
const peranan_ = (u) => PERANAN[u.role] ?? { label: u.role ?? '-', titik: 'bg-[#8E8E93]' }
</script>

<template>
    <div class="space-y-5">
        <!-- Tajuk & tindakan -->
        <div class="flex flex-wrap items-end justify-between gap-3 px-1">
            <div>
                <h2 class="text-[17px] font-semibold text-[#1E1B3A]">Senarai pengguna</h2>
                <p class="mt-0.5 text-[13px] text-[#8E89A6]">{{ users.total ?? users.data.length }} pengguna sepadan dengan tapisan</p>
            </div>
            <Link href="/admin/pengguna/create"
                class="inline-flex items-center gap-2 h-10 px-5 rounded-full bg-purple-900 text-white text-sm font-medium hover:bg-purple-800 shadow-md transition-colors">
                <FontAwesomeIcon :icon="faPlus" /> Tambah pengguna
            </Link>
        </div>

        <!-- TAPIS & SUSUN -->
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

        <!-- JADUAL -->
        <div class="kad-kaca p-6 overflow-x-auto">
            <table class="jadual-pengguna w-full text-left">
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
                <TransitionGroup tag="tbody" name="baris" class="text-sm">
                    <tr v-for="u in users.data" :key="u.id" class="baris-pengguna">
                        <td class="font-semibold tracking-[-0.01em] text-[#1C1A22]">{{ u.name }}</td>
                        <td class="tabular-nums text-[#6B6675]">{{ u.no_ic }}</td>
                        <td>
                            <div class="flex items-center gap-2.5">
                                <!-- PKA <-> Pegawai: kawalan bersegmen -->
                                <div v-if="bolehTukar(u)" class="segmen-peranan" role="radiogroup" :aria-label="`Peranan ${u.name}`"
                                    :class="{ kanan: u.role === 'pegawai_bertugas' }">
                                    <span class="segmen-ibu-jari" aria-hidden="true"></span>
                                    <button v-for="r in PERANAN_BOLEH_TUKAR" :key="r" type="button" role="radio"
                                        :aria-checked="u.role === r" :title="roles[r]?.label"
                                        :class="['segmen-pilihan', { aktif: u.role === r }]"
                                        @click="tukarPeranan(u, r)">{{ labelRingkas[r] }}</button>
                                </div>
                                <span v-else class="inline-flex items-center gap-2 text-[13px] text-[#3A3546]" :title="roles[u.role]?.label">
                                    <span :class="['h-2 w-2 rounded-full', peranan_(u).titik]" aria-hidden="true"></span>{{ peranan_(u).label }}
                                </span>
                                <span v-if="u.role === 'pegawai_keselamatan_aras' && u.aras" class="text-[12px] text-[#9A95A3]">Aras {{ u.aras }}<template v-if="u.sayap"> · {{ u.sayap === 'kiri' ? 'Kiri' : 'Kanan' }}</template><template v-else> · <span class="text-amber-700">Sayap belum ditetapkan</span></template></span>
                            </div>
                        </td>
                        <td class="text-[#3A3546]">{{ u.bahagian?.kod_bahagian ?? '-' }}</td>
                        <td>
                            <span class="inline-flex items-center gap-2 whitespace-nowrap text-[13px] text-[#3A3546]">
                                <span :class="['titik-status', statusAkaun(u).titik]" aria-hidden="true"></span>{{ statusAkaun(u).label }}
                            </span>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div v-if="u.id !== $page.props.auth.user.id && bolehUrus(u, $page)" class="tindakan inline-flex items-center gap-1">
                                <button type="button" @click="resetKataLaluan(u)" class="butang-tindakan" :aria-label="`Reset kata laluan ${u.name}`">
                                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                                    </svg>
                                    <span class="tip" role="tooltip">Reset kata laluan</span>
                                </button>
                                <button type="button" @click="padam(u.id)" class="butang-tindakan bahaya" :aria-label="`Padam ${u.name}`">
                                    <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                    </svg>
                                    <span class="tip" role="tooltip">Padam</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!users.data.length" key="kosong">
                        <td colspan="6" class="py-12 text-center text-[14px] text-[#6B6675]">Tiada pengguna sepadan dengan carian.</td>
                    </tr>
                </TransitionGroup>
            </table>
            <Pagination :links="users.links" />
        </div>
    </div>
</template>

<style scoped>
/* ---------- Baris: sel dengan latar hover, bucu bulat di hujung ---------- */
.baris-pengguna td { padding: 12px; transition: background-color .15s ease; }
.baris-pengguna + .baris-pengguna td { box-shadow: inset 0 0.5px 0 #ECE9F1; }
.baris-pengguna:hover td { background: rgba(122, 63, 209, .045); }
.baris-pengguna td:first-child { border-radius: 12px 0 0 12px; }
.baris-pengguna td:last-child { border-radius: 0 12px 12px 0; }

.titik-status { width: 8px; height: 8px; border-radius: 999px; box-shadow: 0 0 0 3px rgba(0, 0, 0, .04); }

/* ---------- Kawalan bersegmen PKA | Pegawai dengan ibu jari meluncur ---------- */
.segmen-peranan {
    position: relative; display: inline-grid; grid-template-columns: 1fr 1fr; padding: 2px;
    border-radius: 9px; background: #F1EFF4;
}
.segmen-ibu-jari {
    position: absolute; top: 2px; bottom: 2px; left: 2px; width: calc(50% - 2px); border-radius: 7px;
    background: #fff; box-shadow: 0 1px 2px rgba(28, 26, 34, .12), 0 0 0 .5px rgba(0, 0, 0, .04);
    transition: transform .28s cubic-bezier(.2, 0, 0, 1);
}
.segmen-peranan.kanan .segmen-ibu-jari { transform: translateX(100%); }
.segmen-pilihan {
    position: relative; min-width: 64px; height: 28px; padding: 0 10px; border-radius: 7px;
    font-size: 12px; font-weight: 500; color: #6B6675; transition: color .2s ease;
}
.segmen-pilihan.aktif { color: #1C1A22; font-weight: 600; }
.segmen-pilihan:not(.aktif):hover { color: #1C1A22; }
.segmen-pilihan:focus-visible { outline: 2px solid #7A3FD1; outline-offset: 1px; }

/* ---------- Butang ikon tindakan ---------- */
.tindakan { opacity: .55; transition: opacity .15s ease; }
.baris-pengguna:hover .tindakan, .tindakan:focus-within { opacity: 1; }
.butang-tindakan {
    position: relative; display: grid; place-items: center; width: 34px; height: 34px; border-radius: 999px;
    color: #7A3FD1; transition: background-color .15s ease, transform .1s ease;
}
.butang-tindakan:hover { background: #F3EEFC; }
.butang-tindakan.bahaya { color: #DC2626; }
.butang-tindakan.bahaya:hover { background: #FEEDEC; }
.butang-tindakan:active { transform: scale(.92); }
.butang-tindakan:focus-visible { outline: 2px solid currentColor; outline-offset: 2px; }
.tip {
    position: absolute; bottom: calc(100% + 6px); right: 50%; transform: translateX(50%) translateY(2px); padding: 4px 8px;
    border-radius: 7px; background: #1C1A22; color: #fff; font-size: 11px; font-weight: 500; white-space: nowrap;
    opacity: 0; pointer-events: none; transition: opacity .15s ease, transform .15s cubic-bezier(.2, 0, 0, 1);
}
.butang-tindakan:hover .tip, .butang-tindakan:focus-visible .tip { opacity: 1; transform: translateX(50%) translateY(0); }

/* Baris keluar/masuk bila tapisan bertukar */
.baris-enter-active { transition: opacity .25s ease, transform .25s cubic-bezier(.2, 0, 0, 1); }
.baris-enter-from { opacity: 0; transform: translateY(6px); }

@media (prefers-reduced-motion: reduce) {
    .segmen-ibu-jari, .baris-enter-active, .tip, .butang-tindakan, .tindakan { transition: none; }
}
</style>
