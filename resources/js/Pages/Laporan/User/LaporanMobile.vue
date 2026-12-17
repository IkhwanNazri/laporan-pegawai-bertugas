<script setup>
/**
 * Senarai laporan Pegawai Bertugas (mobile).
 * - Tapis ikut status: Semua / Dalam semakan / Perlu tindakan / Selesai
 * - Butiran dalam BottomSheet; laporan yang dipulangkan boleh dikemas kini & dihantar semula
 * Data: prop `senarai` dari LaporanUserController@index.
 */
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import BottomSheet from '../../Components/BottomSheet.vue'
import HiasanBawah from '../../Components/HiasanBawah.vue'
import MobileBottomNav from '../../Components/MobileBottomNav.vue'

const props = defineProps({
    senarai: { type: Array, default: () => [] },
})

// ---------------- Tarikh ----------------
const keTarikh = (s) => { const [y, m, d] = String(s).slice(0, 10).split('-').map(Number); return new Date(y, m - 1, d) }
const fmt = (d, opsyen) => d.toLocaleDateString('ms-MY', opsyen)
const tarikhTugas = (l) => l.jenis === 'mingguan'
    ? `${fmt(keTarikh(l.tarikh_mula), { day: 'numeric', month: 'short' })} – ${fmt(keTarikh(l.tarikh_tamat), { day: 'numeric', month: 'short', year: 'numeric' })}`
    : fmt(keTarikh(l.tarikh_mula), { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
const masaHantar = (l) => l.dihantar_pada
    ? new Date(l.dihantar_pada).toLocaleString('ms-MY', { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' })
    : '-'

// ---------------- Status ----------------
const KUMPULAN = {
    semakan: ['dalam_proses', 'menunggu_pka', 'dihantar_ppkj', 'dihantar', 'disahkan'],
    tindakan: ['menunggu_tindakan_user', 'draf'],
    selesai: ['selesai'],
}
const STATUS = {
    draf: { label: 'Draf (belum dihantar)', kelas: 'bg-gray-100 text-gray-700', langkah: 0 },
    dalam_proses: { label: 'Menunggu semakan PKA', kelas: 'bg-amber-100 text-amber-700', langkah: 1 },
    menunggu_pka: { label: 'Menunggu semakan PKA', kelas: 'bg-amber-100 text-amber-700', langkah: 1 },
    dihantar_ppkj: { label: 'Dalam semakan PPKJ', kelas: 'bg-blue-100 text-blue-700', langkah: 2 },
    dihantar: { label: 'Dalam semakan PPKJ', kelas: 'bg-blue-100 text-blue-700', langkah: 2 },
    disahkan: { label: 'Tindakan PKA', kelas: 'bg-indigo-100 text-indigo-700', langkah: 2 },
    menunggu_tindakan_user: { label: 'Perlu tindakan anda', kelas: 'bg-red-100 text-red-700', langkah: 1 },
    selesai: { label: 'Selesai', kelas: 'bg-emerald-100 text-emerald-700', langkah: 3 },
}
const status = (l) => STATUS[l.status] ?? { label: 'Dihantar', kelas: 'bg-blue-100 text-blue-700', langkah: 1 }
const LANGKAH = ['Dihantar', 'Semakan', 'Selesai']

// ---------------- Tapis ----------------
const tapis = ref('semua')
const bilangan = (k) => props.senarai.filter(l => KUMPULAN[k].includes(l.status)).length
const pilihanTapis = computed(() => [
    { k: 'semua', l: 'Semua', n: props.senarai.length },
    { k: 'tindakan', l: 'Tindakan', n: bilangan('tindakan') },
    { k: 'semakan', l: 'Semakan', n: bilangan('semakan') },
    { k: 'selesai', l: 'Selesai', n: bilangan('selesai') },
])
const senaraiTapis = computed(() => tapis.value === 'semua'
    ? props.senarai
    : props.senarai.filter(l => KUMPULAN[tapis.value].includes(l.status)))
const perluTindakan = computed(() => bilangan('tindakan'))
const tajukKosong = computed(() => tapis.value === 'semua' ? 'Belum ada laporan' : 'Tiada laporan dalam kategori ini')
const lokasi = (l) => [`Aras ${l.aras}`, l.kod_bahagian].filter(Boolean).join(' · ')

// ---------------- Butiran & hantar semula ----------------
const dipilih = ref(null)
const borang = useForm({ ulasan: '' })
const buka = (l) => {
    dipilih.value = l
    borang.ulasan = l.ulasan ?? ''
    borang.clearErrors()
}
const hantarSemula = () => borang.patch(`/user/laporan/${dipilih.value.id}/update-ulasan`, {
    preserveScroll: true,
    onSuccess: () => { dipilih.value = null },
})
</script>

<template>
    <div
        class="relative isolate mx-auto min-h-[100dvh] w-full max-w-md overflow-x-hidden bg-[#f4f8fe] px-4 pb-36 font-jakarta text-[#0e1e3b] antialiased">
        <header class="flex items-center justify-between gap-3 pt-[max(env(safe-area-inset-top),20px)]">
            <a href="/dashboard" aria-label="Kembali ke dashboard"
                class="grid size-11 shrink-0 place-items-center rounded-full bg-white text-[#0e1e3b] shadow-[0_4px_12px_rgba(27,58,107,0.08)] active:scale-95">
                <font-awesome-icon icon="arrow-right" class="rotate-180" />
            </a>
            <span
                class="rounded-full bg-white px-4 py-2.5 text-[13px] font-semibold text-[#1a6bf0] shadow-[0_4px_12px_rgba(27,58,107,0.08)]">
                {{ senarai.length }} laporan dihantar
            </span>
        </header>

        <div class="relative mt-5 px-1">
            <span aria-hidden="true"
                class="pointer-events-none absolute -right-2 -top-4 select-none text-[110px] font-extrabold leading-none tracking-[-0.05em] text-[#0e1e3b]/[0.04]">Laporan</span>
            <h1 class="relative text-[44px] font-semibold leading-none tracking-[-0.04em]">Laporan saya</h1>
            <p class="relative mt-2 text-[13px] text-[#5a6a85]">Status semakan laporan bertugas anda</p>
        </div>

        <!-- AMARAN: ada laporan dipulangkan -->
        <button v-if="perluTindakan" type="button" @click="tapis = 'tindakan'"
            class="mt-5 flex w-full items-center gap-3 rounded-2xl bg-red-50 p-3 text-left ring-1 ring-red-200 active:scale-[0.99] transition">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-red-100 text-red-600">
                <font-awesome-icon icon="triangle-exclamation" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-[14px] font-semibold text-red-800">{{ perluTindakan }} laporan perlu tindakan
                    anda</span>
                <span class="block text-[12px] text-red-700">Kemas kini ulasan dan hantar semula</span>
            </span>
            <font-awesome-icon icon="chevron-right" class="text-[12px] text-red-300" />
        </button>

        <!-- ISI LAPORAN BARU -->
        <a href="/user/laporan/mobile"
            class="mt-5 flex items-center gap-3 rounded-3xl bg-gradient-to-r from-blue-600 to-violet-800 p-4 text-white shadow-lg shadow-blue-300/60 active:scale-[0.99] transition">
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-white/15 text-[20px]">
                <font-awesome-icon icon="file-pen" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-[15px] font-semibold">Isi laporan bertugas</span>
                <span class="block text-[12px] text-white/80">Hantar sebelum 9.00 pagi hari berikutnya</span>
            </span>
            <font-awesome-icon icon="arrow-right" />
        </a>

        <!-- TAPIS -->
        <div class="mt-5 grid grid-cols-4 gap-1 rounded-2xl bg-white p-1 shadow-[0_4px_12px_rgba(27,58,107,0.06)]"
            role="tablist">
            <button v-for="t in pilihanTapis" :key="t.k" type="button" role="tab" :aria-selected="tapis === t.k"
                @click="tapis = t.k"
                :class="['rounded-xl py-2 text-[12px] font-semibold leading-tight transition',
                    tapis === t.k ? 'bg-gradient-to-r from-blue-600 to-violet-800 text-white shadow' : 'text-[#5a6a85]']">
                {{ t.l }}<span class="block text-[11px] opacity-70">{{ t.n }}</span>
            </button>
        </div>

        <!-- SENARAI -->
        <ul v-if="senaraiTapis.length" class="mt-3 space-y-2.5">
            <li v-for="l in senaraiTapis" :key="l.id">
                <button type="button" @click="buka(l)"
                    class="flex w-full items-stretch gap-3 rounded-2xl bg-white p-3 text-left shadow-[0_4px_12px_rgba(27,58,107,0.06)] active:scale-[0.99] transition">
                    <span
                        :class="['grid w-14 shrink-0 place-items-center rounded-xl py-2 text-center',
                            l.jenis === 'mingguan' ? 'bg-emerald-50 text-emerald-700' : 'bg-[#eaf2ff] text-[#1a6bf0]']">
                        <span>
                            <span class="block text-[20px] font-bold leading-none">{{ keTarikh(l.tarikh_mula).getDate()
                                }}</span>
                            <span class="mt-0.5 block text-[11px] font-semibold uppercase">{{
                                fmt(keTarikh(l.tarikh_mula), { month: 'short' }) }}</span>
                        </span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[11px] font-semibold tracking-wide text-[#8a97ad]">{{
                            l.kod_laporan }}</span>
                        <span class="block truncate text-[15px] font-semibold">{{ lokasi(l) }}</span>
                        <span class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            <span :class="['rounded-full px-2 py-0.5 text-[11px] font-semibold', status(l).kelas]">
                                {{ status(l).label }}
                            </span>
                            <span v-if="l.sebagai_pengganti"
                                class="rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-bold uppercase text-violet-700">Pengganti</span>
                        </span>
                    </span>
                    <font-awesome-icon icon="chevron-right" class="self-center text-[12px] text-[#c3cbd8]" />
                </button>
            </li>
        </ul>
        <div v-else class="mt-10 flex flex-col items-center text-center">
            <font-awesome-icon icon="file-lines" class="text-[40px] text-blue-500" />
            <p class="mt-3 text-[15px] font-semibold">{{ tajukKosong }}</p>
            <p class="mt-1 text-[13px] text-[#5a6a85]">Laporan yang anda hantar akan dipaparkan di sini.</p>
        </div>

        <!-- BUTIRAN -->
        <BottomSheet :buka="!!dipilih" :tajuk="dipilih?.kod_laporan ?? ''" @tutup="dipilih = null">
            <div v-if="dipilih" class="space-y-3 pb-2">
                <!-- Kemajuan semakan -->
                <ol class="flex items-center gap-1">
                    <template v-for="(nama, i) in LANGKAH" :key="nama">
                        <li class="flex flex-col items-center gap-1">
                            <span
                                :class="['grid size-7 place-items-center rounded-full text-[12px] font-bold',
                                    i + 1 <= status(dipilih).langkah ? 'bg-gradient-to-r from-blue-600 to-violet-800 text-white' : 'bg-[#eef2f7] text-[#8a97ad]']">
                                <font-awesome-icon v-if="i + 1 < status(dipilih).langkah || status(dipilih).langkah === 3"
                                    icon="check" class="text-[11px]" />
                                <template v-else>{{ i + 1 }}</template>
                            </span>
                            <span class="text-[11px] font-semibold"
                                :class="i + 1 <= status(dipilih).langkah ? 'text-[#0e1e3b]' : 'text-[#8a97ad]'">{{ nama
                                }}</span>
                        </li>
                        <li v-if="i < LANGKAH.length - 1" aria-hidden="true" class="mb-5 h-0.5 flex-1 rounded-full"
                            :class="i + 1 < status(dipilih).langkah ? 'bg-violet-600' : 'bg-[#eef2f7]'"></li>
                    </template>
                </ol>

                <p :class="['rounded-xl px-3 py-2 text-center text-[13px] font-semibold', status(dipilih).kelas]">
                    {{ status(dipilih).label }}
                </p>
                <a v-if="['draf', 'dihantar_ppkj'].includes(dipilih.status)" :href="`/user/laporan/${dipilih.id}/edit`"
                    class="flex items-center justify-center gap-2 rounded-full bg-gradient-to-r from-blue-600 to-violet-800 py-3 text-[14px] font-semibold text-white">
                    {{ dipilih.status === 'draf' ? 'Sambung & hantar ke PPKJ' : 'Kemas kini laporan' }}
                </a>
                <p v-if="dipilih.dihantar_oleh && dipilih.dihantar_oleh !== dipilih.pegawai" class="text-center text-[12px] text-[#5a6a85]">
                    Pegawai bertugas: {{ dipilih.pegawai }} · dihantar oleh wakil {{ dipilih.dihantar_oleh }}
                </p>

                <dl class="divide-y divide-[#eef2f7] rounded-2xl bg-[#f3f6fb] px-4">
                    <div class="flex items-start gap-3 py-2.5">
                        <font-awesome-icon icon="calendar-days" class="mt-0.5 w-4 text-[#1f3a63]" />
                        <div>
                            <dt class="text-[11px] text-[#5a6a85]">Tarikh bertugas</dt>
                            <dd class="text-[14px] font-medium">{{ tarikhTugas(dipilih) }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 py-2.5">
                        <font-awesome-icon icon="location-dot" class="mt-0.5 w-4 text-[#1f3a63]" />
                        <div>
                            <dt class="text-[11px] text-[#5a6a85]">Lokasi</dt>
                            <dd class="text-[14px] font-medium">Aras {{ dipilih.aras }} · {{ dipilih.bahagian ??
                                dipilih.kod_bahagian ?? '-' }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 py-2.5">
                        <font-awesome-icon icon="clock" class="mt-0.5 w-4 text-[#1f3a63]" />
                        <div>
                            <dt class="text-[11px] text-[#5a6a85]">Dihantar pada</dt>
                            <dd class="text-[14px] font-medium">{{ masaHantar(dipilih) }}</dd>
                        </div>
                    </div>
                    <div v-if="dipilih.nama_pegawai_terakhir" class="flex items-start gap-3 py-2.5">
                        <font-awesome-icon icon="user" class="mt-0.5 w-4 text-[#1f3a63]" />
                        <div>
                            <dt class="text-[11px] text-[#5a6a85]">Pegawai terakhir di pejabat</dt>
                            <dd class="text-[14px] font-medium">{{ dipilih.nama_pegawai_terakhir }}</dd>
                        </div>
                    </div>
                </dl>

                <div v-if="dipilih.ulasan_ppkj" class="rounded-2xl bg-amber-50 p-3 ring-1 ring-amber-200">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-amber-800">Ulasan penyemak</p>
                    <p class="mt-1 whitespace-pre-line text-[14px] text-amber-950">{{ dipilih.ulasan_ppkj }}</p>
                </div>

                <!-- Dipulangkan: kemas kini ulasan -->
                <form v-if="dipilih.status === 'menunggu_tindakan_user'" @submit.prevent="hantarSemula"
                    class="space-y-2">
                    <label for="ulasan-semula" class="block text-[13px] font-semibold">Kemas kini ulasan / tindakan
                        lanjut</label>
                    <textarea id="ulasan-semula" v-model="borang.ulasan" rows="4" required
                        class="w-full rounded-2xl border-[#d6e0ee] bg-white p-3 text-[14px] focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Taip ulasan atau tindakan terkini..."></textarea>
                    <p v-if="borang.errors.ulasan" class="text-[12px] text-red-600">{{ borang.errors.ulasan }}</p>
                    <button type="submit" :disabled="borang.processing"
                        class="flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-blue-600 to-violet-800 py-3 text-[14px] font-semibold text-white active:scale-[0.99] disabled:opacity-60">
                        {{ borang.processing ? 'Menghantar…' : 'Hantar semula' }}
                        <font-awesome-icon v-if="!borang.processing" icon="arrow-right" />
                    </button>
                </form>

                <div v-else class="rounded-2xl bg-[#f3f6fb] p-3">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-[#5a6a85]">Ulasan anda</p>
                    <p class="mt-1 whitespace-pre-line text-[14px]">{{ dipilih.ulasan || 'Tiada ulasan' }}</p>
                </div>
            </div>
        </BottomSheet>

        <HiasanBawah />
        <MobileBottomNav aktif="laporan" />
    </div>
</template>
